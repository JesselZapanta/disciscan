<?php

use App\Models\User;
use App\Models\VisitorRegistration;
use App\Models\VisitorTimeLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

it('requires authentication to look up a visitor', function () {
    $this->getJson('/api/guard/visitors/lookup/VIS-00001')->assertStatus(401);
});

it('forbids admins from using the guard scan endpoints', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->withHeaders(apiAs($admin))
        ->getJson('/api/guard/visitors/lookup/VIS-00001')
        ->assertStatus(403);
});

it('looks up a visitor by record number', function () {
    $guard = User::factory()->create(['role' => 'guard']);
    $visitor = VisitorRegistration::factory()->create([
        'fullname' => 'Liza Soberano',
        'type' => 'student',
        'status' => 'pending',
    ]);
    $recordNo = 'VIS-'.str_pad((string) $visitor->id, 5, '0', STR_PAD_LEFT);

    $this->withHeaders(apiAs($guard))
        ->getJson("/api/guard/visitors/lookup/{$recordNo}")
        ->assertOk()
        ->assertJsonPath('data.id', $visitor->id)
        ->assertJsonPath('data.record_no', $recordNo)
        ->assertJsonPath('data.fullname', 'Liza Soberano')
        ->assertJsonPath('data.age', $visitor->age)
        ->assertJsonPath('data.gender', $visitor->gender)
        ->assertJsonPath('data.type', 'student')
        ->assertJsonPath('data.status', 'pending')
        ->assertJsonPath('data.checked_in_at', null)
        ->assertJsonPath('data.checked_out_at', null);
});

it('looks up a visitor by numeric id', function () {
    $guard = User::factory()->create(['role' => 'guard']);
    $visitor = VisitorRegistration::factory()->create();

    $this->withHeaders(apiAs($guard))
        ->getJson("/api/guard/visitors/lookup/{$visitor->id}")
        ->assertOk()
        ->assertJsonPath('data.id', $visitor->id);
});

it('returns 404 for an unknown visitor', function () {
    $guard = User::factory()->create(['role' => 'guard']);

    $this->withHeaders(apiAs($guard))
        ->getJson('/api/guard/visitors/lookup/VIS-99999')
        ->assertStatus(404)
        ->assertJsonPath('message', 'Visitor not found.');
});

it('returns 422 for an invalid record number format', function () {
    $guard = User::factory()->create(['role' => 'guard']);

    $this->withHeaders(apiAs($guard))
        ->getJson('/api/guard/visitors/lookup/NOT-A-VIS')
        ->assertStatus(422);
});

it('checks in a pending visitor and records the time log', function () {
    $guard = User::factory()->create(['role' => 'guard', 'name' => 'Jose Guard']);
    $visitor = VisitorRegistration::factory()->create(['type' => 'visitor', 'status' => 'pending']);

    $response = $this->withHeaders(apiAs($guard))
        ->postJson("/api/guard/visitors/{$visitor->id}/check-in");

    $response->assertOk()
        ->assertJsonPath('data.status', 'checked_in')
        ->assertJsonPath('data.checked_in_by.name', 'Jose Guard')
        ->assertJsonPath('data.time_logs.0.type', 'in')
        ->assertJsonPath('data.time_logs.0.performed_by.name', 'Jose Guard');

    expect(data_get($response->json(), 'data.checked_in_at'))->not->toBeNull();
    expect(data_get($response->json(), 'data.time_logs.0.time'))->not->toBeNull();

    expect(VisitorTimeLog::query()->where('visitor_registration_id', $visitor->id)->count())->toBe(1);

    $log = VisitorTimeLog::query()->where('visitor_registration_id', $visitor->id)->first();
    expect($log->type)->toBe('in');
    expect($log->performed_by)->toBe($guard->id);
    expect($log->time)->not->toBeNull();
});

it('rejects a second check-in while already checked in', function () {
    $guard = User::factory()->create(['role' => 'guard']);
    $visitor = VisitorRegistration::factory()->create(['status' => 'checked_in']);

    $this->withHeaders(apiAs($guard))
        ->postJson("/api/guard/visitors/{$visitor->id}/check-in")
        ->assertStatus(409)
        ->assertJsonPath('message', 'Visitor is already checked in.');
});

it('rejects check-in when the visit date is not today', function () {
    $guard = User::factory()->create(['role' => 'guard']);
    $visitor = VisitorRegistration::factory()->create([
        'status' => 'pending',
        'visit_date' => now()->addDay()->toDateString(),
    ]);

    $this->withHeaders(apiAs($guard))
        ->postJson("/api/guard/visitors/{$visitor->id}/check-in")
        ->assertStatus(409)
        ->assertJsonPath('message', 'Cannot check in — the date of visit is not today. Update the date of visit to today first.');

    expect(VisitorTimeLog::query()->where('visitor_registration_id', $visitor->id)->count())->toBe(0);
});

it('allows check-in after the visit date is edited to today', function () {
    $guard = User::factory()->create(['role' => 'guard']);
    $visitor = VisitorRegistration::factory()->create([
        'status' => 'pending',
        'contact' => '09171234567',
        'visit_date' => now()->addDay()->toDateString(),
    ]);

    $this->withHeaders(apiAs($guard))
        ->putJson("/api/guard/visitors/{$visitor->id}", [
            'fullname' => $visitor->fullname,
            'contact' => '09171234567',
            'age' => $visitor->age,
            'gender' => $visitor->gender,
            'purpose' => 'Meeting with faculty/staff',
            'purpose_other' => null,
            'person_office_to_visit' => $visitor->person_office_to_visit,
            'id_type' => $visitor->id_type,
            'id_number' => $visitor->id_number,
            'visit_date' => now()->toDateString(),
            'with_vehicle' => false,
        ])
        ->assertOk();

    $this->withHeaders(apiAs($guard))
        ->postJson("/api/guard/visitors/{$visitor->id}/check-in")
        ->assertOk()
        ->assertJsonPath('data.status', 'checked_in');
});

it('checks out a checked-in visitor and records the time log', function () {
    $guard = User::factory()->create(['role' => 'guard', 'name' => 'Jose Guard']);
    $visitor = VisitorRegistration::factory()->create(['type' => 'visitor', 'status' => 'checked_in']);

    $response = $this->withHeaders(apiAs($guard))
        ->postJson("/api/guard/visitors/{$visitor->id}/check-out");

    $response->assertOk()
        ->assertJsonPath('data.status', 'checked_out')
        ->assertJsonPath('data.checked_out_by.name', 'Jose Guard')
        ->assertJsonPath('data.time_logs.0.type', 'out')
        ->assertJsonPath('data.time_logs.0.performed_by.name', 'Jose Guard');

    expect(data_get($response->json(), 'data.checked_out_at'))->not->toBeNull();
    expect(data_get($response->json(), 'data.time_logs.0.time'))->not->toBeNull();

    $log = VisitorTimeLog::query()->where('visitor_registration_id', $visitor->id)->first();
    expect($log->type)->toBe('out');
    expect($log->performed_by)->toBe($guard->id);
    expect($log->time)->not->toBeNull();
});

it('rejects checkout when the visitor is not checked in', function () {
    $guard = User::factory()->create(['role' => 'guard']);
    $visitor = VisitorRegistration::factory()->create(['status' => 'pending']);

    $this->withHeaders(apiAs($guard))
        ->postJson("/api/guard/visitors/{$visitor->id}/check-out")
        ->assertStatus(409)
        ->assertJsonPath('message', 'Visitor must be checked in before checking out.');
});

it('rejects check-out when the visit date is not today', function () {
    $guard = User::factory()->create(['role' => 'guard']);
    $visitor = VisitorRegistration::factory()->create([
        'status' => 'checked_in',
        'visit_date' => now()->subDay()->toDateString(),
    ]);

    $this->withHeaders(apiAs($guard))
        ->postJson("/api/guard/visitors/{$visitor->id}/check-out")
        ->assertStatus(409)
        ->assertJsonPath('message', 'Cannot check out — the date of visit is not today. Update the date of visit to today first.');

    expect(VisitorTimeLog::query()->where('visitor_registration_id', $visitor->id)->count())->toBe(0);
});

it('rejects a second checkout', function () {
    $guard = User::factory()->create(['role' => 'guard']);
    $visitor = VisitorRegistration::factory()->create(['status' => 'checked_out']);

    $this->withHeaders(apiAs($guard))
        ->postJson("/api/guard/visitors/{$visitor->id}/check-out")
        ->assertStatus(409);
});

it('allows re-entry check-in after checkout', function () {
    $guard = User::factory()->create(['role' => 'guard', 'name' => 'Jose Guard']);
    $visitor = VisitorRegistration::factory()->create(['type' => 'visitor', 'status' => 'pending']);

    $this->withHeaders(apiAs($guard))
        ->postJson("/api/guard/visitors/{$visitor->id}/check-in")
        ->assertOk()
        ->assertJsonPath('data.status', 'checked_in');

    $this->withHeaders(apiAs($guard))
        ->postJson("/api/guard/visitors/{$visitor->id}/check-out")
        ->assertOk()
        ->assertJsonPath('data.status', 'checked_out');

    $this->withHeaders(apiAs($guard))
        ->postJson("/api/guard/visitors/{$visitor->id}/check-in")
        ->assertOk()
        ->assertJsonPath('data.status', 'checked_in');

    $logs = VisitorTimeLog::query()->where('visitor_registration_id', $visitor->id)->orderBy('id')->get();
    expect($logs->pluck('type')->all())->toBe(['in', 'out', 'in']);
});

it('allows a guard to update visitor details', function () {
    $guard = User::factory()->create(['role' => 'guard', 'name' => 'Jose Guard']);
    $visitor = VisitorRegistration::factory()->create([
        'fullname' => 'Old Name',
        'contact' => '09171234567',
        'status' => 'pending',
    ]);

    $this->withHeaders(apiAs($guard))
        ->putJson("/api/guard/visitors/{$visitor->id}", [
            'fullname' => 'New Name',
            'contact' => '09170000001',
            'age' => 33,
            'gender' => 'Female',
            'purpose' => 'Meeting with faculty/staff',
            'person_office_to_visit' => "Registrar's Office",
            'id_type' => 'National ID',
            'id_number' => '1234-5678',
            'visit_date' => '2026-08-02',
            'with_vehicle' => false,
        ])
        ->assertOk()
        ->assertJsonPath('data.fullname', 'New Name')
        ->assertJsonPath('data.contact', '09170000001')
        ->assertJsonPath('data.age', 33)
        ->assertJsonPath('data.gender', 'Female')
        ->assertJsonPath('data.purpose', 'Meeting with faculty/staff')
        ->assertJsonPath('data.person_office_to_visit', "Registrar's Office")
        ->assertJsonPath('data.id_type', 'National ID')
        ->assertJsonPath('data.id_number', '1234-5678')
        ->assertJsonPath('data.visit_date', '2026-08-02')
        ->assertJsonPath('data.status', 'pending');
});

it('returns 422 when a guard updates with invalid details', function () {
    $guard = User::factory()->create(['role' => 'guard']);
    $visitor = VisitorRegistration::factory()->create(['contact' => '09171234567']);

    $this->withHeaders(apiAs($guard))
        ->putJson("/api/guard/visitors/{$visitor->id}", [
            'fullname' => '',
            'contact' => 'not-a-phone',
            'age' => 0,
            'gender' => 'Unknown',
            'purpose' => 'Nope',
            'person_office_to_visit' => '',
            'id_type' => 'Nope',
            'id_number' => '',
            'visit_date' => 'not-a-date',
            'with_vehicle' => false,
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['fullname', 'contact', 'age', 'gender', 'purpose', 'person_office_to_visit', 'id_type', 'id_number', 'visit_date']);
});

it('ignores its own contact when validating uniqueness on update', function () {
    $guard = User::factory()->create(['role' => 'guard']);
    $visitor = VisitorRegistration::factory()->create([
        'contact' => '09171234567',
        'visit_date' => '2026-08-01',
        'status' => 'checked_in',
    ]);

    $this->withHeaders(apiAs($guard))
        ->putJson("/api/guard/visitors/{$visitor->id}", [
            'fullname' => 'Updated Name',
            'contact' => '09171234567',
            'age' => $visitor->age,
            'gender' => $visitor->gender,
            'purpose' => 'Meeting with faculty/staff',
            'person_office_to_visit' => "Registrar's Office",
            'id_type' => 'National ID',
            'id_number' => '1234',
            'visit_date' => '2026-08-01',
            'with_vehicle' => false,
        ])
        ->assertOk()
        ->assertJsonPath('data.fullname', 'Updated Name')
        ->assertJsonPath('data.status', 'checked_in');
});

it('requires authentication to list visitors', function () {
    $this->getJson('/api/guard/visitors')->assertStatus(401);
});

it('forbids admins from listing visitors on the guard endpoint', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->withHeaders(apiAs($admin))
        ->getJson('/api/guard/visitors')
        ->assertStatus(403);
});

it('lists visitor registrations for guards with record numbers', function () {
    $guard = User::factory()->create(['role' => 'guard']);
    VisitorRegistration::factory()->count(3)->create(['status' => 'pending']);

    $this->withHeaders(apiAs($guard))
        ->getJson('/api/guard/visitors')
        ->assertOk()
        ->assertJsonStructure(['data', 'meta'])
        ->assertJsonCount(3, 'data');
});

it('searches visitor registrations for guards by name or contact', function () {
    $guard = User::factory()->create(['role' => 'guard']);
    VisitorRegistration::factory()->create(['fullname' => 'Alice Doe', 'contact' => '09170000001']);
    VisitorRegistration::factory()->create(['fullname' => 'Bob Smith', 'contact' => '09170000002']);

    $this->withHeaders(apiAs($guard))
        ->getJson('/api/guard/visitors?search=Alice')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.fullname', 'Alice Doe');
});

it('filters visitor registrations for guards by visit period', function () {
    $guard = User::factory()->create(['role' => 'guard']);
    $this->travelTo(Carbon::parse('2026-10-01 10:00:00'));

    VisitorRegistration::factory()->create(['fullname' => 'This Month', 'visit_date' => '2026-10-01']);
    VisitorRegistration::factory()->create(['fullname' => 'Last Month', 'visit_date' => '2026-09-01']);

    $this->withHeaders(apiAs($guard))
        ->getJson('/api/guard/visitors?period=monthly')
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.fullname', 'This Month');
});

it('returns vehicle details when looking up a visitor', function () {
    $guard = User::factory()->create(['role' => 'guard']);
    $visitor = VisitorRegistration::factory()->withPassengers()->create();
    $recordNo = 'VIS-'.str_pad((string) $visitor->id, 5, '0', STR_PAD_LEFT);

    $this->withHeaders(apiAs($guard))
        ->getJson("/api/guard/visitors/lookup/{$recordNo}")
        ->assertOk()
        ->assertJsonPath('data.with_vehicle', true)
        ->assertJsonPath('data.plate_number', $visitor->plate_number)
        ->assertJsonPath('data.driver_name', $visitor->driver_name)
        ->assertJsonPath('data.driver_age', $visitor->driver_age)
        ->assertJsonPath('data.driver_gender', $visitor->driver_gender)
        ->assertJsonPath('data.passenger_count', $visitor->passenger_count);
});

it('updates a visitor to a vehicle driven by the visitor', function () {
    $guard = User::factory()->create(['role' => 'guard']);
    $visitor = VisitorRegistration::factory()->create();

    $this->withHeaders(apiAs($guard))
        ->putJson("/api/guard/visitors/{$visitor->id}", [
            'fullname' => $visitor->fullname,
            'contact' => $visitor->contact,
            'age' => $visitor->age,
            'gender' => $visitor->gender,
            'purpose' => 'Delivery',
            'person_office_to_visit' => "Registrar's Office",
            'id_type' => 'National ID',
            'id_number' => '1234',
            'visit_date' => $visitor->visit_date->format('Y-m-d'),
            'with_vehicle' => true,
            'plate_number' => 'ABC 1234',
            'driver_is_visitor' => true,
            'passenger_count' => 0,
        ])
        ->assertOk()
        ->assertJsonPath('data.with_vehicle', true)
        ->assertJsonPath('data.plate_number', 'ABC 1234')
        ->assertJsonPath('data.driver_name', null)
        ->assertJsonPath('data.driver_age', null)
        ->assertJsonPath('data.driver_gender', null)
        ->assertJsonPath('data.passenger_count', 0);
});

it('updates a visitor to a vehicle with a different driver and passengers', function () {
    $guard = User::factory()->create(['role' => 'guard']);
    $visitor = VisitorRegistration::factory()->create();

    $this->withHeaders(apiAs($guard))
        ->putJson("/api/guard/visitors/{$visitor->id}", [
            'fullname' => $visitor->fullname,
            'contact' => $visitor->contact,
            'age' => $visitor->age,
            'gender' => $visitor->gender,
            'purpose' => 'Delivery',
            'person_office_to_visit' => "Registrar's Office",
            'id_type' => 'National ID',
            'id_number' => '1234',
            'visit_date' => $visitor->visit_date->format('Y-m-d'),
            'with_vehicle' => true,
            'plate_number' => 'XYZ 9876',
            'driver_is_visitor' => false,
            'driver_name' => 'Pedro Reyes',
            'driver_age' => 42,
            'driver_gender' => 'Male',
            'passenger_count' => 2,
        ])
        ->assertOk()
        ->assertJsonPath('data.with_vehicle', true)
        ->assertJsonPath('data.plate_number', 'XYZ 9876')
        ->assertJsonPath('data.driver_name', 'Pedro Reyes')
        ->assertJsonPath('data.driver_age', 42)
        ->assertJsonPath('data.driver_gender', 'Male')
        ->assertJsonPath('data.passenger_count', 2);
});

it('clears vehicle details when a guard updates a visitor to no vehicle', function () {
    $guard = User::factory()->create(['role' => 'guard']);
    $visitor = VisitorRegistration::factory()->withPassengers()->create();

    $this->withHeaders(apiAs($guard))
        ->putJson("/api/guard/visitors/{$visitor->id}", [
            'fullname' => $visitor->fullname,
            'contact' => $visitor->contact,
            'age' => $visitor->age,
            'gender' => $visitor->gender,
            'purpose' => 'Delivery',
            'person_office_to_visit' => "Registrar's Office",
            'id_type' => 'National ID',
            'id_number' => '1234',
            'visit_date' => $visitor->visit_date->format('Y-m-d'),
            'with_vehicle' => false,
        ])
        ->assertOk()
        ->assertJsonPath('data.with_vehicle', false)
        ->assertJsonPath('data.plate_number', null)
        ->assertJsonPath('data.driver_name', null)
        ->assertJsonPath('data.driver_age', null)
        ->assertJsonPath('data.driver_gender', null)
        ->assertJsonPath('data.passenger_count', null);
});

it('validates vehicle details when a guard updates a visitor', function () {
    $guard = User::factory()->create(['role' => 'guard']);
    $visitor = VisitorRegistration::factory()->create();

    $this->withHeaders(apiAs($guard))
        ->putJson("/api/guard/visitors/{$visitor->id}", [
            'fullname' => $visitor->fullname,
            'contact' => $visitor->contact,
            'age' => $visitor->age,
            'gender' => $visitor->gender,
            'purpose' => 'Delivery',
            'person_office_to_visit' => "Registrar's Office",
            'id_type' => 'National ID',
            'id_number' => '1234',
            'visit_date' => $visitor->visit_date->format('Y-m-d'),
            'with_vehicle' => true,
            'plate_number' => '',
            'driver_is_visitor' => false,
            'driver_name' => '',
            'driver_age' => 0,
            'driver_gender' => 'Unknown',
            'passenger_count' => 21,
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['plate_number', 'driver_name', 'driver_age', 'driver_gender', 'passenger_count']);
});
