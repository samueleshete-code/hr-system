<?php
namespace App\Helpers;

/**
 * High-precision Ethiopian (E.C.) <-> Gregorian (G.C.) calendar converter
 */
class EthiopianCalendarHelper
{
    public static $monthsAm = [
        1 => 'መስከረም', 2 => 'ጥቅምት', 3 => 'ኅዳር', 4 => 'ታኅሣሥ',
        5 => 'ጥር', 6 => 'የካቲት', 7 => 'መጋቢት', 8 => 'ሚያዝያ',
        9 => 'ግንቦት', 10 => 'ሰኔ', 11 => 'ሐምሌ', 12 => 'ነሐሴ', 13 => 'ጳጉሜ'
    ];

    public static $monthsEn = [
        1 => 'Meskerem', 2 => 'Tikimt', 3 => 'Hidar', 4 => 'Tahsas',
        5 => 'Tir', 6 => 'Yekatit', 7 => 'Megabit', 8 => 'Miazia',
        9 => 'Ginbot', 10 => 'Sene', 11 => 'Hamle', 12 => 'Nehase', 13 => 'Pagume'
    ];

    public static function ethiopicToJdn(int $year, int $month, int $day): int
    {
        $ERA = 1723856;
        return ($ERA + 365) + 365 * ($year - 1) + (int)floor($year / 4) + 30 * ($month - 1) + $day - 1;
    }

    public static function jdnToGregorian(int $jdn): string
    {
        $a = $jdn + 32044;
        $b = (int)floor((4 * $a + 3) / 146097);
        $c = $a - (int)floor((146097 * $b) / 4);
        $d = (int)floor((4 * $c + 3) / 1461);
        $e = $c - (int)floor((1461 * $d) / 4);
        $m = (int)floor((5 * $e + 2) / 153);
        $day = $e - (int)floor((153 * $m + 2) / 5) + 1;
        $month = $m + 3 - 12 * (int)floor($m / 10);
        $year = 100 * $b + $d - 4800 + (int)floor($m / 10);
        return sprintf('%04d-%02d-%02d', $year, $month, $day);
    }

    public static function gregorianToJdn(int $year, int $month, int $day): int
    {
        $a = (int)floor((14 - $month) / 12);
        $y = $year + 4800 - $a;
        $m = $month + 12 * $a - 3;
        return $day + (int)floor((153 * $m + 2) / 5) + 365 * $y + (int)floor($y / 4) - (int)floor($y / 100) + (int)floor($y / 400) - 32045;
    }

    public static function jdnToEthiopic(int $jdn): array
    {
        $r = ($jdn - 1723856) % 1461;
        $n = ($r % 365) + 365 * (int)floor($r / 1460);
        $year = 4 * (int)floor(($jdn - 1723856) / 1461) + (int)floor($r / 365) - (int)floor($r / 1460);
        $month = (int)floor($n / 30) + 1;
        $day = ($n % 30) + 1;
        return [
            'year'     => $year,
            'month'    => $month,
            'day'      => $day,
            'month_am' => self::$monthsAm[$month] ?? '',
            'month_en' => self::$monthsEn[$month] ?? '',
            'formatted_am' => (self::$monthsAm[$month] ?? '') . " {$day} ቀን {$year} ዓ.ም",
            'formatted_en' => (self::$monthsEn[$month] ?? '') . " {$day}, {$year} E.C.",
        ];
    }

    public static function ethToGreg(int $ey, int $em, int $ed): string
    {
        $jdn = self::ethiopicToJdn($ey, $em, $ed);
        return self::jdnToGregorian($jdn);
    }

    public static function gregToEth(int $gy, int $gm, int $gd): array
    {
        $jdn = self::gregorianToJdn($gy, $gm, $gd);
        return self::jdnToEthiopic($jdn);
    }

    public static function getCurrentEthDate(): array
    {
        $now = new \DateTime();
        return self::gregToEth((int)$now->format('Y'), (int)$now->format('m'), (int)$now->format('d'));
    }
}
