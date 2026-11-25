@extends('layouts.app')
@section('title', 'Isi Saldo '.$topup->reference.' | AeroFind')

@section('content')
@php $method = $topup->paymentMethod; @endphp
<div class="max-w-2xl mx-auto">
    <a href="{{ route('wallet.index') }}" class="text-sm font-semibold text-[#7FA8D6] hover:underline">&larr; Kembali ke dompet</a>

    <div class="bg-white/80 backdrop-blur-md rounded-3xl border-2 border-white shadow-xl p-8 mt-4 space-y-5">
        <div class="flex justify-between items-start gap-4">
            <div>
                <p class="text-xs text-slate-500">No. referensi {{ $topup->reference }}</p>
                <h1 class="text-2xl font-bold text-slate-700">{{ $method->label }}</h1>
            </div>
            <x-status-badge :status="$topup->status" :label="$topup->statusLabel()" />
        </div>

        <div class="bg-[#A8C6E7]/20 rounded-2xl p-5 text-center">
            <p class="text-sm text-slate-500">Jumlah yang harus dibayar</p>
            <p class="text-3xl font-bold text-[#E0A93B]">{{ \App\Support\Format::rupiah($topup->amount) }}</p>
        </div>

        @if($topup->isPending())
            @if($method->category === 'qris')
                <div class="flex flex-col items-center gap-2">
                    <div class="rounded-3xl border-2 border-[#A8C6E7]/60 bg-white p-4 shadow-sm">
                        <p class="text-center text-xs font-bold tracking-wide text-slate-500 mb-2">QRIS &middot; AeroFind (simulasi)</p>
                        <div id="qris-code" data-payload="{{ $topup->qrPayload() }}" class="w-56 h-56 flex items-center justify-center text-xs text-slate-400" role="img" aria-label="QR code pembayaran {{ $topup->reference }}">Memuat QR&hellip;</div>
                        <p class="text-center text-sm font-bold text-slate-700 mt-2">{{ \App\Support\Format::rupiah($topup->amount) }}</p>
                    </div>
                    <p class="text-xs text-slate-500 text-center max-w-sm">QR ini hanya untuk demo dan tidak bisa dibayar dengan aplikasi sungguhan. Pakai tombol simulasi di bawah.</p>
                </div>
            @endif
            <div>
                <p class="text-sm font-semibold text-slate-700 mb-1">
                    {{ $method->category === 'virtual_account' ? 'Nomor Virtual Account' : ($method->category === 'qris' ? 'Kode QRIS' : 'Kode pembayaran') }}
                </p>
                <div class="flex items-center gap-2">
                    <code id="payment-code" class="flex-1 bg-white rounded-xl border-2 border-[#A8C6E7]/50 px-4 py-3 text-lg font-bold tracking-widest text-slate-800 break-all">{{ $topup->payment_code }}</code>
                    <button type="button" onclick="navigator.clipboard.writeText(document.getElementById('payment-code').textContent.trim()); this.textContent = 'Tersalin'" class="bg-[#7FA8D6] text-white text-sm font-semibold px-4 py-3 rounded-xl">Salin</button>
                </div>
                <p class="text-sm text-slate-600 mt-2">Bayar sebelum <b>{{ $topup->expires_at->setTimezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</b>
                    (sisa <span class="font-bold text-rose-600" data-countdown="{{ $topup->expires_at->toIso8601String() }}">--:--</span>)</p>
            </div>

            <ol class="list-decimal ml-5 text-sm text-slate-600 space-y-1">
                @if($method->category === 'virtual_account')
                    <li>Buka m-banking / ATM, pilih menu Transfer &rarr; Virtual Account.</li>
                    <li>Masukkan nomor VA di atas, pastikan nama tagihan &ldquo;AeroFind - {{ auth()->user()->name }}&rdquo;.</li>
                    <li>Bayar tepat {{ \App\Support\Format::rupiah($topup->amount) }}.</li>
                @elseif($method->category === 'qris')
                    <li>Buka aplikasi bank/e-wallet yang mendukung QRIS.</li>
                    <li>Pindai QR AeroFind dan pastikan nominal {{ \App\Support\Format::rupiah($topup->amount) }}.</li>
                @else
                    <li>Buka aplikasi {{ $method->label }}, pilih menu Bayar.</li>
                    <li>Masukkan kode pembayaran di atas dan konfirmasi.</li>
                @endif
                <li>Saldo bertambah otomatis setelah pembayaran diterima.</li>
            </ol>

            <div class="border-t border-[#A8C6E7]/40 pt-4 flex flex-wrap gap-3 items-center">
                <form method="POST" action="{{ route('wallet.topup.pay', $topup->reference) }}">@csrf
                    <button class="bg-[#E0A93B] hover:bg-[#cf9a2f] text-white font-bold px-6 py-2.5 rounded-full shadow-md transition">Simulasikan pembayaran berhasil</button>
                </form>
                <form method="POST" action="{{ route('wallet.topup.cancel', $topup->reference) }}" onsubmit="return confirm('Batalkan top up ini?')">@csrf
                    <button class="text-rose-500 hover:underline text-sm font-semibold">Batalkan</button>
                </form>
            </div>
            <p class="text-xs text-slate-500">Mode demo: tombol simulasi menggantikan notifikasi (callback) dari bank/payment gateway. Saldo ditambah oleh procedure <code>sp_konfirmasi_topup</code>.</p>
        @elseif($topup->status === 'success')
            <p class="text-sm text-emerald-700 font-semibold">Pembayaran diterima {{ $topup->paid_at->setTimezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB. Saldo sudah bertambah.</p>
        @else
            <p class="text-sm text-slate-600">Top up ini {{ strtolower($topup->statusLabel()) }}. Buat permintaan baru dari halaman dompet bila masih ingin mengisi saldo.</p>
        @endif
    </div>
</div>
@endsection

@push('scripts')
    @include('partials.countdown')
    @if($topup->isPending() && $topup->paymentMethod->category === 'qris')
        <script src="{{ asset('js/qrcode-generator.js') }}"></script>
        <script>
        (() => {
            const box = document.getElementById('qris-code');
            if (!box || typeof qrcode !== 'function') return;
            const qr = qrcode(0, 'M');
            qr.addData(box.dataset.payload);
            qr.make();
            box.innerHTML = qr.createSvgTag({ cellSize: 6, margin: 0 });
            const svg = box.querySelector('svg');
            if (svg) { svg.setAttribute('width', '100%'); svg.setAttribute('height', '100%'); }
        })();
        </script>
    @endif
@endpush