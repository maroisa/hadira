{{-- Maskot Tunas: kecambah matcha. Bisa dicolek, dielus, kesal, lalu ngumpet (perilaku di public/js/login-tunas.js).
     Tanpa JavaScript, Tunas tetap tampil dan hanya bernapas/berkedip lewat CSS. --}}
<div class="tunas" id="tunas">
  <div class="tunas-isi" id="tunas-isi">
    <div class="tunas-gerak">
      <button type="button" class="badan" id="badan-tunas" aria-label="Colek Tunas">
        <svg width="200" height="200" viewBox="0 0 160 160" aria-hidden="true">
          <defs>
            <radialGradient id="g-tubuh" cx=".36" cy=".3" r=".85">
              <stop offset="0" stop-color="#D6EEA4"/>
              <stop offset=".45" stop-color="#A9D064"/>
              <stop offset="1" stop-color="#76A537"/>
            </radialGradient>
            <linearGradient id="g-daun" x1="0" y1="0" x2="1" y2="1">
              <stop offset="0" stop-color="#C2E486"/>
              <stop offset="1" stop-color="#6E9F34"/>
            </linearGradient>
            <linearGradient id="g-marah" x1="0" y1="0" x2="0" y2="1">
              <stop offset="0" stop-color="#F0553A" stop-opacity=".95"/>
              <stop offset=".55" stop-color="#F0553A" stop-opacity=".35"/>
              <stop offset="1" stop-color="#F0553A" stop-opacity="0"/>
            </linearGradient>
            <radialGradient id="g-pipi">
              <stop offset="0" stop-color="#F7927A" stop-opacity=".9"/>
              <stop offset="1" stop-color="#F7927A" stop-opacity="0"/>
            </radialGradient>
          </defs>
          <ellipse cx="80" cy="151" rx="38" ry="5" fill="#173A2E" opacity=".12"/>
          <g class="tubuh-semua">
            <!-- Kecambah di kepala -->
            <g class="kecambah">
              <path d="M80 58 C79 48 81 40 80 31" stroke="#5E8E2C" stroke-width="4.5" stroke-linecap="round" fill="none"/>
              <path d="M79 33 C70 17 52 15 42 24 C50 36 68 40 79 33Z" fill="url(#g-daun)" stroke="#4F7A2A" stroke-width="2" stroke-linejoin="round"/>
              <path d="M78 32 C68 26 57 24 48 25" stroke="#4F7A2A" stroke-width="1.3" fill="none" stroke-linecap="round" opacity=".5"/>
              <path d="M81 31 C90 11 113 10 121 19 C112 33 92 38 81 31Z" fill="url(#g-daun)" stroke="#4F7A2A" stroke-width="2" stroke-linejoin="round"/>
              <path d="M82 30 C92 22 104 18 115 19" stroke="#4F7A2A" stroke-width="1.3" fill="none" stroke-linecap="round" opacity=".5"/>
              <path d="M54 22 C58 20 63 20 66 22" stroke="#fff" stroke-width="2" fill="none" stroke-linecap="round" opacity=".55"/>
              <path d="M98 15 C103 13 108 13 112 15" stroke="#fff" stroke-width="2" fill="none" stroke-linecap="round" opacity=".55"/>
            </g>
            <!-- Uap saat marah -->
            <g class="uap">
              <circle cx="44" cy="62" r="5" fill="#fff" stroke="#D9D6C8" stroke-width="1.2"/>
              <circle cx="116" cy="60" r="6" fill="#fff" stroke="#D9D6C8" stroke-width="1.2"/>
              <circle cx="122" cy="72" r="4" fill="#fff" stroke="#D9D6C8" stroke-width="1.2"/>
            </g>
            <!-- Badan -->
            <path d="M80 54 C113 54 136 79 136 107 C136 134 112 148 80 148 C48 148 24 134 24 107 C24 79 47 54 80 54Z" fill="url(#g-tubuh)" stroke="#4F7A2A" stroke-width="3"/>
            <path class="rona rona-marah" d="M80 54 C113 54 136 79 136 107 C136 134 112 148 80 148 C48 148 24 134 24 107 C24 79 47 54 80 54Z" fill="url(#g-marah)"/>
            <path class="rona rona-layu" d="M80 54 C113 54 136 79 136 107 C136 134 112 148 80 148 C48 148 24 134 24 107 C24 79 47 54 80 54Z" fill="#A9A88E"/>
            <ellipse cx="57" cy="72" rx="13" ry="7" transform="rotate(-32 57 72)" fill="#fff" opacity=".45"/>
            <circle cx="73" cy="63" r="2.6" fill="#fff" opacity=".55"/>
            <!-- Pipi -->
            <!-- Urat kesal di dahi -->
            <g class="urat" stroke="#D93A2B" stroke-width="3" stroke-linecap="round" fill="none">
              <path d="M103 66 Q106 70 103 73"/><path d="M111 66 Q108 70 111 73"/>
              <path d="M101 75 Q105 72 108 75"/><path d="M113 75 Q109 78 106 75" opacity="0"/>
            </g>
            <ellipse class="pipi" cx="49" cy="109" rx="10" ry="6" fill="url(#g-pipi)"/>
            <ellipse class="pipi" cx="111" cy="109" rx="10" ry="6" fill="url(#g-pipi)"/>
            <!-- Mata -->
            <g class="mata">
              <g class="pupil">
                <ellipse cx="63" cy="95" rx="6.5" ry="8" fill="#1E2B22"/>
                <ellipse cx="97" cy="95" rx="6.5" ry="8" fill="#1E2B22"/>
                <circle cx="65.5" cy="91.5" r="2.4" fill="#fff"/>
                <circle cx="99.5" cy="91.5" r="2.4" fill="#fff"/>
                <circle cx="61.3" cy="98.6" r="1.1" fill="#fff"/>
                <circle cx="95.3" cy="98.6" r="1.1" fill="#fff"/>
              </g>
            </g>
            <g class="mata-ria">
              <path d="M56 97 Q63 88 70 97" stroke="#1E2B22" stroke-width="3.2" fill="none" stroke-linecap="round"/>
              <path d="M90 97 Q97 88 104 97" stroke="#1E2B22" stroke-width="3.2" fill="none" stroke-linecap="round"/>
            </g>
            <g class="alis">
              <path d="M53 80 L71 86" stroke="#1E2B22" stroke-width="3.4" stroke-linecap="round"/>
              <path d="M107 80 L89 86" stroke="#1E2B22" stroke-width="3.4" stroke-linecap="round"/>
            </g>
            <!-- Mulut -->
            <path class="mulut mulut-biasa" d="M74 110 Q80 115.5 86 110" stroke="#1E2B22" stroke-width="2.6" fill="none" stroke-linecap="round"/>
            <g class="mulut mulut-senang">
              <path d="M72 108 Q80 123 88 108Z" fill="#3A2420" stroke="#3A2420" stroke-width="1.5" stroke-linejoin="round"/>
              <path d="M75.5 115 Q80 120 84.5 115 Q80 112.5 75.5 115Z" fill="#F08A7A"/>
            </g>
            <path class="mulut mulut-sedih" d="M74 114 Q80 108 86 114" stroke="#1E2B22" stroke-width="2.6" fill="none" stroke-linecap="round"/>
            <path class="mulut mulut-datar" d="M75 112 H85" stroke="#1E2B22" stroke-width="2.6" stroke-linecap="round"/>
            <path class="mulut mulut-teriak" d="M72 117 Q80 104 88 117Z" fill="#3A2420" stroke="#3A2420" stroke-width="1.5" stroke-linejoin="round"/>
            <ellipse class="mulut mulut-o" cx="80" cy="112" rx="3.4" ry="4.2" fill="#3A2420"/>
            <!-- Tangan daun: digambar di titik 0,0 lalu dipindah lewat CSS -->
            <g class="tangan kiri"><path d="M0 0 C-6 -14 -2 -26 8 -30 C14 -20 12 -8 0 0Z" fill="url(#g-daun)" stroke="#4F7A2A" stroke-width="1.6" stroke-linejoin="round"/><path d="M1 -2 C3 -10 5 -18 7 -26" stroke="#4F7A2A" stroke-width="1.1" fill="none" opacity=".55"/></g>
            <g class="tangan kanan"><path d="M0 0 C-6 -14 -2 -26 8 -30 C14 -20 12 -8 0 0Z" fill="url(#g-daun)" stroke="#4F7A2A" stroke-width="1.6" stroke-linejoin="round"/><path d="M1 -2 C3 -10 5 -18 7 -26" stroke="#4F7A2A" stroke-width="1.1" fill="none" opacity=".55"/></g>
          </g>
        </svg>
      </button>
    </div>
  </div>
</div>
