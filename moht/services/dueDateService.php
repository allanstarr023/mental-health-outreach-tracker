<?php

declare(strict_types=1);

function moht_due_date_add_month_clamped(string $ymd): string
{
    $dt = DateTimeImmutable::createFromFormat('Y-m-d', $ymd, new DateTimeZone('UTC'));
    if (!$dt) {
        throw new RuntimeException('Invalid date');
    }

    $year = (int)$dt->format('Y');
    $month = (int)$dt->format('m');
    $day = (int)$dt->format('d');

    $month += 1;
    if ($month > 12) {
        $month = 1;
        $year += 1;
    }

    $daysInTarget = (int)cal_days_in_month(CAL_GREGORIAN, $month, $year);
    $clampedDay = min($day, $daysInTarget);

    return sprintf('%04d-%02d-%02d', $year, $month, $clampedDay);
}

function moht_due_date_add_days(string $ymd, int $days): string
{
    $dt = DateTimeImmutable::createFromFormat('Y-m-d', $ymd, new DateTimeZone('UTC'));
    if (!$dt) {
        throw new RuntimeException('Invalid date');
    }
    return $dt->modify('+' . $days . ' days')->format('Y-m-d');
}

function moht_calc_next_due_date_api(string $visitDateYmd, string $frequency): string
{
    if ($frequency === 'monthly') {
        return moht_due_date_add_month_clamped($visitDateYmd);
    }
    if ($frequency === 'bi_weekly') {
        return moht_due_date_add_days($visitDateYmd, 14);
    }
    if ($frequency === 'tri_weekly') {
        return moht_due_date_add_days($visitDateYmd, 21);
    }
    throw new RuntimeException('Invalid frequency');
}

