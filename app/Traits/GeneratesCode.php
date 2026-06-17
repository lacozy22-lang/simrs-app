<?php

namespace App\Traits;

/**
 * Provides a reusable helper for generating zero-padded sequential codes
 * (medical record numbers, queue numbers, prescription numbers, etc.).
 *
 * WHY: Multiple models need similar "find the last sequence number for today
 * and increment" logic. Centralising it prevents duplication and makes the
 * format easy to change in one place.
 */
trait GeneratesCode
{
    /**
     * Generate a zero-padded sequential code.
     *
     * Example: generateCode('RM', now()->format('Ymd'), 6)
     *          → "RM-20241201-000001"
     *
     * @param  string  $prefix    e.g. "RM", "RX", "Q"
     * @param  string  $segment   date segment, e.g. "20241201"
     * @param  int     $pad       zero-pad length for sequence
     * @param  string  $column    the column to inspect for the last value
     * @param  string  $separator delimiter between segments
     */
    public static function generateCode(
        string $prefix,
        string $segment,
        int    $pad = 4,
        string $column = 'id',
        string $separator = '-',
    ): string {
        // We use the table's own sequence rather than a separate counter table
        // to avoid race conditions on low-traffic single-server deployments.
        // For high-concurrency environments, wrap in a DB transaction or use
        // a dedicated sequence table.
        $last = static::query()
            ->whereDate('created_at', today())
            ->lockForUpdate()
            ->count();

        $sequence = str_pad($last + 1, $pad, '0', STR_PAD_LEFT);

        return implode($separator, array_filter([$prefix, $segment, $sequence]));
    }
}