<?php

/**
 * Display-only Jalali (Persian) dates.
 * Stored database values stay Gregorian; sorting/filtering must use those originals.
 */

const APP_TIMEZONE = 'Asia/Tehran';

function jalaliTimezone(): DateTimeZone
{
    return new DateTimeZone(APP_TIMEZONE);
}

function jalaliParse(null|string|DateTimeInterface $value): ?DateTimeImmutable
{
    if ($value instanceof DateTimeInterface) {
        return DateTimeImmutable::createFromInterface($value)->setTimezone(jalaliTimezone());
    }

    $value = trim((string) $value);

    if ($value === '' || $value === '0000-00-00' || $value === '0000-00-00 00:00:00') {
        return null;
    }

    if (ctype_digit($value) && strlen($value) >= 9) {
        return (new DateTimeImmutable('@' . $value))->setTimezone(jalaliTimezone());
    }

    try {
        return new DateTimeImmutable($value, jalaliTimezone());
    } catch (Exception $exception) {
        $timestamp = strtotime($value);

        if ($timestamp === false) {
            return null;
        }

        return (new DateTimeImmutable('@' . $timestamp))->setTimezone(jalaliTimezone());
    }
}

function toPersianDigits(string $value): string
{
    return strtr($value, [
        '0' => '۰',
        '1' => '۱',
        '2' => '۲',
        '3' => '۳',
        '4' => '۴',
        '5' => '۵',
        '6' => '۶',
        '7' => '۷',
        '8' => '۸',
        '9' => '۹',
    ]);
}

/**
 * Gregorian to Jalali using the jalaali-js algorithm (Roozbeh Pournader et al.).
 *
 * @return array{0:int,1:int,2:int}
 */
function gregorianToJalali(int $gy, int $gm, int $gd): array
{
    $gdm = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
    $gy2 = $gm > 2 ? $gy + 1 : $gy;
    $days = 355666 + (365 * $gy) + intdiv($gy2 + 3, 4) - intdiv($gy2 + 99, 100)
        + intdiv($gy2 + 399, 400) + $gd + $gdm[$gm - 1];
    $jy = -1595 + (33 * intdiv($days, 12053));
    $days %= 12053;
    $jy += 4 * intdiv($days, 1461);
    $days %= 1461;

    if ($days > 365) {
        $jy += intdiv($days - 1, 365);
        $days = ($days - 1) % 365;
    }

    if ($days < 186) {
        $jm = 1 + intdiv($days, 31);
        $jd = 1 + ($days % 31);
    } else {
        $jm = 7 + intdiv($days - 186, 30);
        $jd = 1 + (($days - 186) % 30);
    }

    return [$jy, $jm, $jd];
}

function jalaliFormatFromDateTime(DateTimeImmutable $dateTime, string $pattern): string
{
    $dateTime = $dateTime->setTimezone(jalaliTimezone());

    if (class_exists(IntlDateFormatter::class)) {
        $icu = match ($pattern) {
            'date' => 'yyyy/MM/dd',
            'year' => 'yyyy',
            default => 'yyyy/MM/dd HH:mm',
        };

        $formatter = new IntlDateFormatter(
            'fa_IR@calendar=persian',
            IntlDateFormatter::NONE,
            IntlDateFormatter::NONE,
            APP_TIMEZONE,
            IntlDateFormatter::TRADITIONAL,
            $icu
        );

        $formatted = $formatter->format($dateTime);

        if (is_string($formatted) && $formatted !== '') {
            return $formatted;
        }
    }

    [$jy, $jm, $jd] = gregorianToJalali(
        (int) $dateTime->format('Y'),
        (int) $dateTime->format('n'),
        (int) $dateTime->format('j')
    );

    $date = sprintf('%04d/%02d/%02d', $jy, $jm, $jd);

    if ($pattern === 'year') {
        return toPersianDigits((string) $jy);
    }

    if ($pattern === 'date') {
        return toPersianDigits($date);
    }

    return toPersianDigits($date . ' ' . $dateTime->format('H:i'));
}

function formatJalali(null|string|DateTimeInterface $value, string $pattern = 'datetime'): string
{
    $dateTime = jalaliParse($value);

    if ($dateTime === null) {
        return '—';
    }

    return jalaliFormatFromDateTime($dateTime, $pattern);
}

function formatJalaliDate(null|string|DateTimeInterface $value): string
{
    return formatJalali($value, 'date');
}

function formatJalaliDateTime(null|string|DateTimeInterface $value): string
{
    return formatJalali($value, 'datetime');
}

function formatJalaliYear(null|string|DateTimeInterface $value = 'now'): string
{
    return formatJalali($value ?? 'now', 'year');
}
