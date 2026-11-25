<?php

use App\Models\AcademicYear;
use App\Models\Student;
use App\Models\StudentTimeLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

it('lists students with logs with search, academic year filter and pagination', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $guard = User::factory()->create(['role' => 'guard']);
    $ay1 = AcademicYear::factory()->create();
    $ay2 = AcademicYear::factory()->create();

    $juan = Student::factory()->create(['id_number' => '2610001', 'firstname' => 'Juan', 'middlename' => null, 'lastname' => 'Santos', 'extension' => null, 'academic_year_id' => $ay1->id]);
    $maria = Student::factory()->create(['id_number' => '2610002', 'firstname' => 'Maria', 'lastname' => 'Reyes', 'academic_year_id' => $ay1->id]);
    $pedro = Student::factory()->create(['id_number' => '2510001', 'firstname' => 'Pedro', 'lastname' => 'Mendoza', 'academic_year_id' => $ay2->id]);

    foreach ([$juan, $maria, $pedro] as $index => $student) {
        StudentTimeLog::factory()->create([
            'student_id' => $student->id,
            'type' => 'in',
            'time' => now()->subMinutes($index + 1),
            'performed_by' => $guard->id,
            'academic_year_id' => $student->academic_year_id,
        ]);
    }

    $this->withHeaders(apiAs($admin))
        ->getJson('/api/admin/student-logs?search=Santos')
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.id_number', '2610001')
        ->assertJsonPath('data.0.name', 'Juan Santos')
        ->assertJsonPath('data.0.last_log_type', 'in');

    $this->withHeaders(apiAs($admin))
        ->getJson("/api/admin/student-logs?academic_year_id={$ay2->id}")
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.id_number', '2510001');

    $this->withHeaders(apiAs($admin))
        ->getJson('/api/admin/student-logs?per_page=2&page=2')
        ->assertOk()
        ->assertJsonPath('meta.current_page', 2);
});

it('filters students by time log period', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $guard = User::factory()->create(['role' => 'guard']);
    $this->travelTo(Carbon::parse('2026-10-01 10:00:00'));

    $today = Student::factory()->create(['id_number' => '2610001']);
    $lastWeek = Student::factory()->create(['id_number' => '2610002']);
    $lastMonth = Student::factory()->create(['id_number' => '2610003']);
    Student::factory()->create(['id_number' => '2610004']);

    foreach ([
        [$today, '2026-10-01 08:00:00'],
        [$lastWeek, '2026-09-24 08:00:00'],
        [$lastMonth, '2026-09-01 08:00:00'],
    ] as [$student, $time]) {
        StudentTimeLog::factory()->create([
            'student_id' => $student->id,
            'type' => 'in',
            'time' => Carbon::parse($time),
            'performed_by' => $guard->id,
            'academic_year_id' => $student->academic_year_id,
        ]);
    }

    foreach (['daily', 'weekly', 'monthly'] as $period) {
        $this->withHeaders(apiAs($admin))
            ->getJson("/api/admin/student-logs?period={$period}")
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id_number', '2610001');
    }

    $this->withHeaders(apiAs($admin))
        ->getJson('/api/admin/student-logs?period=all')
        ->assertOk()
        ->assertJsonPath('meta.total', 3);
});

it('lists only students with logs and sorts by most recent scan', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $guard = User::factory()->create(['role' => 'guard']);

    $older = Student::factory()->create(['id_number' => '2610010']);
    $newer = Student::factory()->create(['id_number' => '2610011']);
    Student::factory()->create(['id_number' => '2610012']);

    StudentTimeLog::factory()->create([
        'student_id' => $older->id,
        'type' => 'in',
        'time' => now()->subHour(),
        'performed_by' => $guard->id,
        'academic_year_id' => $older->academic_year_id,
    ]);
    StudentTimeLog::factory()->create([
        'student_id' => $newer->id,
        'type' => 'in',
        'time' => now()->subMinutes(5),
        'performed_by' => $guard->id,
        'academic_year_id' => $newer->academic_year_id,
    ]);
    StudentTimeLog::factory()->create([
        'student_id' => $newer->id,
        'type' => 'out',
        'time' => now()->subMinute(),
        'performed_by' => $guard->id,
        'academic_year_id' => $newer->academic_year_id,
    ]);

    $response = $this->withHeaders(apiAs($admin))
        ->getJson('/api/admin/student-logs')
        ->assertOk()
        ->assertJsonPath('meta.total', 2)
        ->assertJsonPath('data.0.id_number', '2610011')
        ->assertJsonPath('data.0.last_log_type', 'out')
        ->assertJsonPath('data.1.id_number', '2610010')
        ->assertJsonPath('data.1.last_log_type', 'in');

    expect($response->json('data.0.last_scanned_at'))->not->toBeNull();

    $this->withHeaders(apiAs($admin))
        ->getJson('/api/admin/student-logs?sort_dir=asc')
        ->assertOk()
        ->assertJsonPath('data.0.id_number', '2610010');
});

it('denies non-admin roles and guests from student logs', function () {
    $guard = User::factory()->create(['role' => 'guard']);
    $student = Student::factory()->create();

    $this->getJson('/api/admin/student-logs')
        ->assertUnauthorized();

    $this->getJson("/api/admin/student-logs/{$student->id}")
        ->assertUnauthorized();

    $this->withHeaders(apiAs($guard))
        ->getJson('/api/admin/student-logs')
        ->assertForbidden();
});

it('filters student time logs by date', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $guard = User::factory()->create(['role' => 'guard']);
    $student = Student::factory()->create();

    StudentTimeLog::factory()->create([
        'student_id' => $student->id,
        'type' => 'in',
        'time' => now()->subDay()->setTime(8, 0),
        'performed_by' => $guard->id,
        'academic_year_id' => $student->academic_year_id,
    ]);
    StudentTimeLog::factory()->create([
        'student_id' => $student->id,
        'type' => 'in',
        'time' => now()->setTime(8, 30),
        'performed_by' => $guard->id,
        'academic_year_id' => $student->academic_year_id,
    ]);

    $response = $this->withHeaders(apiAs($admin))
        ->getJson("/api/admin/student-logs/{$student->id}?date=".now()->toDateString())
        ->assertOk();

    $days = $response->json('days');
    expect($days)->toHaveCount(1);
    expect($days[0]['date'])->toBe(now()->toDateString());
    expect($days[0]['total'])->toBe(1);
    expect($response->json('student.id_number'))->toBe($student->id_number);
});

it('shows student time logs grouped by day, newest first', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $guard = User::factory()->create(['role' => 'guard']);
    $student = Student::factory()->create();
    $this->travelTo(Carbon::parse('2026-10-24 10:00:00'));

    StudentTimeLog::factory()->create([
        'student_id' => $student->id,
        'type' => 'in',
        'time' => now()->subDay(),
        'performed_by' => $guard->id,
        'academic_year_id' => $student->academic_year_id,
    ]);
    StudentTimeLog::factory()->create([
        'student_id' => $student->id,
        'type' => 'out',
        'time' => now(),
        'performed_by' => $guard->id,
        'academic_year_id' => $student->academic_year_id,
    ]);

    $response = $this->withHeaders(apiAs($admin))
        ->getJson("/api/admin/student-logs/{$student->id}")
        ->assertOk();

    $days = $response->json('days');
    expect($days)->toHaveCount(2);
    expect($days[0]['date'])->toBe(now()->timezone('Asia/Manila')->toDateString());
    expect($days[0]['total'])->toBe(1);
    expect($days[0]['logs'][0]['type'])->toBe('out');
    expect($days[0]['logs'][0]['performed_by']['name'])->toBe($guard->name);
    expect($days[1]['date'])->toBe(now()->subDay()->timezone('Asia/Manila')->toDateString());
    expect($days[1]['logs'][0]['type'])->toBe('in');
    expect($response->json('student.id_number'))->toBe($student->id_number);
});
