<?php

namespace App\Support;

/** Helper format tampilan. */
class Format
{
    public static function rupiah(int|float|null $amount): string
    {
        return 'Rp '.number_format((float) $amount, 0, ',', '.');
    }
}
