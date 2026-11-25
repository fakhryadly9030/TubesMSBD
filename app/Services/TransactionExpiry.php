<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/** Menjalankan procedure sp_kadaluarsakan_pesanan (pesanan & top up yang lewat batas bayar). */
class TransactionExpiry
{
    /** @return array{bookings: int, topups: int} */
    public function run(): array
    {
        $result = DB::selectOne('CALL sp_kadaluarsakan_pesanan(NULL, NULL)');

        return [
            'bookings' => (int) ($result->p_expired_bookings ?? 0),
            'topups' => (int) ($result->p_expired_topups ?? 0),
        ];
    }
}
