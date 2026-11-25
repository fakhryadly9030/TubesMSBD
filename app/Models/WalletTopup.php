<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** Permintaan isi saldo. Nomor referensi diisi default kolom dari sequence seq_topup_reference. */
class WalletTopup extends Model
{
    public const STATUS_LABELS = [
        'pending' => 'Menunggu Pembayaran',
        'success' => 'Berhasil',
        'expired' => 'Kedaluwarsa',
        'cancelled' => 'Dibatalkan',
    ];

    protected $dateFormat = 'Y-m-d H:i:sP';

    protected $fillable = ['user_id', 'amount', 'method', 'payment_code', 'expires_at'];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'expires_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'reference';
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<PaymentMethod, $this> */
    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class, 'method', 'code');
    }

    /** @return HasOne<WalletTransaction, $this> */
    public function transaction(): HasOne
    {
        return $this->hasOne(WalletTransaction::class, 'topup_id');
    }

    /** @param  Builder<self>  $query */
    public function scopePending(Builder $query): void
    {
        $query->where('status', 'pending')->where('expires_at', '>', now());
    }

    public function statusLabel(): string
    {
        $key = 'messages.topup_status_'.$this->status;
        $translated = __($key);

        return $translated !== $key ? $translated : (self::STATUS_LABELS[$this->status] ?? $this->status);
    }

    /**
     * Isi QR untuk metode QRIS (simulasi): bukan QRIS resmi, hanya memuat data top up ini.
     */
    public function qrPayload(): string
    {
        return implode('|', ['AEROFIND', 'TOPUP-DEMO', $this->reference, $this->amount, $this->payment_code]);
    }

    public function isPending(): bool
    {
        return $this->status === 'pending' && $this->expires_at->isFuture();
    }
}
