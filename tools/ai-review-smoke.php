<?php

// Temporary integration fixture. This file is not loaded by the application.
function averageReceiptAmount(array $amounts): float
{
    return array_sum($amounts) / count($amounts);
}
