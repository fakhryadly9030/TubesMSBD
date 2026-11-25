<?php

namespace App\Models\Views;

use Illuminate\Database\Eloquent\Model;

/** Model read-only untuk view v_ringkasan_dompet (rekap & rekonsiliasi saldo per pengguna). */
class WalletSummary extends Model
{
    protected $table = 'v_ringkasan_dompet';

    protected $primaryKey = 'user_id';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'saldo' => 'integer',
            'total_isi' => 'integer',
            'total_bayar' => 'integer',
            'total_refund' => 'integer',
            'jumlah_mutasi' => 'integer',
            'saldo_cocok' => 'boolean',
        ];
    }
}
