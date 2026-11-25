<?php

namespace App\Models;

use App\Support\SchoolTime;
use Database\Factories\StudentFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Model
{
    /** @use HasFactory<StudentFactory> */
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'id_number',
        'firstname',
        'middlename',
        'lastname',
        'extension',
        'contact_no',
        'program_and_year',
        'academic_year_id',
    ];

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'last_scanned_at' => 'datetime',
        ];
    }

    /**
     * Get the full name of the student.
     */
    public function getFullNameAttribute(): string
    {
        return collect([$this->firstname, $this->middlename, $this->lastname, $this->extension])
            ->filter()
            ->implode(' ');
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function timeLogs(): HasMany
    {
        return $this->hasMany(StudentTimeLog::class)->orderByDesc('time')->orderByDesc('id');
    }

    public function violations(): HasMany
    {
        return $this->hasMany(StudentViolation::class)->latest();
    }

    public function refreshLastScan(): void
    {
        $latest = $this->timeLogs()->first();

        $this->forceFill([
            'last_scanned_at' => $latest?->time,
            'last_log_type' => $latest?->type,
        ])->saveQuietly();
    }

    public function scopeLoggedDuring(Builder $query, ?string $period): Builder
    {
        $range = SchoolTime::periodRange($period);

        return $range === null ? $query : $query->whereBetween('last_scanned_at', $range);
    }

    public function scopeViolationsDuring(Builder $query, ?string $period): Builder
    {
        $range = SchoolTime::periodRange($period);

        return $range === null
            ? $query
            : $query->whereHas('violations', function (Builder $violations) use ($range): void {
                $violations->whereBetween('created_at', $range);
            });
    }
}
