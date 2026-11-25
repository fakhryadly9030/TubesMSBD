<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pemesanan tiket, data penumpang, dan riwayat status pesanan.
 * booking_code, price_per_pax, dan expires_at diisi oleh trigger (lihat migrasi trigger).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->char('booking_code', 6)->unique();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('flight_id')->constrained('flights')->restrictOnDelete();
            $table->string('seat_class', 20);
            $table->unsignedSmallInteger('passenger_count');
            $table->unsignedBigInteger('price_per_pax');
            $table->unsignedBigInteger('total_amount')->storedAs('price_per_pax * passenger_count');
            $table->string('status', 12)->default('pending');
            $table->string('contact_email');
            $table->string('contact_phone', 20);
            $table->timestampTz('expires_at');
            $table->timestampTz('paid_at')->nullable();
            $table->timestampTz('cancelled_at')->nullable();
            $table->timestampsTz();

            $table->foreign('seat_class')->references('code')->on('seat_classes')->restrictOnDelete();
            $table->index(['user_id', 'created_at']);
            $table->index(['status', 'expires_at']);
            $table->index('flight_id');
        });

        DB::statement("ALTER TABLE bookings ADD CONSTRAINT bookings_status_check CHECK (status IN ('pending', 'paid', 'cancelled', 'expired'))");
        DB::statement('ALTER TABLE bookings ADD CONSTRAINT bookings_passenger_count_check CHECK (passenger_count BETWEEN 1 AND 5)');

        Schema::create('booking_passengers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->string('full_name', 100);
            $table->string('id_number', 30);
            $table->string('ticket_number', 16)->nullable()->unique();
            $table->timestampsTz();
        });

        Schema::create('booking_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->string('old_status', 12)->nullable();
            $table->string('new_status', 12);
            $table->timestampTz('changed_at')->useCurrent();

            $table->index(['booking_id', 'changed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_status_histories');
        Schema::dropIfExists('booking_passengers');
        Schema::dropIfExists('bookings');
    }
};
