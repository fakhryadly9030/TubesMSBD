<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Flight;
use Illuminate\Support\Facades\DB;

/** Membatalkan penerbangan + seluruh pesanan aktifnya (CALL sp_batalkan_penerbangan). */
class FlightCancellation
{
    public function __construct(private ActivityLogger $activity) {}

    /** @return int jumlah pesanan lunas yang direfund */
    public function cancel(Flight $flight, string $reason = 'admin'): int
    {
        $result = BusinessRuleException::guard(fn () => DB::transaction(
            fn () => DB::selectOne('CALL sp_batalkan_penerbangan(?, NULL)', [$flight->id])
        ));

        $refunded = (int) ($result->p_refunded ?? 0);
        $this->activity->log('flight.cancelled', $flight, ['reason' => $reason, 'refunded_bookings' => $refunded]);

        return $refunded;
    }
}