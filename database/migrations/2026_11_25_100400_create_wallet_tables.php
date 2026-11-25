<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Dompet (saldo) pengguna:
 * - wallet_topups: permintaan isi saldo (menunggu pembayaran -> berhasil/kedaluwarsa).
 * - wallet_transactions: buku besar mutasi saldo (append-only). users.balance hanya
 *   boleh berubah lewat baris di tabel ini (dijaga trigger).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE SEQUENCE IF NOT EXISTS seq_topup_reference START 1');

        Schema::create('wallet_topups', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique()
                ->default(DB::raw("('TU' || to_char(now() AT TIME ZONE 'Asia/Jakarta', 'YYMMDD') || lpad(nextval('seq_topup_reference')::text, 6, '0'))"));
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->unsignedBigInteger('amount');
            $table->string('method', 20);
            $table->string('payment_code', 40);
            $table->string('status', 12)->default('pending');
            $table->timestampTz('expires_at');
            $table->timestampTz('paid_at')->nullable();
            $table->timestampsTz();

            $table->foreign('method')->references('code')->on('payment_methods')->restrictOnDelete();
            $table->index(['user_id', 'created_at']);
            $table->index(['status', 'expires_at']);
        });

        DB::statement('ALTER TABLE wallet_topups ADD CONSTRAINT wallet_topups_amount_check CHECK (amount BETWEEN 10000 AND 10000000)');
        DB::statement("ALTER TABLE wallet_topups ADD CONSTRAINT wallet_topups_status_check CHECK (status IN ('pending', 'success', 'expired', 'cancelled'))");

        Schema::create('wallet_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('type', 10);
            $table->unsignedBigInteger('amount');
            $table->bigInteger('balance_before');
            $table->bigInteger('balance_after');
            $table->foreignId('topup_id')->nullable()->constrained('wallet_topups')->restrictOnDelete();
            $table->foreignId('booking_id')->nullable()->constrained('bookings')->restrictOnDelete();
            $table->string('description');
            $table->timestampTz('created_at')->useCurrent();

            $table->index(['user_id', 'created_at']);
        });

        DB::statement("ALTER TABLE wallet_transactions ADD CONSTRAINT wallet_transactions_type_check CHECK (type IN ('opening', 'topup', 'payment', 'refund'))");
        DB::statement('ALTER TABLE wallet_transactions ADD CONSTRAINT wallet_transactions_amount_check CHECK (amount > 0)');
        DB::statement('ALTER TABLE wallet_transactions ADD CONSTRAINT wallet_transactions_balance_check CHECK (balance_after >= 0)');
        DB::statement("ALTER TABLE wallet_transactions ADD CONSTRAINT wallet_transactions_reference_check CHECK (
            (type = 'opening' AND topup_id IS NULL AND booking_id IS NULL)
            OR (type = 'topup' AND topup_id IS NOT NULL)
            OR (type IN ('payment', 'refund') AND booking_id IS NOT NULL)
        )");

        // Satu top up hanya boleh menambah saldo sekali; satu pesanan hanya sekali dibayar dan sekali direfund.
        DB::statement('CREATE UNIQUE INDEX wallet_transactions_topup_unique ON wallet_transactions (topup_id) WHERE topup_id IS NOT NULL');
        DB::statement('CREATE UNIQUE INDEX wallet_transactions_booking_unique ON wallet_transactions (booking_id, type) WHERE booking_id IS NOT NULL');

        DB::statement('ALTER TABLE users ADD CONSTRAINT users_balance_check CHECK (balance >= 0)');

        // Saldo lama (dari simulasi isi saldo sebelumnya) dicatat sebagai saldo awal di buku besar.
        DB::statement("INSERT INTO wallet_transactions (user_id, type, amount, balance_before, balance_after, description, created_at)
            SELECT id, 'opening', balance, 0, balance, 'Saldo awal (data sebelum buku besar dibuat)', now()
            FROM users WHERE balance > 0");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_balance_check');
        Schema::dropIfExists('wallet_transactions');
        Schema::dropIfExists('wallet_topups');
        DB::statement('DROP SEQUENCE IF EXISTS seq_topup_reference');
    }
};
