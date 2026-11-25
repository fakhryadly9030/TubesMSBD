<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel referensi (master data kecil yang dipakai tabel lain lewat foreign key):
 * negara ASEAN, kelas kabin, dan metode pembayaran top up.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('countries', function (Blueprint $table) {
            $table->char('code', 2)->primary();
            $table->string('name', 60);
        });

        Schema::create('seat_classes', function (Blueprint $table) {
            $table->string('code', 20)->primary();
            $table->string('label', 40);
            $table->decimal('multiplier', 4, 2);
            $table->unsignedSmallInteger('baggage_kg');
            $table->string('perk', 120);
            $table->unsignedSmallInteger('sort_order')->default(0);
        });

        Schema::create('payment_methods', function (Blueprint $table) {
            $table->string('code', 20)->primary();
            $table->string('label', 60);
            $table->string('category', 20);
            $table->string('va_prefix', 8)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
        });

        DB::statement('ALTER TABLE seat_classes ADD CONSTRAINT seat_classes_multiplier_check CHECK (multiplier > 0)');
        DB::statement("ALTER TABLE payment_methods ADD CONSTRAINT payment_methods_category_check CHECK (category IN ('virtual_account', 'e_wallet', 'qris'))");

        DB::table('countries')->insert([
            ['code' => 'ID', 'name' => 'Indonesia'],
            ['code' => 'MY', 'name' => 'Malaysia'],
            ['code' => 'SG', 'name' => 'Singapura'],
            ['code' => 'TH', 'name' => 'Thailand'],
            ['code' => 'VN', 'name' => 'Vietnam'],
            ['code' => 'PH', 'name' => 'Filipina'],
            ['code' => 'BN', 'name' => 'Brunei Darussalam'],
            ['code' => 'KH', 'name' => 'Kamboja'],
            ['code' => 'LA', 'name' => 'Laos'],
            ['code' => 'MM', 'name' => 'Myanmar'],
            ['code' => 'TL', 'name' => 'Timor Leste'],
        ]);

        DB::table('seat_classes')->insert([
            ['code' => 'economy', 'label' => 'Ekonomi', 'multiplier' => 1.00, 'baggage_kg' => 20, 'perk' => 'Bagasi 20 kg', 'sort_order' => 1],
            ['code' => 'premium', 'label' => 'Premium Ekonomi', 'multiplier' => 1.40, 'baggage_kg' => 30, 'perk' => 'Bagasi 30 kg, kursi lebih lega', 'sort_order' => 2],
            ['code' => 'business', 'label' => 'Bisnis', 'multiplier' => 2.20, 'baggage_kg' => 40, 'perk' => 'Bagasi 40 kg, lounge, makanan', 'sort_order' => 3],
        ]);

        DB::table('payment_methods')->insert([
            ['code' => 'bca_va', 'label' => 'BCA Virtual Account', 'category' => 'virtual_account', 'va_prefix' => '39358', 'is_active' => true, 'sort_order' => 1],
            ['code' => 'bni_va', 'label' => 'BNI Virtual Account', 'category' => 'virtual_account', 'va_prefix' => '8808', 'is_active' => true, 'sort_order' => 2],
            ['code' => 'bri_va', 'label' => 'BRI Virtual Account', 'category' => 'virtual_account', 'va_prefix' => '26215', 'is_active' => true, 'sort_order' => 3],
            ['code' => 'mandiri_va', 'label' => 'Mandiri Virtual Account', 'category' => 'virtual_account', 'va_prefix' => '89508', 'is_active' => true, 'sort_order' => 4],
            ['code' => 'qris', 'label' => 'QRIS', 'category' => 'qris', 'va_prefix' => null, 'is_active' => true, 'sort_order' => 5],
            ['code' => 'gopay', 'label' => 'GoPay', 'category' => 'e_wallet', 'va_prefix' => null, 'is_active' => true, 'sort_order' => 6],
            ['code' => 'ovo', 'label' => 'OVO', 'category' => 'e_wallet', 'va_prefix' => null, 'is_active' => true, 'sort_order' => 7],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_methods');
        Schema::dropIfExists('seat_classes');
        Schema::dropIfExists('countries');
    }
};
