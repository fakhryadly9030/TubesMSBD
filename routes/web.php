<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\FlightManagementController;
use App\Http\Controllers\AirlineController;
use App\Http\Controllers\AirportController;
use App\Http\Controllers\AirportLiveController;
use App\Http\Controllers\AirportMapController;
use App\Http\Controllers\AirportRecommendationController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\ChatbotController;
use App\Http\Controllers\FlightController;
use App\Http\Controllers\NavigationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\WalletController;
use App\Services\FusekiService;
use Illuminate\Support\Facades\Route;

// Rute Kategori Lokasi
Route::get('/category/location', [AirportController::class, 'locationCategory'])->name('category.location');

// Rute Kategori Telepon
Route::get('/category/web', [AirportController::class, 'phoneCategory'])->name('category.phone');

// Rute Kategori Operasional
Route::get('/category/operational', [AirportController::class, 'operationalCategory'])->name('category.operational');

// Rute Utama & Pencarian (Satu rute untuk halaman utama dan pencarian)
Route::get('/', [AirportController::class, 'index'])->name('home');

Route::get('/data-bandara', [AirportController::class, 'directory'])->name('airports.directory');

// Rute Pencarian Bandara
Route::get('/airports/map', [AirportMapController::class, 'map'])->name('airports.map');

// API saran pencarian huruf per huruf (dashboard utama)
Route::get('/api/airports/suggest', [AirportController::class, 'suggest'])->name('airports.suggest');

// API operasi real-time bandara (cuaca METAR + pesawat sekitar)
Route::get('/api/airports/{icao}/live', [AirportLiveController::class, 'show'])
    ->middleware('throttle:60,1')
    ->name('airports.live');

// Rute Halaman Detail Bandara
Route::get('/airports/{id}', [AirportController::class, 'show'])->name('airports.show');

// Rute Chatbot
Route::view('/chatbot', 'chatbot')->name('chatbot');

// API untuk komunikasi chatbot dengan Laravel dan Fuseki
Route::post('/chatbot/send', [
    ChatbotController::class,
    'chat',
])->name('chatbot.send');

// Rute Tes Fuseki (Bawaan)
Route::get('/test-fuseki', function (FusekiService $fuseki) {
    $query = <<<'SPARQL'
PREFIX af: <https://aerofind.example/id/>
PREFIX rdfs: <http://www.w3.org/2000/01/rdf-schema#>

SELECT ?airport ?name
WHERE {
    ?airport a af:Airport ;
             rdfs:label ?name .
}
LIMIT 10
SPARQL;

    try {
        $result = $fuseki->select($query);

        return response()->json([
            'status' => 'success',
            'message' => 'Laravel successfully connected to Fuseki.',
            'data' => $result['results']['bindings'] ?? [],
        ]);
    } catch (Throwable $e) {
        report($e);

        return response()->json([
            'status' => 'error',
            'message' => 'Query to Fuseki failed.',
        ], 500);
    }
});

// Rute untuk Rekomendasi Bandara Terdekat
Route::get(
    '/recommendations/nearest',
    [AirportRecommendationController::class, 'nearest']
);

// Rute untuk daftar bandara untuk peta
Route::get('/api/airports', [
    AirportMapController::class,
    'index',
]);

// Rute untuk Rekomendasi Bandara Terdekat (versi lengkap)
Route::get('/api/regions', [
    AirportMapController::class,
    'regions',
]);

// Rute untuk Navigasi Bandara
Route::get('/navigasi', [NavigationController::class, 'index'])
    ->name('navigation.index');

// Rute Pergantian Bahasa
Route::get('/lang/{locale}', function (string $locale) {
    if (! in_array($locale, ['id', 'en'], true)) {
        abort(400);
    }
    session(['locale' => $locale]);

    return redirect()->back(fallback: '/');
})->name('lang.switch');

/*
|--------------------------------------------------------------------------
| Autentikasi
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

/*
|--------------------------------------------------------------------------
| Maskapai & jadwal penerbangan (publik, data dari PostgreSQL + AirLabs)
|--------------------------------------------------------------------------
*/
Route::get('/maskapai', [AirlineController::class, 'index'])->name('airlines.index');
Route::get('/maskapai/{code}', [AirlineController::class, 'show'])->name('airlines.show');
Route::get('/bandara/{iata}/maskapai', [AirlineController::class, 'byAirport'])->name('airports.airlines');

Route::get('/penerbangan', [FlightController::class, 'index'])->name('flights.index');
Route::get('/penerbangan/{id}', [FlightController::class, 'show'])->whereNumber('id')->name('flights.show');

// Status penerbangan real-time (dipanggil berkala oleh browser)
Route::get('/api/penerbangan/status', [FlightController::class, 'status'])
    ->middleware('throttle:30,1')
    ->name('flights.status');

/*
|--------------------------------------------------------------------------
| Ticketing, dompet & transaksi (harus login)
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::get('/profil', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profil/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    Route::get('/dompet', [WalletController::class, 'index'])->name('wallet.index');
    Route::post('/dompet/isi-saldo', [WalletController::class, 'store'])->name('wallet.topup.store');
    Route::get('/dompet/isi-saldo/{reference}', [WalletController::class, 'show'])->name('wallet.topup.show');
    Route::post('/dompet/isi-saldo/{reference}/bayar', [WalletController::class, 'pay'])->name('wallet.topup.pay');
    Route::post('/dompet/isi-saldo/{reference}/batal', [WalletController::class, 'cancel'])->name('wallet.topup.cancel');

    Route::get('/tiket/{id}/pesan', [BookingController::class, 'create'])->whereNumber('id')->name('booking.create');
    Route::post('/tiket/{id}/pesan', [BookingController::class, 'store'])->whereNumber('id')->name('booking.store');

    Route::get('/pesanan', [BookingController::class, 'index'])->name('booking.index');
    Route::get('/pesanan/{code}/pembayaran', [BookingController::class, 'payment'])->name('booking.payment');
    Route::post('/pesanan/{code}/pembayaran', [BookingController::class, 'pay'])->name('booking.pay');
    Route::get('/pesanan/{code}/tiket', [BookingController::class, 'success'])->name('booking.success');
    Route::post('/pesanan/{code}/batal', [BookingController::class, 'cancel'])->name('booking.cancel');
});

/*
|--------------------------------------------------------------------------
| Admin
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/maskapai', [AdminController::class, 'airlines'])->name('airlines');
    Route::post('/maskapai/{airline}/status', [AdminController::class, 'toggleAirline'])->name('airlines.toggle');
    Route::post('/maskapai/{airline}/faktor-harga', [AdminController::class, 'updatePriceFactor'])->name('airlines.price-factor');
    Route::get('/penerbangan', [AdminController::class, 'flights'])->name('flights');
    Route::post('/penerbangan/sinkron', [AdminController::class, 'syncFlights'])->name('flights.sync');
    Route::get('/penerbangan/tambah', [FlightManagementController::class, 'create'])->name('flights.create');
    Route::post('/penerbangan', [FlightManagementController::class, 'store'])->name('flights.store');
    Route::get('/penerbangan/{flight}/ubah', [FlightManagementController::class, 'edit'])->whereNumber('flight')->name('flights.edit');
    Route::put('/penerbangan/{flight}', [FlightManagementController::class, 'update'])->whereNumber('flight')->name('flights.update');
    Route::delete('/penerbangan/{flight}', [FlightManagementController::class, 'destroy'])->whereNumber('flight')->name('flights.destroy');
    Route::get('/transaksi', [AdminController::class, 'transactions'])->name('transactions');
    Route::get('/pengguna', [AdminController::class, 'users'])->name('users');
});