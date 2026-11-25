<?php

namespace App\Models;

use Database\Factories\VisitorRegistrationFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class VisitorRegistration extends Model
{
    /** @use HasFactory<VisitorRegistrationFactory> */
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'fullname',
        'contact',
        'age',
        'gender',
        'purpose',
        'purpose_other',
        'person_office_to_visit',
        'id_type',
        'id_number',
        'visit_date',
        'type',
        'status',
        'with_vehicle',
        'plate_number',
        'driver_name',
        'driver_age',
        'driver_gender',
        'passenger_count',
    ];

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'visit_date' => 'date',
            'with_vehicle' => 'boolean',
        ];
    }

    public function timeLogs(): HasMany
    {
        return $this->hasMany(VisitorTimeLog::class)->orderByDesc('time');
    }

    public function scopeVisitPeriod(Builder $query, ?string $period): Builder
    {
        $period = strtolower($period ?? 'all');
        $today = Carbon::today();

        return match ($period) {
            'daily' => $query->whereDate('visit_date', $today->toDateString()),
            'weekly' => $query->whereBetween('visit_date', [
                $today->copy()->startOfWeek()->toDateString(),
                $today->copy()->endOfWeek()->toDateString(),
            ]),
            'monthly' => $query->whereBetween('visit_date', [
                $today->copy()->startOfMonth()->toDateString(),
                $today->copy()->endOfMonth()->toDateString(),
            ]),
            default => $query,
        };
    }
}
