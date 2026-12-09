<?php

if (! function_exists('money')) {
    /** Format a KWD amount with 3 decimals. */
    function money($amount): string
    {
        return number_format((float) $amount, 3);
    }
}
