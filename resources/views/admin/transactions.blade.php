@extends('layouts.admin')
@section('title', __('messages.admin_tx_title'))
@section('heading', __('messages.admin_tx_title'))
@section('subheading', __('messages.admin_tx_sub'))

@section('content')
<h2 class="font-bold text-slate-700 mb-3">{{ __('messages.admin_tx_bookings') }}</h2>
<div class="bg-white/80 backdrop-blur-md rounded-2xl border-2 border-white shadow-md overflow-hidden">
    @include('admin._transactions-table')
</div>
<div class="mt-4 mb-10">{{ $transactions->links() }}</div>

<h2 class="font-bold text-slate-700 mb-3">{{ __('messages.admin_tx_topups') }}</h2>
<div class="bg-white/80 backdrop-blur-md rounded-2xl border-2 border-white shadow-md overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="bg-[#A8C6E7]/20 text-slate-600 text-left">
            <tr><th class="px-6 py-3 font-semibold">{{ __('messages.admin_tx_col_ref') }}</th><th class="px-6 py-3 font-semibold">{{ __('messages.admin_tx_col_user') }}</th><th class="px-6 py-3 font-semibold">{{ __('messages.admin_tx_col_method') }}</th><th class="px-6 py-3 font-semibold">{{ __('messages.admin_tx_col_amount') }}</th><th class="px-6 py-3 font-semibold">{{ __('messages.admin_col_status') }}</th><th class="px-6 py-3 font-semibold">{{ __('messages.admin_tx_col_created') }}</th></tr>
        </thead>
        <tbody class="divide-y divide-[#A8C6E7]/30">
            @forelse($topups as $topup)
                <tr class="hover:bg-[#FFF7D6]/60">
                    <td class="px-6 py-3 font-bold text-slate-700">{{ $topup->reference }}</td>
                    <td class="px-6 py-3">{{ $topup->user->name }}</td>
                    <td class="px-6 py-3">{{ $topup->paymentMethod->label }}</td>
                    <td class="px-6 py-3 font-semibold text-[#E0A93B]">{{ \App\Support\Format::rupiah($topup->amount) }}</td>
                    <td class="px-6 py-3"><x-status-badge :status="$topup->status" :label="$topup->statusLabel()" /></td>
                    <td class="px-6 py-3 text-slate-500 whitespace-nowrap">{{ $topup->created_at->setTimezone('Asia/Jakarta')->format('d M Y H:i') }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-6 py-8 text-center text-slate-500">{{ __('messages.admin_tx_empty_topups') }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $topups->links() }}</div>
@endsection
