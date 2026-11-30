// Mengisi koordinat GPS ke form absen sebelum dikirim.
// Jarak ke kantor tetap dihitung di server; bila izin lokasi ditolak, form tetap terkirim
// dan server mencatatnya sebagai "tidak terverifikasi".
document.querySelectorAll('form[data-absen]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (form.dataset.lokasiSiap === '1' || !('geolocation' in navigator)) {
            return;
        }

        event.preventDefault();
        const tombol = form.querySelector('button[type="submit"]');
        const teksAsli = tombol ? tombol.innerHTML : '';

        const tombolBulat = tombol && tombol.classList.contains('absen-blob');

        if (tombol) {
            tombol.disabled = true;
            tombol.setAttribute('aria-busy', 'true');
            if (tombolBulat) {
                tombol.classList.add('memuat');
            } else {
                tombol.textContent = 'Mengambil lokasi…';
            }
        }

        const kirim = () => {
            if (form.dataset.lokasiSiap === '1') {
                return;
            }
            clearTimeout(pengaman);
            form.dataset.lokasiSiap = '1';
            if (tombol) {
                tombol.disabled = false;
                tombol.removeAttribute('aria-busy');
                tombol.innerHTML = teksAsli;
            }
            form.requestSubmit(tombol || undefined);
        };

        // Batas waktu bawaan GPS tidak berjalan selama pop-up izin dibiarkan; form tetap terkirim setelah 10 detik.
        const pengaman = setTimeout(kirim, 10000);

        navigator.geolocation.getCurrentPosition(
            (posisi) => {
                form.querySelector('[name="latitude"]').value = posisi.coords.latitude;
                form.querySelector('[name="longitude"]').value = posisi.coords.longitude;
                form.querySelector('[name="akurasi"]').value = Math.round(posisi.coords.accuracy);
                kirim();
            },
            kirim,
            { enableHighAccuracy: true, timeout: 8000, maximumAge: 0 },
        );
    });
});
