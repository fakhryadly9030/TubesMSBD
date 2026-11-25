<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingPassenger extends Model
{
    protected $dateFormat = 'Y-m-d H:i:sP';

    protected $fillable = ['full_name', 'id_number'];

    /** @return BelongsTo<Booking, $this> */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /**
     * Nomor identitas disamarkan untuk tampilan.
     * NIK 16 digit: "3201********0001". Nomor pendek (paspor, dll): "*****67".
     */
    public function maskedIdNumber(): string
    {
        $id = (string) $this->id_number;
        $length = strlen($id);

        if ($length <= 4) {
            return $id;
        }

        $start = $length > 8 ? substr($id, 0, 4) : '';
        $end = substr($id, $length > 8 ? -4 : -2);

        return $start.str_repeat('*', $length - strlen($start) - strlen($end)).$end;
    }
}