{{-- Memperbarui badge status setiap 60 detik untuk semua elemen [data-flight-id] di halaman. --}}
<script>
(() => {
    const endpoint = @json(route('flights.status'));
    const base = @json(\App\Support\StatusStyle::BASE);
    const classes = @json(\App\Support\StatusStyle::CLASSES);

    async function refreshStatuses() {
        const ids = [...new Set([...document.querySelectorAll('[data-flight-id]')].map((node) => node.dataset.flightId))];
        if (ids.length === 0 || document.hidden) return;

        try {
            const response = await fetch(`${endpoint}?ids=${ids.join(',')}`, { headers: { Accept: 'application/json' } });
            if (!response.ok) return;
            const payload = await response.json();

            payload.data.forEach((flight) => {
                document.querySelectorAll(`[data-flight-id="${flight.id}"]`).forEach((node) => {
                    const badge = node.querySelector('[data-status-badge]');
                    if (badge) {
                        badge.textContent = flight.label;
                        badge.className = `${base} ${classes[flight.status] ?? classes.unknown}`;
                    }
                    const gate = node.querySelector('[data-gate]');
                    if (gate) gate.textContent = flight.gate ? `Gate ${flight.gate}` : '';
                    const seats = node.querySelector('[data-seats]');
                    if (seats) seats.textContent = `Sisa ${flight.seats_available} kursi`;
                    const estimate = node.querySelector('[data-estimated]');
                    if (estimate) estimate.textContent = flight.estimated_departure && flight.delay_minutes > 0 ? `Perkiraan berangkat ${flight.estimated_departure}` : '';
                });
            });

            const stamp = document.querySelector('[data-realtime-stamp]');
            if (stamp) stamp.textContent = new Date(payload.checked_at).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
        } catch (error) {
            // Jaringan putus: coba lagi pada putaran berikutnya.
        }
    }

    setInterval(refreshStatuses, 60000);
})();
</script>
