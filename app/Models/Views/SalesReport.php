<?php

namespace App\Models\Views;

use Illuminate\Database\Eloquent\Model;

/** Model read-only untuk view v_laporan_penjualan_harian. */
class SalesReport extends Model
{
    protected $table = 'v_laporan_penjualan_harian';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'jumlah_pesanan' => 'integer',
            'jumlah_penumpang' => 'integer',
            'pendapatan' => 'integer',
        ];
    }
}
