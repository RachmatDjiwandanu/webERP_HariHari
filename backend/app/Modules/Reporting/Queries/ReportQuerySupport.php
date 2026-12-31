<?php

namespace App\Modules\Reporting\Queries;

use Carbon\CarbonImmutable;

final class ReportQuerySupport
{
    /**
     * @param  array<string, mixed>  $filters
     * @return array{0: ?string, 1: ?string}
     */
    public static function dateBounds(array $filters, bool $defaultMonth = false): array
    {
        $start = isset($filters['start_date']) && $filters['start_date'] !== ''
            ? (string) $filters['start_date']
            : null;
        $end = isset($filters['end_date']) && $filters['end_date'] !== ''
            ? (string) $filters['end_date']
            : null;

        if (! $defaultMonth) {
            return [$start, $end];
        }

        if ($start === null && $end === null) {
            $today = CarbonImmutable::now()->startOfDay();

            return [$today->startOfMonth()->toDateString(), $today->toDateString()];
        }

        if ($start === null) {
            return [CarbonImmutable::parse($end)->startOfMonth()->toDateString(), $end];
        }

        if ($end === null) {
            $end = CarbonImmutable::now()->startOfDay()->toDateString();

            if ($start > $end) {
                $end = $start;
            }
        }

        return [$start, $end];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public static function sortDirection(array $filters, string $default = 'desc'): string
    {
        $dir = strtolower(trim((string) ($filters['sort_dir'] ?? $default)));

        return $dir === 'asc' ? 'asc' : 'desc';
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public static function perPage(array $filters, int $default = 10): int
    {
        $perPage = (int) ($filters['per_page'] ?? $default);

        return max(1, min(100, $perPage));
    }

    public static function isoDateTime(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return CarbonImmutable::parse((string) $value)->toIso8601String();
    }

    public static function dateOnly(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return CarbonImmutable::parse((string) $value)->toDateString();
    }

    public static function monthLabel(CarbonImmutable $date): string
    {
        $months = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
            7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        return $months[$date->month].' '.$date->year;
    }

    public static function dayLabel(CarbonImmutable $date): string
    {
        $months = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
            7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        return $date->day.' '.$months[$date->month];
    }

    /**
     * SQL condition for inventory status. `habis` is separated from `kritis` in inventory rows,
     * while kritis in the dashboard alert includes empty stock.
     */
    public static function stockStatusCondition(string $status): ?string
    {
        return match ($status) {
            'habis' => 'items.stok_sekarang <= 0',
            'kritis' => 'items.stok_sekarang > 0 AND items.stok_sekarang * 2 <= items.stok_minimum',
            'menipis' => 'items.stok_sekarang > 0 AND items.stok_sekarang * 2 > items.stok_minimum AND items.stok_sekarang <= items.stok_minimum',
            'aman' => 'items.stok_sekarang > items.stok_minimum',
            default => null,
        };
    }

    public static function stockStatus(int $stock, int $minimum): string
    {
        if ($stock <= 0) {
            return 'habis';
        }

        if ($minimum > 0 && $stock * 2 <= $minimum) {
            return 'kritis';
        }

        if ($stock <= $minimum) {
            return 'menipis';
        }

        return 'aman';
    }
}
