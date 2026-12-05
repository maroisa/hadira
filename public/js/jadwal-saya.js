// Halaman Jadwal Saya.
// - Pilih satu hari: kartu lama menciut dan kartu baru membesar dengan animasi tinggi.
// - Penanda matcha meluncur di sepanjang rel ke hari yang dipilih, lalu berdenyut sekali.
// - Tanggal terpilih di kalender ikut pindah; tanggal di kalender bisa diklik untuk membuka detail.
// Tanpa JavaScript, <details name="jadwal-hari"> dan tautan kalender tetap berfungsi.
(() => {
    const semuaHari = [...document.querySelectorAll('details.hari')];
    if (semuaHari.length === 0) {
        return;
    }

    document.documentElement.classList.add('js-jadwal');
    const boleGerak = !window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const EASE_HALUS = 'cubic-bezier(.22, 1, .36, 1)';

    // Satu penanda per rel (pekan)
    const semuaRel = [...document.querySelectorAll('.rel')];
    semuaRel.forEach((rel) => {
        // <li> (bukan <span>) karena anak <ol> harus <li>; disembunyikan dari pembaca layar
        const penanda = document.createElement('li');
        penanda.className = 'rel-penanda';
        penanda.setAttribute('aria-hidden', 'true');
        penanda.addEventListener('transitionend', (event) => {
            if (event.propertyName !== 'translate') {
                return;
            }
            penanda.classList.remove('denyut');
            void penanda.offsetWidth;
            penanda.classList.add('denyut');
        });
        rel.appendChild(penanda);
        rel.penanda = penanda;
    });

    const tempatkanPenanda = (beranimasi = true) => {
        semuaRel.forEach((rel) => {
            const penanda = rel.penanda;
            const terbuka = rel.querySelector('details.hari[open]');
            if (!terbuka) {
                penanda.classList.remove('tampil');
                return;
            }
            const li = terbuka.closest('li');
            if (!beranimasi || !boleGerak) {
                penanda.style.transition = 'none';
            }
            penanda.style.setProperty('--penanda-y', `${li.offsetTop + li.offsetHeight / 2}px`);
            penanda.classList.add('tampil');
            if (!beranimasi || !boleGerak) {
                void penanda.offsetWidth;
                penanda.style.transition = '';
            }
        });
    };

    const tautanKalender = [...document.querySelectorAll('.kal-isi a[data-tanggal]')];
    const sinkronKalender = () => {
        const terbuka = semuaHari.find((d) => d.open);
        const tanggal = terbuka ? terbuka.closest('li').id.replace('hari-', '') : null;
        tautanKalender.forEach((a) => a.classList.toggle('dipilih', a.dataset.tanggal === tanggal));
    };

    // Gulir supaya detail hari terlihat utuh: di tengah layar bila muat, atau rata atas bila lebih tinggi dari layar.
    // Dihitung dari ukuran AKHIR kartu (setelah terbuka), bukan ukuran saat animasi baru mulai.
    const JARAK_ATAS = 24;
    const gulirKe = (li) => {
        const kotak = li.getBoundingClientRect();
        const ruang = window.innerHeight - JARAK_ATAS * 2;
        const geser = kotak.height <= ruang
            ? kotak.top - (window.innerHeight - kotak.height) / 2
            : kotak.top - JARAK_ATAS;
        window.scrollTo({ top: window.scrollY + geser, behavior: boleGerak ? 'smooth' : 'auto' });
    };

    const pilih = (target, gulir = false) => {
        const lama = semuaHari.find((d) => d.open && d !== target);
        const berubah = [target, lama].filter(Boolean);
        const tinggiLama = berubah.map((d) => d.getBoundingClientRect().height);

        if (target.open) {
            // Kartu yang sedang terbuka diklik lagi: tutup
            target.open = false;
        } else {
            target.open = true;
            if (lama) {
                lama.open = false;
            }
        }

        const tinggiBaru = berubah.map((d) => d.getBoundingClientRect().height);
        sinkronKalender();
        tempatkanPenanda();
        // Diukur sekarang: tata letak sudah dalam keadaan akhir, animasi tinggi belum dipasang
        if (gulir && target.open) {
            gulirKe(target.closest('li'));
        }

        if (!boleGerak) {
            return;
        }
        berubah.forEach((d, i) => {
            d.classList.add('beranimasi');
            const animasi = d.animate(
                [{ height: `${tinggiLama[i]}px` }, { height: `${tinggiBaru[i]}px` }],
                { duration: 420, easing: EASE_HALUS },
            );
            animasi.onfinish = animasi.oncancel = () => d.classList.remove('beranimasi');

            const isiBaru = d.open ? d.querySelector('.hari-lengkap') : d.querySelector('.tiket-tipis');
            isiBaru.animate(
                [{ opacity: 0, transform: 'scale(.985)' }, { opacity: 1, transform: 'none' }],
                { duration: 340, easing: 'ease-out' },
            );
        });
    };

    semuaHari.forEach((d) => {
        d.querySelector('summary').addEventListener('click', (event) => {
            event.preventDefault();
            pilih(d);
        });
    });

    tautanKalender.forEach((a) => {
        a.addEventListener('click', (event) => {
            const d = document.querySelector(`#hari-${a.dataset.tanggal} details.hari`);
            if (!d) {
                return;
            }
            event.preventDefault();
            if (d.open) {
                gulirKe(d.closest('li'));
            } else {
                pilih(d, true);
            }
            d.querySelector('summary').focus({ preventScroll: true });
            history.replaceState(null, '', `#hari-${a.dataset.tanggal}`);
        });
    });

    sinkronKalender();
    tempatkanPenanda(false);
    window.addEventListener('resize', () => tempatkanPenanda(false));
})();
