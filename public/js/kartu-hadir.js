// Kartu hadir di beranda karyawan.
// 1. Geser untuk absen: knob harus ditarik sampai ujung supaya absen tidak tercatat karena salah sentuh.
//    Tanpa JavaScript (atau lewat keyboard) knob tetap bisa diklik seperti tombol biasa.
// 2. Putar kartu: tarik pegangan ke atas/bawah untuk membalik kartu ke sisi "Ajukan izin" dan kembali.
//    Kartu berputar terus searah tarikan (rotateX), seperti putaran panggangan.

document.querySelectorAll('[data-geser]').forEach((geser) => {
    const knob = geser.querySelector('.geser-knob');
    const isi = geser.querySelector('.geser-isi');
    const details = geser.tagName === 'SUMMARY' ? geser.closest('details') : null;
    // Tombol geser bisa berupa form itu sendiri (absen) atau berada di dalam form (tiket izin)
    const form = details ? null : geser.closest('form');
    let mulaiX = 0;
    let jarak = 0;
    let diseret = false;
    let pernahDigeser = false;
    let abaikanKlik = false;

    const batas = () => geser.clientWidth - knob.offsetWidth - 12;
    const atur = (x) => {
        knob.style.transform = `translateX(${x}px)`;
        isi.style.width = `${x + knob.offsetWidth + 12}px`;
        geser.style.setProperty('--maju', (x / batas()).toFixed(2));
    };
    const ajakGeser = () => {
        geser.classList.remove('ajak');
        void geser.offsetWidth;
        geser.classList.add('ajak');
    };

    knob.addEventListener('pointerdown', (event) => {
        if (geser.classList.contains('memuat') || (details && details.open)) {
            return;
        }
        diseret = true;
        pernahDigeser = false;
        mulaiX = event.clientX;
        jarak = 0;
        geser.classList.add('diseret');
        knob.setPointerCapture(event.pointerId);
        event.preventDefault();
    });

    knob.addEventListener('pointermove', (event) => {
        if (!diseret) {
            return;
        }
        jarak = Math.max(0, Math.min(batas(), event.clientX - mulaiX));
        if (jarak > 4) {
            pernahDigeser = true;
        }
        atur(jarak);
    });

    const lepas = () => {
        if (!diseret) {
            return;
        }
        diseret = false;
        geser.classList.remove('diseret');
        // Setelah diseret, browser tetap mengirim klik; klik itu diabaikan supaya tidak absen dua kali
        abaikanKlik = pernahDigeser;

        if (jarak < batas() * 0.85) {
            atur(0);
            return;
        }

        if (form && !form.checkValidity()) {
            atur(0);
            form.reportValidity();
            return;
        }

        atur(batas());
        if (form) {
            geser.classList.add('memuat');
            form.requestSubmit(knob);
        } else if (details) {
            details.open = true;
            setTimeout(() => atur(0), 400);
        }
    };
    knob.addEventListener('pointerup', lepas);
    knob.addEventListener('pointercancel', lepas);
    knob.addEventListener('lostpointercapture', lepas);

    // Klik pointer tanpa menggeser tidak langsung absen; knob bergoyang sebagai petunjuk.
    // Klik dari keyboard (Enter/Spasi, event.detail === 0) tetap diteruskan.
    geser.addEventListener('click', (event) => {
        if (abaikanKlik) {
            event.preventDefault();
            abaikanKlik = false;
            return;
        }
        if (event.detail === 0 || (details && details.open)) {
            return;
        }
        event.preventDefault();
        ajakGeser();
    });
});

(() => {
    const area = document.querySelector('[data-tiket]');
    if (!area) {
        return;
    }

    const tiket = area.querySelector('.tiket');
    const toggle = area.querySelector('.tiket-toggle');
    const pegangan = area.querySelector('[data-pegangan]');
    const depan = area.querySelector('.tiket-depan');
    const belakang = area.querySelector('.tiket-belakang');
    let sudut = toggle.checked ? -180 : 0;
    let mulaiY = null;
    let tarikan = 0;

    const terapkan = () => {
        const sisiIzin = Math.abs(sudut / 180) % 2 === 1;
        tiket.style.setProperty('--putar', `${sudut}deg`);
        toggle.checked = sisiIzin;
        depan.inert = sisiIzin;
        belakang.inert = !sisiIzin;
        area.classList.toggle('sisi-izin', sisiIzin);
    };
    const putar = (arah) => {
        sudut += arah * 180;
        terapkan();
    };
    terapkan();
    area.classList.add('siap');

    // Tandai selama kartu berputar, supaya bayangan (filter) dimatikan dan putaran tetap mulus
    tiket.addEventListener('transitionrun', (event) => {
        if (event.target === tiket && event.propertyName === 'transform' && ! tiket.classList.contains('ditarik')) {
            area.classList.add('berputar');
        }
    });
    ['transitionend', 'transitioncancel'].forEach((nama) => tiket.addEventListener(nama, (event) => {
        if (event.target === tiket && event.propertyName === 'transform') {
            area.classList.remove('berputar');
        }
    }));

    // Spasi pada checkbox (keyboard) juga memutar kartu ke arah yang sama
    toggle.addEventListener('change', () => putar(-1));

    pegangan.addEventListener('pointerdown', (event) => {
        mulaiY = event.clientY;
        tarikan = 0;
        tiket.classList.add('ditarik');
        pegangan.setPointerCapture(event.pointerId);
    });
    pegangan.addEventListener('pointermove', (event) => {
        if (mulaiY === null) {
            return;
        }
        tarikan = event.clientY - mulaiY;
        // Kartu ikut condong mengikuti jari, paling jauh 50 derajat
        const condong = Math.max(-50, Math.min(50, -tarikan * 0.5));
        tiket.style.setProperty('--putar', `${sudut + condong}deg`);
    });
    const lepas = () => {
        if (mulaiY === null) {
            return;
        }
        mulaiY = null;
        tiket.classList.remove('ditarik');
        if (tarikan < -30) {
            putar(-1);
        } else if (tarikan > 30) {
            putar(1);
        } else {
            terapkan();
        }
    };
    pegangan.addEventListener('pointerup', lepas);
    pegangan.addEventListener('pointercancel', lepas);

    // Klik biasa pada pegangan: putar ke arah atas. Setelah tarikan, klik bawaan label diabaikan.
    pegangan.addEventListener('click', (event) => {
        event.preventDefault();
        if (Math.abs(tarikan) <= 30) {
            putar(-1);
        }
        tarikan = 0;
    });
})();
