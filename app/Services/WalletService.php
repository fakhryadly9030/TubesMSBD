<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\PaymentMethod;
use App\Models\User;
use App\Models\WalletTopup;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Isi saldo dua langkah, seperti payment gateway sungguhan:
 * 1) buat permintaan top up (status pending + nomor VA/kode bayar, berlaku 60 menit);
 * 2) konfirmasi pembayaran -> procedure sp_konfirmasi_topup menambah saldo lewat buku besar.
 */
class WalletService
{
    public const MIN_TOPUP = 10_000;

    public const MAX_TOPUP = 10_000_000;

    public const TOPUP_VALID_MINUTES = 60;

    public function __construct(
        private TransactionExpiry $expiry,
        private ActivityLogger $activity,
    ) {}

    public function createTopup(User $user, int $amount, string $methodCode): WalletTopup
    {
        $method = PaymentMethod::query()->active()->findOrFail($methodCode);

        $topup = BusinessRuleException::guard(fn () => $user->walletTopups()->create([
            'amount' => $amount,
            'method' => $method->code,
            'payment_code' => $this->paymentCode($method, $user),
            'expires_at' => now()->addMinutes(self::TOPUP_VALID_MINUTES),
        ])->refresh());

        $this->activity->log('topup.created', $topup, ['amount' => $amount, 'method' => $method->code], $user);

        return $topup;
    }

    /** Simulasi notifikasi "pembayaran berhasil" dari bank/payment gateway. */
    public function confirmTopup(User $user, WalletTopup $topup): WalletTopup
    {
        $this->expiry->run();

        BusinessRuleException::guard(fn () => DB::transaction(
            fn () => DB::statement('CALL sp_konfirmasi_topup(?, ?)', [$topup->id, $user->id])
        ));

        $this->activity->log('topup.paid', $topup, ['amount' => $topup->amount], $user);

        return $topup->refresh();
    }

    public function cancelTopup(User $user, WalletTopup $topup): bool
    {
        $isCancelled = WalletTopup::query()
            ->whereKey($topup->id)
            ->where('user_id', $user->id)
            ->where('status', 'pending')
            ->update(['status' => 'cancelled', 'updated_at' => now()]) === 1;

        if ($isCancelled) {
            $this->activity->log('topup.cancelled', $topup, [], $user);
        }

        return $isCancelled;
    }

    /** Nomor virtual account / kode bayar simulasi. */
    private function paymentCode(PaymentMethod $method, User $user): string
    {
        return match ($method->category) {
            'virtual_account' => $method->va_prefix.str_pad((string) $user->id, 7, '0', STR_PAD_LEFT).random_int(1000, 9999),
            'qris' => 'QRIS'.strtoupper(Str::random(16)),
            default => strtoupper($method->code).'-'.random_int(1000000000, 9999999999),
        };
    }
}
