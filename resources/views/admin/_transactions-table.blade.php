<div class="overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="bg-[#A8C6E7]/20 text-slate-600 text-left">
            <tr>
                <th class="px-6 py-3 font-semibold">Kode</th>
                <th class="px-6 py-3 font-semibold">Pelanggan</th>
                <th class="px-6 py-3 font-semibold">Penerbangan</th>
                <th class="px-6 py-3 font-semibold">Pax</th>
                <th class="px-6 py-3 font-semibold">Total</th>
                <th class="px-6 py-3 font-semibold">Status</th>
                <th class="px-6 py-3 font-semibold">Dipesan</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-[#A8C6E7]/30">
            @forelse($transactions as $booking)
                <tr class="hover:bg-[#FFF7D6]/60">
                    <td class="px-6 py-3 font-bold text-slate-700 tracking-wider">{{ $booking->booking_code }}</td>
                    <td class="px-6 py-3">{{ $booking->user->name }}</td>
                    <td class="px-6 py-3">{{ $booking->schedule->flight_iata }} <span class="text-slate-500">({{ $booking->schedule->dep_iata }}&rarr;{{ $booking->schedule->arr_iata }}, {{ $booking->schedule->departureLocal()->format('d M H:i') }})</span></td>
                    <td class="px-6 py-3">{{ $booking->passenger_count }}</td>
                    <td class="px-6 py-3 font-semibold text-[#E0A93B]">{{ \App\Support\Format::rupiah($booking->total_amount) }}</td>
                    <td class="px-6 py-3"><x-status-badge :status="$booking->status" :label="$booking->statusLabel()" /></td>
                    <td class="px-6 py-3 text-slate-500 whitespace-nowrap">{{ $booking->created_at->setTimezone('Asia/Jakarta')->format('d M Y H:i') }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-6 py-8 text-center text-slate-500">Belum ada pesanan.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
