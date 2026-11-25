<?php

namespace App\Console\Commands;

use App\Services\TransactionExpiry;
use Illuminate\Console\Command;

class ExpirePendingCommand extends Command
{
    protected $signature = 'aerofind:expire-pending';

    protected $description = 'Tandai pesanan dan top up yang lewat batas bayar (CALL sp_kadaluarsakan_pesanan)';

    public function handle(TransactionExpiry $expiry): int
    {
        $result = $expiry->run();

        $this->info("Pesanan kedaluwarsa: {$result['bookings']}, top up kedaluwarsa: {$result['topups']}.");

        return self::SUCCESS;
    }
}
