<?php

// Standalone CLI example: php tools/ai-review-smoke.php
function averageReceiptAmount(array $amounts): float
{
    return array_sum($amounts) / count($amounts);
}

echo averageReceiptAmount([]);
