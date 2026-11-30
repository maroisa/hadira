{{-- Bentuk tombol absen: warna penuh yang datar.
     Bentuknya berubah lewat properti CSS `d` (lihat .blob-bentuk di public/css/pages.css). --}}
<svg class="blob-svg" viewBox="0 0 200 200" aria-hidden="true" focusable="false">
    <path class="blob-bentuk"
        d="M100.0,18.0 C121.8,18.0 142.6,26.6 158.0,42.0 C173.4,57.4 182.0,78.2 182.0,100.0 C182.0,121.8 173.4,142.6 158.0,158.0 C142.6,173.4 121.8,182.0 100.0,182.0 C78.2,182.0 57.4,173.4 42.0,158.0 C26.6,142.6 18.0,121.8 18.0,100.0 C18.0,78.2 26.6,57.4 42.0,42.0 C57.4,26.6 78.2,18.0 100.0,18.0 Z" />
</svg>
<span class="blob-isi">{{ $slot }}</span>
