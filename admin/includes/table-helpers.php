<?php

/**
 * شماره ردیف نمایشی جدول (جدا از ID رکورد).
 */
function adminListRowNumber(int $index, int $page = 1, int $perPage = 0): int
{
    if ($perPage < 1) {
        return $index + 1;
    }

    $page = max(1, $page);

    return ($page - 1) * $perPage + $index + 1;
}

function adminFormatListRowNumber(int $index, int $page = 1, int $perPage = 0): string
{
    return number_format(adminListRowNumber($index, $page, $perPage));
}