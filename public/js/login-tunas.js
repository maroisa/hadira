/**
 * Halaman masuk Hadira: latar mengikuti jam dan perilaku maskot Tunas.
 * Semua di sini hiasan; form masuk tetap bekerja tanpa JavaScript.
 */
(() => {
  const halaman = document.getElementById('halaman-masuk');
  const panggung = document.getElementById('panggung');
  const tunas = document.getElementById('tunas');
  const isi = document.getElementById('tunas-isi');
  const badan = document.getElementById('badan-tunas');
  const gelembung = document.getElementById('gelembung');
  const kartu = document.getElementById('form-masuk');
  const email = document.getElementById('email');
  const sandi = document.getElementById('password');
  const lihat = document.getElementById('lihat-sandi');
  const tunggu = (ms) => new Promise((r) => setTimeout(r, ms));
  const acak = (daftar) => daftar[Math.floor(Math.random() * daftar.length)];

  // Sapaan mengikuti jam
  // Jam bisa dipaksa lewat ?jam=7 untuk mencoba tiap fase (pagi/siang/sore/malam)
  const paramJam = new URLSearchParams(location.search).get('jam');
  const sekarang = new Date();
  const jam = paramJam !== null ? Number(paramJam) : sekarang.getHours();
  const jamDesimal = paramJam !== null ? Number(paramJam) : jam + sekarang.getMinutes() / 60;

  // ===== Latar mengikuti jam =====
  const fase = jam >= 5 && jam < 10 ? 'pagi' : jam >= 10 && jam < 15 ? 'siang' : jam >= 15 && jam < 18 ? 'sore' : 'malam';
  halaman.classList.add(fase);
  // Matahari 06–18, bulan 18–06: naik dari kiri, puncak di tengah, turun ke kanan
  const surya = document.getElementById('surya');
  const kemajuan = fase === 'malam' ? (((jamDesimal - 18) + 24) % 24) / 12 : (jamDesimal - 6) / 12;
  const k = Math.min(Math.max(kemajuan, 0.04), 0.96);
  surya.style.setProperty('--sx', (8 + k * 84).toFixed(1) + '%');
  surya.style.setProperty('--sy', (34 - Math.sin(Math.PI * k) * 24).toFixed(1) + '%');

  // Parallax halus: bukit bergeser sedikit mengikuti kursor (hanya mouse, dan tidak saat "kurangi gerak")
  const latar = document.getElementById('latar-masuk');
  if (matchMedia('(pointer: fine)').matches && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
    addEventListener('pointermove', (e) => {
      latar.style.setProperty('--px', ((e.clientX / innerWidth) * 2 - 1).toFixed(3));
      latar.style.setProperty('--py', ((e.clientY / innerHeight) * 2 - 1).toFixed(3));
    });
  }
  document.getElementById('sapaan').textContent =
    jam < 11 ? 'Selamat pagi' : jam < 15 ? 'Selamat siang' : jam < 18 ? 'Selamat sore' : 'Selamat malam';

  // ===== Gelembung omongan: selalu menempel di samping Tunas, di mana pun dia berada =====
  let timerGelembung;
  const letakkanGelembung = () => {
    const r = badan.getBoundingClientRect();
    const k = kartu.getBoundingClientRect();
    const p = panggung.getBoundingClientRect();
    const lebar = gelembung.offsetWidth, tinggi = gelembung.offsetHeight;
    const tengahX = r.left + r.width / 2, tengahY = r.top + r.height / 2;
    // Gelembung selalu di sisi yang menjauhi kartu, supaya tidak menutupi form
    let keKiri = tengahX < k.left || (tengahX <= k.right && r.right + lebar > innerWidth - 8);
    let kiri = keKiri ? r.left + r.width * 0.14 - lebar : r.right - r.width * 0.14;
    let atas = r.top + r.height * 0.12 - tinggi / 2;
    if (tengahY > k.bottom) { atas = r.bottom - tinggi * 0.6; }
    if (!keKiri && kiri + lebar > innerWidth - 8) { keKiri = true; kiri = r.left + r.width * 0.14 - lebar; }
    gelembung.classList.toggle('ke-kiri', keKiri);
    kiri = Math.max(8, Math.min(kiri, innerWidth - lebar - 8));
    atas = Math.max(8, Math.min(atas, innerHeight - tinggi - 8));
    gelembung.style.left = (kiri - p.left) + 'px';
    gelembung.style.top = (atas - p.top) + 'px';
  };
  const bicara = (teks, lama = 1800, marah = false) => {
    clearTimeout(timerGelembung);
    gelembung.textContent = teks;
    gelembung.classList.toggle('marah', marah);
    letakkanGelembung();
    gelembung.classList.add('tampil');
    timerGelembung = setTimeout(() => gelembung.classList.remove('tampil'), lama);
  };
  addEventListener('resize', () => { if (gelembung.classList.contains('tampil')) { letakkanGelembung(); } });

  // ===== Tempat Tunas: rumah (atas kartu) atau tempat ngumpet di sekitar kartu =====
  let tempat = 'rumah', rotasi = 0, sedangPindah = false, timerPulang;
  const hitungTempat = (nama) => {
    const k = kartu.getBoundingClientRect();
    const slot = tunas.getBoundingClientRect();
    const S = slot.width;
    const tengahSlot = { x: slot.left + S / 2, y: slot.top + S / 2 };
    const acakDi = (a, b) => a + Math.random() * (b - a);
    const titik = {
      // pusat Tunas + rotasi; kaki selalu menghadap ke kartu supaya ngintip dari baliknya
      kiri:       { x: k.left - S * 0.22,  y: k.top + k.height * acakDi(0.3, 0.65), rot: -90 },
      kanan:      { x: k.right + S * 0.22, y: k.top + k.height * acakDi(0.3, 0.65), rot: 90 },
      bawah:      { x: k.left + k.width * acakDi(0.25, 0.75), y: k.bottom + S * 0.22, rot: 180 },
      'atas-kiri':  { x: k.left + S * 0.58,  y: k.top - S * 0.29, rot: -14 },
      'atas-kanan': { x: k.right - S * 0.58, y: k.top - S * 0.29, rot: 14 },
    }[nama];
    if (!titik) { return { tx: 0, ty: 0, rot: 0 }; }
    return { tx: titik.x - tengahSlot.x, ty: titik.y - tengahSlot.y, rot: titik.rot };
  };
  const tempatTersedia = () => {
    const k = kartu.getBoundingClientRect();
    const S = tunas.getBoundingClientRect().width;
    const daftar = ['atas-kiri', 'atas-kanan', 'bawah'];
    // Ngintip dari samping hanya kalau ada ruang di sisi kartu (layar lebar)
    if (k.left > S * 0.5) { daftar.push('kiri', 'kanan', 'kiri', 'kanan'); }
    // Bawah hanya kalau kepala masih kelihatan di atas tepi layar
    if (innerHeight - k.bottom < S * 0.3) { daftar.splice(daftar.indexOf('bawah'), 1); }
    return daftar.filter((t) => t !== tempat);
  };
  const pasang = (nama) => {
    const t = hitungTempat(nama);
    isi.classList.add('tanpa-transisi');
    isi.style.setProperty('--tx', t.tx + 'px');
    isi.style.setProperty('--ty', t.ty + 'px');
    isi.style.setProperty('--rot', t.rot + 'deg');
    void isi.offsetWidth;
    isi.classList.remove('tanpa-transisi');
    tempat = nama; rotasi = t.rot;
  };
  const pindah = async (nama, ucapan) => {
    sedangPindah = true;
    tunas.classList.remove('muncul');
    tunas.classList.add('sembunyi');
    await tunggu(520);
    bersihkanEmosi();
    pasang(nama);
    await tunggu(nama === 'rumah' ? 250 : 500 + Math.random() * 700);
    tunas.classList.add('muncul');
    tunas.classList.remove('sembunyi');
    await tunggu(300);
    sedangPindah = false;
    if (ucapan) { bicara(ucapan, 1800); }
    clearTimeout(timerPulang);
    if (nama !== 'rumah') {
      timerPulang = setTimeout(() => pindah('rumah', 'Udah ah, balik'), 9000);
    }
  };
  addEventListener('resize', () => { if (!sedangPindah) { pasang(tempat); } });

  // ===== Emosi =====
  const emosi = ['geli', 'putar', 'senang', 'kesal', 'marah', 'colek', 'elus', 'ditekan'];
  const bersihkanEmosi = () => tunas.classList.remove(...emosi);
  let timerEmosi;
  const tampilkan = (kelas, lama) => {
    tunas.classList.remove(...emosi.filter((e) => e !== 'colek')); void tunas.offsetWidth; tunas.classList.add(kelas);
    clearTimeout(timerEmosi);
    timerEmosi = setTimeout(() => tunas.classList.remove(kelas, 'colek'), lama);
  };

  // Tingkat kekesalan naik tiap dicolek / ditahan, turun pelan kalau dibiarkan
  let kesalnya = 0;
  setInterval(() => { if (kesalnya > 0) { kesalnya -= 1; } }, 1500);

  const ucapanGeli = ['Hihi, geli!', 'Eh, halo!', 'Semangat kerja!', 'Udah absen belum?', 'Jangan lupa minum ya'];
  const reaksiColek = () => {
    if (sedangPindah) { return; }
    clearTimeout(timerAjak);

    // Ketemu di tempat ngumpet: senang, lalu pulang
    if (tempat !== 'rumah') {
      kesalnya = 0;
      bersihkanEmosi();
      tampilkan('senang', 900);
      bicara(acak(['Yah, ketahuan!', 'Ketemu deh', 'Cilukba!']), 1100);
      clearTimeout(timerPulang);
      setTimeout(() => pindah('rumah'), 1000);
      return;
    }

    kesalnya += 1;
    tunas.classList.remove('colek'); void tunas.offsetWidth; tunas.classList.add('colek');

    if (kesalnya >= 10) {
      kesalnya = 0;
      bersihkanEmosi();
      tunas.classList.add('marah');
      bicara(acak(['Bodo! Aku ngumpet!', 'Weee, cari aku!', 'Hmph! Dadah!']), 1000, true);
      setTimeout(() => pindah(acak(tempatTersedia()), acak(['Di sini~', 'Hayo cari…', 'Psst!'])), 650);
      return;
    }
    if (kesalnya >= 7) {
      tunas.classList.remove('kesal');
      tampilkan('marah', 1600);
      bicara(acak(['UDAH DONG!', 'IH, NYEBELIN!', 'STOP!!']), 1400, true);
      return;
    }
    if (kesalnya >= 4) {
      tampilkan('kesal', 1400);
      bicara(acak(['Ih, apaan sih', 'Hmm…', 'Jangan colek terus']), 1400);
      return;
    }
    const pilihan = acak(['geli', 'putar', 'senang']);
    tampilkan(pilihan, pilihan === 'senang' ? 1400 : 900);
    bicara(pilihan === 'putar' ? 'Wiii~' : pilihan === 'senang' ? 'Yeay!' : acak(ucapanGeli));
  };
  badan.addEventListener('click', reaksiColek);

  // Ditekan lama: makin lama makin kesal
  let timerTahan, sempatDitahan = false;
  badan.addEventListener('pointerdown', () => {
    if (sedangPindah || tempat !== 'rumah') { return; }
    sempatDitahan = false;
    clearInterval(timerTahan);
    timerTahan = setInterval(() => {
      sempatDitahan = true;
      tunas.classList.add('ditekan');
      kesalnya += 1;
      if (kesalnya >= 7) { tunas.classList.remove('kesal'); tunas.classList.add('marah'); bicara('LEPASIN!!', 900, true); }
      else if (kesalnya >= 4) { tunas.classList.add('kesal'); bicara('Aduh, sesak…', 900); }
      if (kesalnya >= 10) {
        clearInterval(timerTahan);
        tunas.classList.remove('ditekan');
        kesalnya = 9; // colek berikutnya / lepas langsung bikin ngumpet
        reaksiColek();
      }
    }, 300);
  });
  const lepas = () => {
    clearInterval(timerTahan);
    if (!tunas.classList.contains('ditekan')) { return; }
    tunas.classList.remove('ditekan');
    setTimeout(() => tunas.classList.remove('kesal', 'marah'), 900);
  };
  badan.addEventListener('pointerup', lepas);
  badan.addEventListener('pointerleave', lepas);
  badan.addEventListener('pointercancel', lepas);
  // Setelah ditahan, klik saat dilepas tidak dihitung sebagai colek tambahan
  badan.addEventListener('click', (e) => { if (sempatDitahan) { e.stopImmediatePropagation(); sempatDitahan = false; } }, true);

  // Elus: gerakkan kursor/jari bolak-balik di atas Tunas (tanpa menekan)
  let jarakElus = 0, timerElus;
  badan.addEventListener('pointermove', (e) => {
    if (e.buttons || sedangPindah || kesalnya >= 4) { return; }
    jarakElus += Math.abs(e.movementX || 0) + Math.abs(e.movementY || 0);
    if (jarakElus > 380 && !tunas.classList.contains('elus')) {
      clearTimeout(timerAjak);
      kesalnya = 0;
      tunas.classList.add('elus');
      bicara('Hehe, nyaman…', 1600);
    }
    clearTimeout(timerElus);
    timerElus = setTimeout(() => { jarakElus = 0; tunas.classList.remove('elus'); }, 450);
  });

  let timerAjak; // tidak ada ajakan di awal; Tunas diam saja sampai disapa

  // ===== Mata =====
  // Mengikuti kursor di mana pun (arah disesuaikan dengan rotasi Tunas saat ngumpet)
  document.addEventListener('pointermove', (e) => {
    if (document.activeElement === email || tunas.classList.contains('tutup')) { return; }
    const r = badan.getBoundingClientRect();
    let dx = e.clientX - (r.left + r.width / 2);
    let dy = e.clientY - (r.top + r.height / 2);
    const sudut = -rotasi * Math.PI / 180;
    [dx, dy] = [dx * Math.cos(sudut) - dy * Math.sin(sudut), dx * Math.sin(sudut) + dy * Math.cos(sudut)];
    const jarak = Math.hypot(dx, dy) || 1;
    const kuat = Math.min(jarak / 160, 1) * 3.5;
    tunas.style.setProperty('--lx', (dx / jarak * kuat).toFixed(2) + 'px');
    tunas.style.setProperty('--ly', (dy / jarak * kuat).toFixed(2) + 'px');
  });
  // Mengikuti ketikan email
  const lirik = () => {
    const rasio = Math.min(email.value.length / 28, 1);
    tunas.style.setProperty('--lx', (-3.5 + rasio * 7).toFixed(1) + 'px');
    tunas.style.setProperty('--ly', '3px');
  };
  email.addEventListener('focus', lirik);
  email.addEventListener('input', lirik);
  email.addEventListener('blur', () => { tunas.style.setProperty('--lx', '0px'); tunas.style.setProperty('--ly', '0px'); });

  // Sandi: tutup mata. Lihat sandi: mengintip.
  sandi.addEventListener('focus', () => tunas.classList.add('tutup'));
  sandi.addEventListener('blur', (e) => { if (e.relatedTarget !== lihat) { tunas.classList.remove('tutup'); } });
  lihat.addEventListener('click', () => {
    const terlihat = lihat.getAttribute('aria-pressed') !== 'true';
    lihat.setAttribute('aria-pressed', String(terlihat));
    lihat.setAttribute('aria-label', terlihat ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
    sandi.type = terlihat ? 'text' : 'password';
    tunas.classList.toggle('intip', terlihat);
    sandi.focus();
  });

  // Tombol lihat sandi hanya berguna dengan JavaScript, jadi baru ditampilkan di sini
  lihat.hidden = false;

  // Gagal masuk (galat dari server): Tunas layu sebentar
  if (panggung.dataset.galat === '1') {
    tunas.classList.add('layu');
    setTimeout(() => tunas.classList.remove('layu'), 2200);
  }

  // Saat form dikirim: Tunas melompat senang, form tetap terkirim seperti biasa
  kartu.addEventListener('submit', () => {
    tunas.classList.remove('tutup', 'layu');
    tunas.classList.add('senang');
  });
})();
