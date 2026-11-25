@extends('layouts.app')
@section('title', __('messages.topup_title', ['ref' => $topup->reference]))

@section('content')
@php $method = $topup->paymentMethod; @endphp
<div class="max-w-2xl mx-auto">
    <a href="{{ route('wallet.index') }}" class="text-sm font-semibold text-[#7FA8D6] hover:underline">&larr; {{ __('messages.topup_back') }}</a>

    <div class="bg-white/80 backdrop-blur-md rounded-3xl border-2 border-white shadow-xl p-8 mt-4 space-y-5">
        <div class="flex justify-between items-start gap-4">
            <div>
                <p class="text-xs text-slate-500">{{ __('messages.topup_ref_no', ['ref' => $topup->reference]) }}</p>
                <h1 class="text-2xl font-bold text-slate-700">{{ $method->label }}</h1>
            </div>
            <x-status-badge :status="$topup->status" :label="$topup->statusLabel()" />
        </div>

        <div class="bg-[#A8C6E7]/20 rounded-2xl p-5 text-center">
            <p class="text-sm text-slate-500">{{ __('messages.topup_amount_due') }}</p>
            <p class="text-3xl font-bold text-[#E0A93B]">{{ \App\Support\Format::rupiah($topup->amount) }}</p>
        </div>

        @if($topup->isPending())
            @if($method->category === 'qris')
                <div class="flex flex-col items-center gap-2">
                    <div class="rounded-3xl border-2 border-[#A8C6E7]/60 bg-white p-4 shadow-sm">
                        <p class="text-center text-xs font-bold tracking-wide text-slate-500 mb-2">{!! __('messages.topup_qris_sim') !!}</p>
                        <div id="qris-code" data-payload="{{ $topup->qrPayload() }}" class="w-56 h-56 flex items-center justify-center text-xs text-slate-400" role="img" aria-label="{{ __('messages.topup_qris_aria', ['ref' => $topup->reference]) }}">{{ __('messages.topup_qris_loading') }}</div>
                        <p class="text-center text-sm font-bold text-slate-700 mt-2">{{ \App\Support\Format::rupiah($topup->amount) }}</p>
                    </div>
                    <p class="text-xs text-slate-500 text-center max-w-sm">{{ __('messages.topup_qris_note') }}</p>
                </div>
            @endif
            <div>
                <p class="text-sm font-semibold text-slate-700 mb-1">
                    {{ $method->category === 'virtual_account' ? __('messages.topup_va_label') : ($method->category === 'qris' ? __('messages.topup_qris_label') : __('messages.topup_code_label')) }}
                </p>
                <div class="flex items-center gap-2">
                    <code id="payment-code" class="flex-1 bg-white rounded-xl border-2 border-[#A8C6E7]/50 px-4 py-3 text-lg font-bold tracking-widest text-slate-800 break-all">{{ $topup->payment_code }}</code>
                    <button type="button" onclick="navigator.clipboard.writeText(document.getElementById('payment-code').textContent.trim()); this.textContent = @json(__('messages.topup_copied'))" class="bg-[#7FA8D6] text-white text-sm font-semibold px-4 py-3 rounded-xl">{{ __('messages.topup_copy') }}</button>
                </div>
                <p class="text-sm text-slate-600 mt-2">{{ __('messages.topup_pay_before') }} <b>{{ $topup->expires_at->setTimezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</b>
                    ({{ __('messages.topup_remaining') }} <span class="font-bold text-rose-600" data-countdown="{{ $topup->expires_at->toIso8601String() }}">--:--</span>)</p>
            </div>

            <ol class="list-decimal ml-5 text-sm text-slate-600 space-y-1">
                @if($method->category === 'virtual_account')
                    <li>{!! __('messages.topup_inst_va_1') !!}</li>
                    <li>{!! __('messages.topup_inst_va_2', ['name' => e(auth()->user()->name)]) !!}</li>
                    <li>{{ __('messages.topup_inst_va_3', ['amount' => \App\Support\Format::rupiah($topup->amount)]) }}</li>
                @elseif($method->category === 'qris')
                    <li>{{ __('messages.topup_inst_qris_1') }}</li>
                    <li>{{ __('messages.topup_inst_qris_2', ['amount' => \App\Support\Format::rupiah($topup->amount)]) }}</li>
                @else
                    <li>{{ __('messages.topup_inst_other_1', ['method' => $method->label]) }}</li>
                    <li>{{ __('messages.topup_inst_other_2') }}</li>
                @endif
                <li>{{ __('messages.topup_inst_final') }}</li>
            </ol>

            <div class="border-t border-[#A8C6E7]/40 pt-4 flex flex-wrap gap-3 items-center">
                <form method="POST" action="{{ route('wallet.topup.pay', $topup->reference) }}">@csrf
                    <button class="bg-[#E0A93B] hover:bg-[#cf9a2f] text-white font-bold px-6 py-2.5 rounded-full shadow-md transition">{{ __('messages.topup_simulate_btn') }}</button>
                </form>
                <form method="POST" action="{{ route('wallet.topup.cancel', $topup->reference) }}" onsubmit="return confirm(@json(__('messages.topup_cancel_confirm')))">@csrf
                    <button class="text-rose-500 hover:underline text-sm font-semibold">{{ __('messages.topup_cancel_btn') }}</button>
                </form>
            </div>
            <p class="text-xs text-slate-500">{!! __('messages.topup_demo_note') !!}</p>
        @elseif($topup->status === 'success')
            <p class="text-sm text-emerald-700 font-semibold">{{ __('messages.topup_paid_msg', ['time' => $topup->paid_at->setTimezone('Asia/Jakarta')->format('d M Y, H:i')]) }}</p>
        @else
            <p class="text-sm text-slate-600">{{ __('messages.topup_other_status_msg', ['status' => strtolower($topup->statusLabel())]) }}</p>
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