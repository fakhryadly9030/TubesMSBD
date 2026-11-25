<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * Pesanan tiket. booking_code, price_per_pax, status awal, dan expires_at diisi trigger
 * trg_bookings_before_insert; total_amount adalah generated column.
 */
class Booking extends Model
{
    public const STATUS_LABELS = [
        'pending' => 'Menunggu Pembayaran',
        'paid' => 'Lunas',
        'cancelled' => 'Dibatalkan',
        'expired' => 'Kedaluwarsa',
    ];

    protected $dateFormat = 'Y-m-d H:i:sP';

    protected $fillable = ['user_id', 'flight_id', 'seat_class', 'passenger_count', 'contact_email', 'contact_phone'];

    protected function casts(): array
    {
        return [
            'passenger_count' => 'integer',
            'price_per_pax' => 'integer',
            'total_amount' => 'integer',
            'expires_at' => 'datetime',
            'paid_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'booking_code';
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Flight, $this> */
    public function flight(): BelongsTo
    {
        return $this->belongsTo(Flight::class);
    }

    /**
     * Data jadwal lengkap dari view v_jadwal_penerbangan.
     *
     * @return BelongsTo<Views\FlightSchedule, $this>
     */
    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Views\FlightSchedule::class, 'flight_id');
    }

    /** @return BelongsTo<SeatClass, $this> */
    public function seatClass(): BelongsTo
    {
        return $this->belongsTo(SeatClass::class, 'seat_class', 'code');
    }

    /** @return HasMany<BookingPassenger, $this> */
    public function passengers(): HasMany
    {
        return $this->hasMany(BookingPassenger::class)->orderBy('id');
    }

    /** @return HasMany<BookingStatusHistory, $this> */
    public function histories(): HasMany
    {
        return $this->hasMany(BookingStatusHistory::class)->orderBy('changed_at')->orderBy('id');
    }

    /** @return HasMany<WalletTransaction, $this> */
    public function walletTransactions(): HasMany
    {
        return $this->hasMany(WalletTransaction::class);
    }

    /** @param  Builder<self>  $query */
    public function scopeOwnedBy(Builder $query, User $user): void
    {
        $query->where('user_id', $user->id);
    }

    public function statusLabel(): string
    {
        return self::localizedStatusLabel($this->status);
    }

    public static function localizedStatusLabel(?string $status): string
    {
        if ($status === null || $status === '') {
            return __('messages.booking_status_created');
        }

        $key = 'messages.booking_status_'.$status;
        $translated = __($key);

        return $translated !== $key ? $translated : (self::STATUS_LABELS[$status] ?? $status);
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    /** Nilai refund bila dibatalkan sekarang (fungsi fn_nilai_refund). */
    public function refundEstimate(): int
    {
        return (int) DB::scalar('SELECT fn_nilai_refund(?)', [$this->id]);
    }
}
