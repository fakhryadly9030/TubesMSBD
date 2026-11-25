{{-- Hitung mundur untuk elemen [data-countdown="<ISO8601>"]; muat ulang halaman saat waktu habis. --}}
<script>
(() => {
    const nodes = document.querySelectorAll('[data-countdown]');
    if (nodes.length === 0) return;

    const tick = () => nodes.forEach((node) => {
        const seconds = Math.max(0, Math.floor((new Date(node.dataset.countdown) - Date.now()) / 1000));
        node.textContent = `${String(Math.floor(seconds / 60)).padStart(2, '0')}:${String(seconds % 60).padStart(2, '0')}`;
        if (seconds === 0 && !node.dataset.reloaded) {
            node.dataset.reloaded = '1';
            setTimeout(() => window.location.reload(), 1500);
        }
    });

    tick();
    setInterval(tick, 1000);
})();
</script>
