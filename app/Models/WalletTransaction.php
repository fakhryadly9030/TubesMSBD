<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Buku besar mutasi saldo (append-only). balance_before/balance_after dan users.balance
 * diisi trigger trg_wallet_transactions_apply; baris tidak bisa diubah atau dihapus.
 */
class WalletTransaction extends Model
{
    public const UPDATED_AT = null;

    public const TYPE_LABELS = [
        'opening' => 'Saldo awal',
        'topup' => 'Isi saldo',
        'payment' => 'Pembayaran tiket',
        'refund' => 'Refund',
    ];

    protected $dateFormat = 'Y-m-d H:i:sP';

    protected $guarded = ['id', 'balance_before', 'balance_after'];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'balance_before' => 'integer',
            'balance_after' => 'integer',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<WalletTopup, $this> */
    public function topup(): BelongsTo
    {
        return $this->belongsTo(WalletTopup::class, 'topup_id');
    }

    /** @return BelongsTo<Booking, $this> */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function isCredit(): bool
    {
        return $this->type !== 'payment';
    }

    public function typeLabel(): string
    {
        $key = 'messages.wallet_tx_type_'.$this->type;
        $translated = __($key);

        return $translated !== $key ? $translated : (self::TYPE_LABELS[$this->type] ?? $this->type);
    }
}
