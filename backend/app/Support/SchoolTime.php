<?php

namespace App\Support;

use Illuminate\Support\Carbon;

final class SchoolTime
{
    public const TIMEZONE = 'Asia/Manila';

    public static function today(): Carbon
    {
        return Carbon::today(self::TIMEZONE);
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    public static function dayRange(?Carbon $date = null): array
    {
        $date ??= self::today();

        return [
            $date->copy()->startOfDay()->utc(),
            $date->copy()->endOfDay()->utc(),
        ];
    }

    /**
     * @return array{0: Carbon, 1: Carbon}|null
     */
    public static function periodRange(?string $period): ?array
    {
        $today = self::today();

        return match (strtolower($period ?? 'all')) {
            'daily' => self::dayRange($today),
            'weekly' => [
                $today->copy()->startOfWeek()->utc(),
                $today->copy()->endOfWeek()->utc(),
            ],
            'monthly' => [
                $today->copy()->startOfMonth()->utc(),
                $today->copy()->endOfMonth()->utc(),
            ],
            default => null,
        };
    }
}
