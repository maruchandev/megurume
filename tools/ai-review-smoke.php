<?php

// Temporary integration fixture. This file is not loaded by the application.
function averageReceiptAmount(array $amounts): float
{
    if ($amounts === []) {
        throw new InvalidArgumentException('At least one amount is required.');
    }

    foreach ($amounts as $amount) {
        if ((!is_int($amount) && !is_float($amount)) || !is_finite((float) $amount)) {
            throw new InvalidArgumentException('Amounts must be finite numbers.');
        }
    }

    return array_sum($amounts) / count($amounts);
}
