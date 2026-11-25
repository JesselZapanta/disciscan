<?php

namespace App\Models;

use Database\Factories\StudentTimeLogFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentTimeLog extends Model
{
    /** @use HasFactory<StudentTimeLogFactory> */
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'student_id',
        'type',
        'time',
        'performed_by',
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
            'time' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::created(function (StudentTimeLog $log): void {
            $log->student?->refreshLastScan();
        });

        static::deleted(function (StudentTimeLog $log): void {
            $log->student?->refreshLastScan();
        });
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function performedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }
}
