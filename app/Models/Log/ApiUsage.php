<?php

namespace App\Models\Log;

use Illuminate\Database\Eloquent\Model;

/** Model read-only untuk view v_pemakaian_api_bulanan di database log. */
class ApiUsage extends Model
{
    protected $connection = 'pgsql_log';

    protected $table = 'v_pemakaian_api_bulanan';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'bulan' => 'date',
            'jumlah_request' => 'integer',
            'berhasil' => 'integer',
            'gagal' => 'integer',
            'total_baris' => 'integer',
        ];
    }
}
