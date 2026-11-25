@extends('layouts.admin')
@section('title', __('messages.admin_users_title'))
@section('heading', __('messages.admin_users_title'))
@section('subheading', __('messages.admin_users_sub'))

@section('content')
<div class="bg-white/80 backdrop-blur-md rounded-2xl border-2 border-white shadow-md overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="bg-[#A8C6E7]/20 text-slate-600 text-left">
            <tr><th class="px-6 py-3 font-semibold">{{ __('messages.admin_users_col_name') }}</th><th class="px-6 py-3 font-semibold">{{ __('messages.admin_users_col_email') }}</th><th class="px-6 py-3 font-semibold">{{ __('messages.admin_users_col_role') }}</th><th class="px-6 py-3 font-semibold">{{ __('messages.admin_users_col_balance') }}</th><th class="px-6 py-3 font-semibold">{{ __('messages.admin_users_col_summary') }}</th><th class="px-6 py-3 font-semibold">{{ __('messages.admin_users_col_reconcile') }}</th><th class="px-6 py-3 font-semibold">{{ __('messages.admin_users_col_registered') }}</th></tr>
        </thead>
        <tbody class="divide-y divide-[#A8C6E7]/30">
            @forelse($users as $user)
                @php $wallet = $wallets->get($user->id); @endphp
                <tr class="hover:bg-[#FFF7D6]/60">
                    <td class="px-6 py-3 font-bold text-slate-700">{{ $user->name }}</td>
                    <td class="px-6 py-3">{{ $user->email }}</td>
                    <td class="px-6 py-3"><span class="text-xs font-bold px-3 py-1 rounded-full {{ $user->role === 'admin' ? 'bg-[#FFE08A] text-slate-700' : 'bg-[#A8C6E7]/30 text-[#7FA8D6]' }}">{{ $user->role }}</span></td>
                    <td class="px-6 py-3 font-semibold">{{ \App\Support\Format::rupiah($user->balance) }}</td>
                    <td class="px-6 py-3 text-xs text-slate-600">
                        @if($wallet){{ \App\Support\Format::rupiah($wallet->total_isi) }} / {{ \App\Support\Format::rupiah($wallet->total_bayar) }} / {{ \App\Support\Format::rupiah($wallet->total_refund) }}@endif
                    </td>
                    <td class="px-6 py-3">
                        @if($wallet)
                            <span class="text-xs font-bold {{ $wallet->saldo_cocok ? 'text-emerald-600' : 'text-rose-600' }}">{{ $wallet->saldo_cocok ? __('messages.admin_users_match') : __('messages.admin_users_mismatch') }}</span>
                        @endif
                    </td>
                    <td class="px-6 py-3 text-slate-500">{{ $user->created_at?->format('d M Y') }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-6 py-8 text-center text-slate-500">{{ __('messages.admin_users_empty') }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
