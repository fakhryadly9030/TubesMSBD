@extends('layouts.app')
@section('title', __('messages.wallet_title'))

@section('content')
@php
    $card = 'bg-white/80 backdrop-blur-md rounded-3xl border-2 border-white shadow-xl p-6';
    $amount = old('amount', max(\App\Services\WalletService::MIN_TOPUP, min(\App\Services\WalletService::MAX_TOPUP, $suggestedAmount)));
@endphp
<div class="mb-8">
    <h1 class="text-3xl md:text-4xl font-bold text-[#7FA8D6]">{{ __('messages.wallet_heading') }}</h1>
    <p class="text-slate-600 mt-2">{{ __('messages.wallet_sub') }}</p>
</div>

<div class="grid lg:grid-cols-3 gap-6 mb-8">
    <div class="{{ $card }} space-y-3">
        <p class="text-sm font-semibold text-slate-500">{{ __('messages.wallet_current_balance') }}</p>
        <p class="text-4xl font-bold text-[#E0A93B]">{{ \App\Support\Format::rupiah($user->balance) }}</p>
        @if($summary)
            <dl class="text-sm space-y-1 border-t border-[#A8C6E7]/40 pt-3">
                <div class="flex justify-between"><dt class="text-slate-500">{{ __('messages.wallet_total_topup') }}</dt><dd class="font-semibold">{{ \App\Support\Format::rupiah($summary->total_isi) }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">{{ __('messages.wallet_total_payment') }}</dt><dd class="font-semibold">{{ \App\Support\Format::rupiah($summary->total_bayar) }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">{{ __('messages.wallet_total_refund') }}</dt><dd class="font-semibold">{{ \App\Support\Format::rupiah($summary->total_refund) }}</dd></div>
            </dl>
        @endif
    </div>

    <form method="POST" action="{{ route('wallet.topup.store') }}" class="{{ $card }} lg:col-span-2 space-y-4">
        @csrf
        <h2 class="text-xl font-bold text-slate-700">{{ __('messages.wallet_topup_heading') }}</h2>
        <div>
            <label class="block text-sm font-semibold text-slate-700 mb-1">{!! __('messages.wallet_amount_label') !!}</label>
            <input type="number" name="amount" min="{{ \App\Services\WalletService::MIN_TOPUP }}" max="{{ \App\Services\WalletService::MAX_TOPUP }}" step="1000" value="{{ $amount }}" required
                   class="w-full rounded-xl border-2 border-[#A8C6E7]/50 bg-white px-4 py-2.5 focus:outline-none focus:border-[#7FA8D6]">
            <div class="flex flex-wrap gap-2 text-xs mt-2">
                @foreach([50000, 100000, 250000, 500000, 1000000, 2000000] as $preset)
                    <button type="button" onclick="this.closest('form').amount.value = {{ $preset }}" class="bg-[#A8C6E7]/30 text-[#7FA8D6] font-bold px-3 py-1 rounded-full hover:bg-[#A8C6E7]/50">{{ \App\Support\Format::rupiah($preset) }}</button>
                @endforeach
            </div>
        </div>
        <div>
            <p class="block text-sm font-semibold text-slate-700 mb-2">{{ __('messages.wallet_payment_method') }}</p>
            <div class="grid sm:grid-cols-2 gap-2">
                @foreach($methods as $method)
                    <label class="cursor-pointer">
                        <input type="radio" name="method" value="{{ $method->code }}" class="peer sr-only" @checked(old('method', 'bca_va') === $method->code)>
                        <div class="rounded-xl border-2 border-[#A8C6E7]/40 bg-white px-4 py-2.5 text-sm peer-checked:border-[#7FA8D6] peer-checked:bg-[#A8C6E7]/20 transition">
                            <span class="font-semibold text-slate-700">{{ $method->label }}</span>
                        </div>
                    </label>
                @endforeach
            </div>
        </div>
        <button class="bg-[#E0A93B] hover:bg-[#cf9a2f] text-white font-bold px-8 py-2.5 rounded-full shadow-md transition">{{ __('messages.wallet_create_code_btn') }}</button>
        <p class="text-xs text-slate-500">{{ __('messages.wallet_code_validity_note', ['minutes' => \App\Services\WalletService::TOPUP_VALID_MINUTES]) }}</p>
    </form>
</div>

@if($pendingTopups->isNotEmpty())
    <h2 class="text-xl font-bold text-slate-700 mb-3">{{ __('messages.wallet_pending_heading') }}</h2>
    <div class="space-y-3 mb-8">
        @foreach($pendingTopups as $topup)
            <a href="{{ route('wallet.topup.show', $topup->reference) }}" class="bg-white/80 rounded-2xl border-2 border-white shadow-md p-4 flex justify-between items-center hover:shadow-lg transition">
                <div>
                    <p class="font-bold text-slate-700">{{ \App\Support\Format::rupiah($topup->amount) }} &middot; {{ $topup->paymentMethod->label }}</p>
                    <p class="text-xs text-slate-500">{{ $topup->reference }} &middot; {{ __('messages.wallet_valid_until', ['time' => $topup->expires_at->setTimezone('Asia/Jakarta')->format('H:i')]) }}</p>
                </div>
                <span class="text-sm font-semibold text-[#7FA8D6]">{{ __('messages.wallet_view_instructions') }} &rarr;</span>
            </a>
        @endforeach
    </div>
@endif

<h2 class="text-xl font-bold text-slate-700 mb-3">{{ __('messages.wallet_ledger_heading') }}</h2>
<div class="bg-white/80 backdrop-blur-md rounded-2xl border-2 border-white shadow-md overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="bg-[#A8C6E7]/20 text-slate-600 text-left">
            <tr>
                <th class="px-5 py-3 font-semibold">{{ __('messages.wallet_col_time') }}</th>
                <th class="px-5 py-3 font-semibold">{{ __('messages.wallet_col_desc') }}</th>
                <th class="px-5 py-3 font-semibold text-right">{{ __('messages.wallet_col_in') }}</th>
                <th class="px-5 py-3 font-semibold text-right">{{ __('messages.wallet_col_out') }}</th>
                <th class="px-5 py-3 font-semibold text-right">{{ __('messages.wallet_col_balance') }}</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-[#A8C6E7]/30">
            @forelse($transactions as $transaction)
                <tr class="hover:bg-[#FFF7D6]/60">
                    <td class="px-5 py-3 text-slate-500 whitespace-nowrap">{{ $transaction->created_at->setTimezone('Asia/Jakarta')->format('d M Y H:i') }}</td>
                    <td class="px-5 py-3">
                        <p class="font-semibold text-slate-700">{{ $transaction->typeLabel() }}</p>
                        <p class="text-xs text-slate-500">
                            @if($transaction->booking)
                                <a href="{{ route('booking.payment', $transaction->booking->booking_code) }}" class="hover:underline">{{ $transaction->description }}</a>
                            @else
                                {{ $transaction->description }}
                            @endif
                        </p>
                    </td>
                    <td class="px-5 py-3 text-right font-semibold text-emerald-600">{{ $transaction->isCredit() ? \App\Support\Format::rupiah($transaction->amount) : '' }}</td>
                    <td class="px-5 py-3 text-right font-semibold text-rose-600">{{ $transaction->isCredit() ? '' : \App\Support\Format::rupiah($transaction->amount) }}</td>
                    <td class="px-5 py-3 text-right font-bold text-slate-700">{{ \App\Support\Format::rupiah($transaction->balance_after) }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-5 py-8 text-center text-slate-500">{{ __('messages.wallet_ledger_empty') }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-6">{{ $transactions->links() }}</div>
@endsection
