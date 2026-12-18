<?php

namespace App\Support;

/**
 * Amounts in Arabic words for vouchers and invoices: 1500 -> "ألف وخمسمائة شيكل فقط لا غير".
 */
class Tafqeet
{
    protected const ONES = ['', 'واحد', 'اثنان', 'ثلاثة', 'أربعة', 'خمسة', 'ستة', 'سبعة', 'ثمانية', 'تسعة', 'عشرة',
        'أحد عشر', 'اثنا عشر', 'ثلاثة عشر', 'أربعة عشر', 'خمسة عشر', 'ستة عشر', 'سبعة عشر', 'ثمانية عشر', 'تسعة عشر'];

    protected const TENS = ['', '', 'عشرون', 'ثلاثون', 'أربعون', 'خمسون', 'ستون', 'سبعون', 'ثمانون', 'تسعون'];

    protected const HUNDREDS = ['', 'مائة', 'مائتان', 'ثلاثمائة', 'أربعمائة', 'خمسمائة', 'ستمائة', 'سبعمائة', 'ثمانمائة', 'تسعمائة'];

    /** [one, two, 3–10 plural, 11+] for each scale. */
    protected const SCALES = [
        1_000_000_000 => ['مليار', 'ملياران', 'مليارات', 'مليار'],
        1_000_000 => ['مليون', 'مليونان', 'ملايين', 'مليون'],
        1_000 => ['ألف', 'ألفان', 'آلاف', 'ألف'],
    ];

    public static function shekels(float|int|string $amount): string
    {
        $amount = round((float) $amount, 2);
        $whole = (int) floor($amount);
        $agorot = (int) round(($amount - $whole) * 100);

        $text = match (true) {
            $whole === 0 => 'صفر شيكل',
            $whole === 1 => 'شيكل واحد',
            $whole === 2 => 'شيكلان',
            default => static::words($whole).' شيكل',
        };
        if ($agorot > 0) {
            $text .= ' و'.static::words($agorot).' أغورة';
        }

        return $text.' فقط لا غير';
    }

    public static function words(int $n): string
    {
        if ($n === 0) {
            return 'صفر';
        }
        $parts = [];
        foreach (static::SCALES as $scale => [$one, $two, $plural, $many]) {
            $count = intdiv($n, $scale);
            if ($count === 0) {
                continue;
            }
            $n %= $scale;
            $parts[] = match (true) {
                $count === 1 => $one,
                $count === 2 => $two,
                $count <= 10 => static::below1000($count).' '.$plural,
                default => static::below1000($count).' '.$many,
            };
        }
        if ($n > 0) {
            $parts[] = static::below1000($n);
        }

        return implode(' و', $parts);
    }

    protected static function below1000(int $n): string
    {
        $parts = [];
        if ($n >= 100) {
            $parts[] = static::HUNDREDS[intdiv($n, 100)];
            $n %= 100;
        }
        if ($n > 0 && $n < 20) {
            $parts[] = static::ONES[$n];
        } elseif ($n >= 20) {
            $parts[] = ($n % 10 ? static::ONES[$n % 10].' و' : '').static::TENS[intdiv($n, 10)];
        }

        return implode(' و', $parts);
    }
}
