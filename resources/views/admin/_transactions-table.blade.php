<div class="overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="bg-[#A8C6E7]/20 text-slate-600 text-left">
            <tr>
                <th class="px-6 py-3 font-semibold">Kode</th>
                <th class="px-6 py-3 font-semibold">Pelanggan</th>
                <th class="px-6 py-3 font-semibold">Penerbangan</th>
                <th class="px-6 py-3 font-semibold">Total</th>
                <th class="px-6 py-3 font-semibold">Metode</th>
                <th class="px-6 py-3 font-semibold">Status</th>
                <th class="px-6 py-3 font-semibold">Tanggal</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-[#A8C6E7]/30">
            @foreach($transactions as $t)
                <tr class="hover:bg-[#FFF7D6]/60">
                    <td class="px-6 py-3 font-bold text-slate-700">{{ $t['code'] }}</td>
                    <td class="px-6 py-3">{{ $t['customer'] }}</td>
                    <td class="px-6 py-3">{{ $t['flight']['number'] }} <span class="text-slate-500">({{ $t['flight']['from'] }}&rarr;{{ $t['flight']['to'] }})</span></td>
                    <td class="px-6 py-3 font-semibold text-[#E0A93B]">{{ \App\Support\DummyData::rupiah($t['total']) }}</td>
                    <td class="px-6 py-3">{{ $t['method'] }}</td>
                    <td class="px-6 py-3"><x-status-badge :status="$t['status']" /></td>
                    <td class="px-6 py-3 text-slate-500">{{ $t['created_at']->format('d M Y') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
