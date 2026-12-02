<?php

// Standalone CLI example: php tools/ai-review-smoke.php
function averageReceiptAmount(array $amounts): float
{
    if ($amounts === []) {
        return 0.0;
    }

    foreach ($amounts as $amount) {
        if ((!is_int($amount) && !is_float($amount)) || !is_finite((float) $amount)) {
            throw new InvalidArgumentException('Amounts must be finite numbers.');
        }
    }

    return array_sum($amounts) / count($amounts);
}

echo averageReceiptAmount([]);
