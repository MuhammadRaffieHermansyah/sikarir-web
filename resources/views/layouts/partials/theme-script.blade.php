{{-- Pasang class `dark` sebelum halaman digambar supaya tidak berkedip terang. Nilai disimpan oleh $store.theme (BlatUI). --}}
<script>
    (function () {
        try {
            if (localStorage.getItem('theme:mode') === 'dark') {
                document.documentElement.classList.add('dark');
            }
        } catch (e) {}
    })();
</script>
