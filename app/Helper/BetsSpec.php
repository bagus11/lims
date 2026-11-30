<?php

namespace App\Helper;

/**
 * Spec Bell End / TS End dari master_product. Kolom entry memakai nama generik
 * p1/p2/p3; pemetaan label & kolom master per type ada DI SINI SAJA supaya
 * blade/JS/report tidak saling beda.
 */
class BetsSpec
{
    const TYPE_BE = 1;
    const TYPE_TS = 2;

    const MEASUREMENT_FIELDS = [
        'p1_r1_1', 'p1_r1_2', 'p1_r1_3', 'p1_r2_1', 'p1_r2_2', 'p1_r2_3',
        'p2_r1_1', 'p2_r1_2', 'p2_r1_3', 'p2_r2_1', 'p2_r2_2', 'p2_r2_3',
        'p3_1', 'p3_2', 'p3_3',
    ];

    public static function paramLabels(int $type): array
    {
        return $type === self::TYPE_BE
            ? ['p1' => 'Diameter (D)', 'p2' => 'Exspansi (EXP)', 'p3' => 'Panjang (E)']
            : ['p1' => 'Diameter Depan (d.1)', 'p2' => 'Diameter Belakang (d.2)', 'p3' => 'Panjang (L)'];
    }

    public static function typeLabel(int $type): string
    {
        return $type === self::TYPE_BE ? 'BELL END' : 'TS END';
    }

    public static function columnsFor(int $type): array
    {
        return $type === self::TYPE_BE
            ? ['p1' => 'be_d', 'p2' => 'be_exp', 'p3' => 'be_e']
            : ['p1' => 'ts_d1', 'p2' => 'ts_d2', 'p3' => 'ts_l'];
    }

    /**
     * ['p1' => ['min' => float|null, 'max' => float|null], ...] — null total
     * bila produk tidak punya satu pun spec untuk type ini.
     */
    public static function specFor($product, int $type): ?array
    {
        $spec = [];
        $hasAny = false;
        foreach (self::columnsFor($type) as $key => $column) {
            $min = self::toFloat($product->{'min_' . $column} ?? null);
            $max = self::toFloat($product->{'max_' . $column} ?? null);
            if ($min !== null && $max !== null) {
                $hasAny = true;
                $spec[$key] = ['min' => min($min, $max), 'max' => max($min, $max)];
            } else {
                $spec[$key] = ['min' => null, 'max' => null];
            }
        }

        return $hasAny ? $spec : null;
    }

    public static function isOutOfSpec($min, $max, $value): bool
    {
        $min = self::toFloat($min);
        $max = self::toFloat($max);
        $value = self::toFloat($value);
        if ($min === null || $max === null || $value === null) {
            return false;
        }

        return $value < $min || $value > $max;
    }

    private static function toFloat($raw): ?float
    {
        $raw = str_replace(',', '.', trim((string) $raw));

        return ($raw === '' || !is_numeric($raw)) ? null : (float) $raw;
    }
}
