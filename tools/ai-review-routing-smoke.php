<?php

// Standalone CLI example: php tools/ai-review-routing-smoke.php
function averageReceiptAmount(array $amounts): float
{
    return array_sum($amounts) / count($amounts);
}

echo averageReceiptAmount([]);
