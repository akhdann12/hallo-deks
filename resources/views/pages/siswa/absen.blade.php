@extends('layouts.siswa')

@section('title', 'Absensi - SMK Kosgoro')

@php
  $sudahMasuk = $absenHariIni && $absenHariIni->jam_masuk;
  $sudahPulang = $absenHariIni && $absenHariIni->jam_pulang;
  $badgeAbsen = $sudahPulang ? 'Sudah Pulang' : ($sudahMasuk ? 'Sudah Masuk' : 'Belum Absen');
@endphp

@push('scripts')
<script>
  // Lib deteksi & pencocokan wajah (jalan di browser, model di-load dari CDN pas dibutuhin,
  // ga perlu server tambahan). Dipakai buat mastiin muka yang absen = muka di foto profil.
  const FACE_API_SRC = 'https://cdn.jsdelivr.net/npm/face-api.js@0.22.2/dist/face-api.min.js';
  const FACE_API_MODEL_URL = 'https://cdn.jsdelivr.net/gh/justadudewhohacks/face-api.js@master/weights';

  let faceApiScriptPromise = null;
  function loadFaceApiScript() {
    if (faceApiScriptPromise) return faceApiScriptPromise;
    faceApiScriptPromise = new Promise((resolve, reject) => {
      if (window.faceapi) return resolve();
      const s = document.createElement('script');
      s.src = FACE_API_SRC;
      s.onload = resolve;
      s.onerror = () => reject(new Error('gagal load face-api.js'));
      document.head.appendChild(s);
    });
    return faceApiScriptPromise;
  }

  let faceApiModelsPromise = null;
  function loadFaceApiModels() {
    if (faceApiModelsPromise) return faceApiModelsPromise;
    faceApiModelsPromise = loadFaceApiScript().then(() => Promise.all([
      faceapi.nets.tinyFaceDetector.loadFromUri(FACE_API_MODEL_URL),
      faceapi.nets.faceLandmark68Net.loadFromUri(FACE_API_MODEL_URL),
      faceapi.nets.faceRecognitionNet.loadFromUri(FACE_API_MODEL_URL),
    ]));
    return faceApiModelsPromise;
  }

  // inputSize dinaikin (default 416 -> 608) biar deteksi & descriptor-nya lebih presisi,
  // biar ga gampang nganggep muka yang beda sebagai mirip.
  async function deteksiWajah(input) {
    return faceapi
      .detectSingleFace(input, new faceapi.TinyFaceDetectorOptions({ inputSize: 608, scoreThreshold: 0.5 }))
      .withFaceLandmarks()
      .withFaceDescriptor();
  }

  function absensiCamera() {
    return {
      open: false,
      mode: null, // 'qr' (scan barcode kantin) | 'selfie' (absen masuk) | 'selfie-pulang' (absen pulang)
      status: '',
      error: '',
      qrResult: null,
      stream: null,
      scanning: false,
      busy: false, // lagi proses verifikasi/kirim absen, tombol dikunci

      profileFotoUrl: {!! Js::from($profileFotoUrl) !!},
      skorAmbangBatas: {{ $skorAmbangBatas }},
      referenceDescriptor: null, // hasil ekstrak wajah dari foto profil, di-cache biar ga diulang tiap buka kamera

      isMobile() {
        return /Android|iPhone|iPad|iPod/i.test(navigator.userAgent);
      },

      // 'selfie' (absen masuk) dan 'selfie-pulang' (absen pulang) sama-sama butuh verifikasi wajah.
      isSelfieMode(mode) {
        return mode === 'selfie' || mode === 'selfie-pulang';
      },

      async openCamera(mode) {
        this.mode = mode;
        this.error = '';
        this.qrResult = null;
        this.busy = false;

        if (this.isSelfieMode(mode) && !this.profileFotoUrl) {
          // Ga ada foto profil = ga ada acuan buat dicocokin, jadi absen wajah ga bisa dibuka.
          this.open = true;
          this.status = '';
          this.error = 'Kamu belum punya foto profil. Upload foto profil dulu di halaman Profil sebelum bisa absen wajah.';
          return;
        }

        this.open = true;
        await this.$nextTick();

        if (this.isSelfieMode(mode)) {
          try {
            this.status = 'Menyiapkan verifikasi wajah...';
            await loadFaceApiModels();

            if (!this.referenceDescriptor) {
              this.status = 'Memproses foto profil...';
              const refImg = await faceapi.fetchImage(this.profileFotoUrl);
              const refDetection = await deteksiWajah(refImg);
              if (!refDetection) {
                this.error = 'Wajah di foto profil tidak terdeteksi. Coba ganti foto profil dengan foto wajah yang lebih jelas.';
                this.status = '';
                return;
              }
              this.referenceDescriptor = refDetection.descriptor;
            }
          } catch (e) {
            this.error = 'Gagal memuat sistem verifikasi wajah. Cek koneksi internet, lalu coba lagi.';
            this.status = '';
            return;
          }

          this.status = mode === 'selfie-pulang' ? 'Posisikan wajah di dalam kamera untuk absen pulang' : 'Posisikan wajah di dalam kamera';
        } else {
          this.status = 'Arahkan barcode kantin ke dalam kotak';
        }

        await this.startStream();
      },

      async startStream() {
        try {
          let constraints;
          if (this.isSelfieMode(this.mode)) {
            // absen wajah selalu pakai kamera depan
            constraints = { video: { facingMode: { ideal: 'user' } }, audio: false };
          } else if (this.isMobile()) {
            // scan barcode kantin di HP pakai kamera belakang
            constraints = { video: { facingMode: { ideal: 'environment' } }, audio: false };
          } else {
            // desktop: pakai kamera apa aja yang ada
            constraints = { video: true, audio: false };
          }

          this.stream = await navigator.mediaDevices.getUserMedia(constraints);
          this.$refs.video.srcObject = this.stream;
          await this.$refs.video.play();

          if (this.mode === 'qr') {
            this.startQrLoop();
          }
        } catch (e) {
          this.error = 'Tidak bisa mengakses kamera. Pastikan izin kamera diaktifkan di browser.';
        }
      },

      startQrLoop() {
        if (!('BarcodeDetector' in window)) {
          this.error = 'Browser ini belum mendukung deteksi barcode otomatis. Coba pakai Chrome/Edge terbaru.';
          return;
        }
        this.scanning = true;
        const detector = new BarcodeDetector({ formats: ['qr_code', 'code_128', 'ean_13'] });

        const loop = async () => {
          if (!this.scanning || !this.open) return;
          try {
            const codes = await detector.detect(this.$refs.video);
            if (codes.length > 0) {
              // Barcode ini buat transaksi kantin (tuker poin), BUKAN buat absen.
              // Belum ada backend kantin, jadi sementara cuma ditampilin kodenya.
              this.scanning = false;
              this.qrResult = codes[0].rawValue;
              this.status = 'Barcode terdeteksi!';
              return;
            }
          } catch (e) { /* frame belum siap, lanjut coba lagi */ }
          requestAnimationFrame(loop);
        };
        requestAnimationFrame(loop);
      },

      /**
       * Ambil frame dari video, cocokkan wajahnya sama foto profil (di browser, pakai
       * face-api.js). Baru kalau cocok, absen dikirim ke server berikut foto & skornya
       * (server ngecek ulang skornya juga, lihat AbsenController::checkIn).
       */
      async ambilDanVerifikasi() {
        if (this.busy) return;
        this.busy = true;
        this.error = '';
        this.status = 'Memverifikasi wajah...';

        try {
          const video = this.$refs.video;
          const canvas = document.createElement('canvas');
          canvas.width = video.videoWidth;
          canvas.height = video.videoHeight;
          canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);

          const detection = await deteksiWajah(canvas);

          if (!detection) {
            this.error = 'Wajah tidak terdeteksi. Pastikan wajah terlihat jelas, pencahayaan cukup, dan coba lagi.';
            this.status = '';
            this.busy = false;
            return;
          }

          const jarak = faceapi.euclideanDistance(detection.descriptor, this.referenceDescriptor);

          // Wajib angka valid & di bawah ambang batas buat dianggap cocok. Kalau jarak-nya
          // NaN/tidak valid (misal descriptor rusak), dulu ini ke-anggap "tidak lolos syarat nolak"
          // dan malah nerusin absen. Sekarang gagal = ditolak (fail closed), bukan diteruskan.
          if (!Number.isFinite(jarak) || jarak > this.skorAmbangBatas) {
            this.error = 'Wajah tidak cocok dengan foto profil. Absen dibatalkan, coba lagi.';
            this.status = '';
            this.busy = false;
            return;
          }

          this.status = 'Wajah cocok! Menyimpan absen...';
          const fotoDataUrl = canvas.toDataURL('image/jpeg', 0.85);
          const tipe = this.mode === 'selfie-pulang' ? 'pulang' : 'masuk';
          await this.submitAbsen(tipe, { foto: fotoDataUrl, skor_kecocokan: jarak });
        } catch (e) {
          this.error = 'Gagal memverifikasi wajah, coba lagi.';
          this.status = '';
          this.busy = false;
        }
      },

      // tipe: 'masuk' -> kirim ke endpoint check-in, 'pulang' -> kirim ke endpoint check-out
      async submitAbsen(tipe, extra = {}) {
        this.status = 'Memproses absensi...';
        const url = tipe === 'pulang'
          ? '{{ route('siswa.absen.checkout') }}'
          : '{{ route('siswa.absen.checkin') }}';
        const body = tipe === 'pulang'
          ? { ...extra }
          : { metode: 'manual', ...extra };

        try {
          const res = await fetch(url, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'X-CSRF-TOKEN': '{{ csrf_token() }}',
              'Accept': 'application/json',
            },
            body: JSON.stringify(body),
          });
          const data = await res.json().catch(() => ({}));

          if (res.ok) {
            this.status = data.message ?? 'Absen berhasil dicatat!';
            setTimeout(() => window.location.reload(), 900);
          } else {
            this.error = data.message ?? 'Absen gagal, coba lagi.';
            this.status = '';
            this.busy = false;
          }
        } catch (e) {
          this.error = 'Gagal terhubung ke server, coba lagi.';
          this.status = '';
          this.busy = false;
        }
      },

      closeCamera() {
        this.scanning = false;
        this.busy = false;
        if (this.stream) {
          this.stream.getTracks().forEach(t => t.stop());
          this.stream = null;
        }
        this.open = false;
      },
    };
  }
</script>
@endpush

{{-- ===================== MOBILE ===================== --}}
@section('mobile-content')
<div x-data="absensiCamera()" x-cloak>

  {{-- modal kamera --}}
  <div x-show="open" x-transition.opacity class="fixed inset-0 z-[999] bg-black flex flex-col items-center justify-center" style="display:none">
    <video x-ref="video" playsinline muted class="absolute inset-0 w-full h-full object-cover"></video>
    <div x-show="mode === 'qr' && !qrResult" class="absolute inset-0 flex items-center justify-center pointer-events-none">
      <div class="w-64 h-64 border-4 border-white/90 rounded-2xl shadow-[0_0_0_9999px_rgba(0,0,0,0.45)]"></div>
    </div>
    <button @click="closeCamera()" class="absolute top-5 right-5 w-10 h-10 bg-white/15 hover:bg-white/25 text-white rounded-full flex items-center justify-center transition cursor-pointer">
      <i class="fa-solid fa-xmark text-lg"></i>
    </button>
    <div class="absolute bottom-10 left-0 right-0 px-6 flex flex-col items-center gap-3">
      <template x-if="mode === 'qr' && qrResult">
        <div class="bg-white rounded-2xl px-5 py-4 text-center max-w-xs shadow-lg">
          <i class="fa-solid fa-circle-check text-green-600 text-2xl mb-2"></i>
          <p class="text-xs font-bold text-gray-800">Barcode terdeteksi</p>
          <p class="text-[11px] text-gray-500 mt-1 break-all" x-text="qrResult"></p>
          <p class="text-[10px] text-gray-400 mt-2">Fitur tukar poin kantin masih dalam pengembangan.</p>
          <button @click="closeCamera()" class="mt-3 bg-blue-600 text-white text-xs font-bold px-5 py-2 rounded-full cursor-pointer">Tutup</button>
        </div>
      </template>
      <template x-if="!(mode === 'qr' && qrResult)">
        <p class="text-white text-xs font-semibold text-center bg-black/40 px-4 py-2 rounded-full" x-text="error || status"></p>
      </template>
      <template x-if="isSelfieMode(mode) && profileFotoUrl">
        <button @click="ambilDanVerifikasi()" :disabled="busy" class="bg-white text-gray-900 font-bold text-sm px-6 py-3 rounded-full shadow-lg flex items-center gap-2 cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed">
          <i class="fa-solid" :class="busy ? 'fa-spinner fa-spin' : 'fa-camera'"></i>
          <span x-text="busy ? 'Memproses...' : (mode === 'selfie-pulang' ? 'Ambil & Absen Pulang' : 'Ambil & Absen')"></span>
        </button>
      </template>
    </div>
  </div>

  <div class="p-5 space-y-6">

    <div>
      <h1 class="text-blue-900 font-black text-2xl tracking-wide uppercase">Absensi</h1>
      <p class="text-gray-500 text-xs font-semibold mt-0.5">Kehadiran Harian</p>
    </div>

    <div class="bg-gradient-to-br from-blue-700 to-blue-500 rounded-3xl p-5 text-white shadow-md relative overflow-hidden">
      <div class="absolute -top-6 -right-6 w-24 h-24 border-4 border-white/15 rounded-full pointer-events-none"></div>
      <div class="absolute -top-2 -right-2 w-20 h-20 border-2 border-white/10 rounded-full pointer-events-none"></div>

      <div class="flex justify-between items-center relative z-10">
        <div class="bg-white/20 backdrop-blur-md px-3 py-1.5 rounded-xl flex items-center gap-1.5 text-[10px] font-bold tracking-wide">
          <i class="fa-regular fa-calendar-days text-xs"></i>
          <span>{{ strtoupper($tanggalHariIni->translatedFormat('l, Y-m-d')) }}</span>
        </div>
        <div class="bg-white text-blue-700 px-3 py-1.5 rounded-full text-[10px] font-black shadow-xs">
          {{ $badgeAbsen }}
        </div>
      </div>

      <h2 class="text-xl font-bold mt-7 relative z-10 tracking-wide">Jadwal belajar Hari Ini</h2>

      <div class="grid grid-cols-3 gap-2.5 mt-5 relative z-10">
        <div class="bg-white/10 backdrop-blur-xs rounded-2xl py-3 px-1 text-center border border-white/10">
          <div class="flex items-center justify-center gap-1 text-[9px] font-bold tracking-wider text-blue-100 uppercase">
            <i class="fa-solid fa-right-to-bracket"></i><span>Masuk</span>
          </div>
          <div class="text-xs font-bold mt-1.5 tracking-wide">{{ $jamMasuk }}</div>
        </div>
        <div class="bg-white/10 backdrop-blur-xs rounded-2xl py-3 px-1 text-center border border-white/10">
          <div class="flex items-center justify-center gap-1 text-[9px] font-bold tracking-wider text-blue-100 uppercase">
            <i class="fa-solid fa-right-from-bracket"></i><span>Pulang</span>
          </div>
          <div class="text-xs font-bold mt-1.5 tracking-wide">{{ $jamPulang }}</div>
        </div>
        <div class="bg-white/10 backdrop-blur-xs rounded-2xl py-3 px-1 text-center border border-white/10">
          <div class="flex items-center justify-center gap-1 text-[9px] font-bold tracking-wider text-blue-100 uppercase">
            <i class="fa-regular fa-clock"></i><span>Toleransi</span>
          </div>
          <div class="text-xs font-bold mt-1.5 tracking-wide">{{ $toleransi }}m</div>
        </div>
      </div>
    </div>

    <div class="space-y-3">
      <div class="flex justify-between items-center">
        <h3 class="text-sm font-bold text-gray-800">Status Kehadiran</h3>
        <button class="text-[11px] font-bold text-blue-600 tracking-wide hover:underline cursor-pointer">Riwayat</button>
      </div>

      @if ($sudahMasuk)
        <div class="border border-gray-200 rounded-3xl p-6 bg-white shadow-xs">
          <div class="flex items-center gap-3">
            <div class="w-12 h-12 rounded-full bg-green-50 text-green-600 flex items-center justify-center shrink-0">
              <i class="fa-solid fa-circle-check text-xl"></i>
            </div>
            <div>
              <div class="text-sm font-bold text-gray-800">Masuk: {{ \Illuminate\Support\Str::of($absenHariIni->jam_masuk)->substr(0,5) }}</div>
              @if ($sudahPulang)
                <div class="text-xs text-gray-500 font-medium mt-0.5">Pulang: {{ \Illuminate\Support\Str::of($absenHariIni->jam_pulang)->substr(0,5) }}</div>
              @else
                <div class="text-xs text-gray-400 font-medium mt-0.5">Belum absen pulang</div>
              @endif
            </div>
          </div>
        </div>
      @else
        <div class="border-2 border-dashed border-gray-300 rounded-3xl p-8 flex flex-col items-center justify-center text-center bg-white/50">
          <div class="w-16 h-16 rounded-full bg-gray-100 flex items-center justify-center text-gray-400 mb-5 shadow-inner">
            <i class="fa-solid fa-fingerprint text-3xl"></i>
          </div>
          <h4 class="text-gray-800 font-bold text-sm tracking-tight">Belum ada absensi hari ini</h4>
          <p class="text-gray-400 text-xs font-medium mt-2 max-w-[270px] leading-relaxed">
            Gunakan tombol di bawah untuk absen masuk sesuai jadwal Anda
          </p>
        </div>
      @endif
    </div>

    @unless ($profileFotoUrl)
      <a href="{{ route('siswa.profile') }}" class="flex items-center gap-3 bg-amber-50 border border-amber-200 rounded-2xl px-4 py-3.5">
        <div class="w-9 h-9 bg-amber-100 text-amber-600 rounded-full flex items-center justify-center shrink-0">
          <i class="fa-solid fa-camera-retro text-sm"></i>
        </div>
        <div class="flex-1">
          <div class="text-xs font-bold text-amber-800">Foto profil belum diatur</div>
          <div class="text-[11px] text-amber-700/80 font-medium mt-0.5">Wajib upload dulu biar absen wajah bisa dipakai</div>
        </div>
        <i class="fa-solid fa-chevron-right text-amber-500 text-xs"></i>
      </a>
    @endunless

    <div class="bg-white border border-gray-200 rounded-3xl overflow-hidden shadow-xs">
      <div class="bg-blue-600 text-white px-4 py-3 flex items-center justify-between gap-3 cursor-pointer hover:bg-blue-700 transition">
        <div class="flex items-center gap-2.5">
          <i class="fa-solid fa-circle-info text-sm shrink-0"></i>
          <span class="text-[11px] font-medium leading-snug">Pilih absen atau scan barcode.</span>
        </div>
        <i class="fa-solid fa-chevron-right text-[10px] opacity-80"></i>
      </div>

      <div class="p-4 grid grid-cols-2 gap-4">
        <button @click="openCamera('selfie')" {{ $sudahMasuk ? 'disabled' : '' }}
          class="border border-gray-200 rounded-2xl p-4 flex flex-col items-center justify-center gap-3.5 bg-white transition group {{ $sudahMasuk ? 'opacity-40 cursor-not-allowed' : 'hover:bg-gray-50 cursor-pointer' }}">
          <div class="w-12 h-12 bg-blue-50 text-blue-600 rounded-full flex items-center justify-center text-lg transition group-hover:scale-105 shadow-xs">
            <i class="fa-solid fa-user-check"></i>
          </div>
          <span class="text-xs font-bold text-gray-700 tracking-wide group-hover:text-blue-600 transition">Absensi</span>
        </button>

        {{-- Scan Barcode BUKAN buat absen, ini buat scan barcode kantin (tuker poin), jadi ga ikut disabled status absen --}}
        <button @click="openCamera('qr')"
          class="border border-gray-200 rounded-2xl p-4 flex flex-col items-center justify-center gap-3.5 bg-white hover:bg-gray-50 transition group cursor-pointer">
          <div class="w-12 h-12 bg-blue-50 text-blue-600 rounded-full flex items-center justify-center text-lg transition group-hover:scale-105 shadow-xs">
            <i class="fa-solid fa-qrcode"></i>
          </div>
          <span class="text-xs font-bold text-gray-700 tracking-wide group-hover:text-blue-600 transition">Scan Barcode</span>
        </button>
      </div>
    </div>

    <div class="space-y-3">
      <h3 class="text-base font-bold text-gray-900 tracking-tight">Aksi Absensi</h3>

      <div class="space-y-3.5">
        <button @click="openCamera('selfie')" {{ $sudahMasuk ? 'disabled' : '' }}
          class="w-full rounded-3xl p-4 flex items-center justify-between shadow-md transition text-left
          {{ $sudahMasuk ? 'bg-gray-50 text-gray-400 border border-gray-100 cursor-not-allowed' : 'bg-blue-600 text-white hover:bg-blue-700 cursor-pointer' }}">
          <div class="flex items-center gap-4">
            <div class="w-12 h-12 {{ $sudahMasuk ? 'bg-gray-100 text-gray-300' : 'bg-white/15 text-white' }} rounded-2xl flex items-center justify-center text-xl">
              <i class="fa-solid fa-right-to-bracket"></i>
            </div>
            <div>
              <div class="text-[10px] uppercase tracking-wider {{ $sudahMasuk ? 'text-gray-400/70' : 'text-blue-200' }} font-bold">Check In</div>
              <div class="text-sm font-bold tracking-wide mt-0.5">{{ $sudahMasuk ? 'Sudah Absen Masuk' : 'Check In Sekarang' }}</div>
              <div class="text-[11px] {{ $sudahMasuk ? 'text-gray-400/60' : 'text-blue-100/80' }} font-medium mt-0.5">
                {{ $sudahMasuk ? 'Absen masuk sudah tercatat' : 'Tap untuk buka kamera absen' }}
              </div>
            </div>
          </div>
          <i class="fa-solid {{ $sudahMasuk ? 'fa-lock' : 'fa-chevron-right' }} text-xs {{ $sudahMasuk ? 'text-gray-300' : 'text-blue-200/80' }} mr-1"></i>
        </button>

        <button @click="openCamera('selfie-pulang')" {{ (!$sudahMasuk || $sudahPulang) ? 'disabled' : '' }}
          class="w-full rounded-3xl p-4 flex items-center justify-between border transition text-left
          {{ (!$sudahMasuk || $sudahPulang) ? 'bg-gray-50 text-gray-400 border-gray-100 cursor-not-allowed' : 'bg-white text-gray-800 border-gray-200 hover:bg-gray-50 cursor-pointer' }}">
          <div class="flex items-center gap-4">
            <div class="w-12 h-12 {{ (!$sudahMasuk || $sudahPulang) ? 'bg-gray-100 text-gray-300' : 'bg-blue-50 text-blue-600' }} rounded-2xl flex items-center justify-center text-xl">
              <i class="fa-solid fa-right-from-bracket"></i>
            </div>
            <div>
              <div class="text-[10px] uppercase tracking-wider {{ (!$sudahMasuk || $sudahPulang) ? 'text-gray-400/70' : 'text-blue-500' }} font-bold">Check Out</div>
              <div class="text-sm font-bold tracking-wide mt-0.5">
                {{ $sudahPulang ? 'Sudah Absen Pulang' : ($sudahMasuk ? 'Check Out Sekarang' : 'Check Out') }}
              </div>
              <div class="text-[11px] font-medium mt-0.5 {{ (!$sudahMasuk || $sudahPulang) ? 'text-gray-400/60' : 'text-gray-400' }}">
                {{ $sudahPulang ? 'Absen pulang sudah tercatat' : ($sudahMasuk ? 'Tap untuk buka kamera absen pulang' : 'Belum tersedia, absen masuk dulu') }}
              </div>
            </div>
          </div>
          <i class="fa-solid {{ (!$sudahMasuk || $sudahPulang) ? 'fa-lock' : 'fa-chevron-right' }} text-sm text-gray-300 mr-1"></i>
        </button>
      </div>
    </div>

  </div>
</div>
@endsection

{{-- ===================== DESKTOP ===================== --}}
@section('desktop-content')
<div x-data="absensiCamera()" x-cloak>

  {{-- modal kamera --}}
  <div x-show="open" x-transition.opacity class="fixed inset-0 z-[999] bg-black flex flex-col items-center justify-center" style="display:none">
    <video x-ref="video" playsinline muted class="absolute inset-0 w-full h-full object-cover"></video>
    <div x-show="mode === 'qr' && !qrResult" class="absolute inset-0 flex items-center justify-center pointer-events-none">
      <div class="w-64 h-64 border-4 border-white/90 rounded-2xl shadow-[0_0_0_9999px_rgba(0,0,0,0.45)]"></div>
    </div>
    <button @click="closeCamera()" class="absolute top-5 right-5 w-10 h-10 bg-white/15 hover:bg-white/25 text-white rounded-full flex items-center justify-center transition cursor-pointer">
      <i class="fa-solid fa-xmark text-lg"></i>
    </button>
    <div class="absolute bottom-10 left-0 right-0 px-6 flex flex-col items-center gap-3">
      <template x-if="mode === 'qr' && qrResult">
        <div class="bg-white rounded-2xl px-5 py-4 text-center max-w-xs shadow-lg">
          <i class="fa-solid fa-circle-check text-green-600 text-2xl mb-2"></i>
          <p class="text-xs font-bold text-gray-800">Barcode terdeteksi</p>
          <p class="text-[11px] text-gray-500 mt-1 break-all" x-text="qrResult"></p>
          <p class="text-[10px] text-gray-400 mt-2">Fitur tukar poin kantin masih dalam pengembangan.</p>
          <button @click="closeCamera()" class="mt-3 bg-blue-600 text-white text-xs font-bold px-5 py-2 rounded-full cursor-pointer">Tutup</button>
        </div>
      </template>
      <template x-if="!(mode === 'qr' && qrResult)">
        <p class="text-white text-xs font-semibold text-center bg-black/40 px-4 py-2 rounded-full" x-text="error || status"></p>
      </template>
      <template x-if="isSelfieMode(mode) && profileFotoUrl">
        <button @click="ambilDanVerifikasi()" :disabled="busy" class="bg-white text-gray-900 font-bold text-sm px-6 py-3 rounded-full shadow-lg flex items-center gap-2 cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed">
          <i class="fa-solid" :class="busy ? 'fa-spinner fa-spin' : 'fa-camera'"></i>
          <span x-text="busy ? 'Memproses...' : (mode === 'selfie-pulang' ? 'Ambil & Absen Pulang' : 'Ambil & Absen')"></span>
        </button>
      </template>
    </div>
  </div>

  <div class="mb-2">
    <h1 class="text-blue-900 font-black text-2xl tracking-wide uppercase">Absensi</h1>
    <p class="text-gray-500 text-xs font-semibold mt-0.5">Kehadiran Harian</p>
  </div>

  <div class="grid grid-cols-3 gap-6 items-start mt-6">

    <div class="col-span-2 space-y-6">

      <div class="bg-gradient-to-br from-blue-700 to-blue-500 rounded-3xl p-6 text-white shadow-md relative overflow-hidden">
        <div class="absolute -top-6 -right-6 w-24 h-24 border-4 border-white/15 rounded-full pointer-events-none"></div>
        <div class="absolute -top-2 -right-2 w-20 h-20 border-2 border-white/10 rounded-full pointer-events-none"></div>

        <div class="flex justify-between items-center relative z-10">
          <div class="bg-white/20 backdrop-blur-md px-3 py-1.5 rounded-xl flex items-center gap-1.5 text-[10px] font-bold tracking-wide">
            <i class="fa-regular fa-calendar-days text-xs"></i>
            <span>{{ strtoupper($tanggalHariIni->translatedFormat('l, Y-m-d')) }}</span>
          </div>
          <div class="bg-white text-blue-700 px-3 py-1.5 rounded-full text-[10px] font-black shadow-xs">
            {{ $badgeAbsen }}
          </div>
        </div>

        <h2 class="text-xl font-bold mt-7 relative z-10 tracking-wide">Jadwal belajar Hari Ini</h2>

        <div class="grid grid-cols-3 gap-2.5 mt-5 relative z-10 max-w-lg">
          <div class="bg-white/10 backdrop-blur-xs rounded-2xl py-3 px-1 text-center border border-white/10">
            <div class="flex items-center justify-center gap-1 text-[9px] font-bold tracking-wider text-blue-100 uppercase">
              <i class="fa-solid fa-right-to-bracket"></i><span>Masuk</span>
            </div>
            <div class="text-xs font-bold mt-1.5 tracking-wide">{{ $jamMasuk }}</div>
          </div>
          <div class="bg-white/10 backdrop-blur-xs rounded-2xl py-3 px-1 text-center border border-white/10">
            <div class="flex items-center justify-center gap-1 text-[9px] font-bold tracking-wider text-blue-100 uppercase">
              <i class="fa-solid fa-right-from-bracket"></i><span>Pulang</span>
            </div>
            <div class="text-xs font-bold mt-1.5 tracking-wide">{{ $jamPulang }}</div>
          </div>
          <div class="bg-white/10 backdrop-blur-xs rounded-2xl py-3 px-1 text-center border border-white/10">
            <div class="flex items-center justify-center gap-1 text-[9px] font-bold tracking-wider text-blue-100 uppercase">
              <i class="fa-regular fa-clock"></i><span>Toleransi</span>
            </div>
            <div class="text-xs font-bold mt-1.5 tracking-wide">{{ $toleransi }}m</div>
          </div>
        </div>
      </div>

      <div class="space-y-3">
        <div class="flex justify-between items-center">
          <h3 class="text-sm font-bold text-gray-800">Status Kehadiran</h3>
          <button class="text-[11px] font-bold text-blue-600 tracking-wide hover:underline cursor-pointer">Riwayat</button>
        </div>

        @if ($sudahMasuk)
          <div class="border border-gray-200 rounded-3xl p-6 bg-white shadow-xs">
            <div class="flex items-center gap-3">
              <div class="w-12 h-12 rounded-full bg-green-50 text-green-600 flex items-center justify-center shrink-0">
                <i class="fa-solid fa-circle-check text-xl"></i>
              </div>
              <div>
                <div class="text-sm font-bold text-gray-800">Masuk: {{ \Illuminate\Support\Str::of($absenHariIni->jam_masuk)->substr(0,5) }}</div>
                @if ($sudahPulang)
                  <div class="text-xs text-gray-500 font-medium mt-0.5">Pulang: {{ \Illuminate\Support\Str::of($absenHariIni->jam_pulang)->substr(0,5) }}</div>
                @else
                  <div class="text-xs text-gray-400 font-medium mt-0.5">Belum absen pulang</div>
                @endif
              </div>
            </div>
          </div>
        @else
          <div class="border-2 border-dashed border-gray-300 rounded-3xl p-8 flex flex-col items-center justify-center text-center bg-white/50">
            <div class="w-16 h-16 rounded-full bg-gray-100 flex items-center justify-center text-gray-400 mb-5 shadow-inner">
              <i class="fa-solid fa-fingerprint text-3xl"></i>
            </div>
            <h4 class="text-gray-800 font-bold text-sm tracking-tight">Belum ada absensi hari ini</h4>
            <p class="text-gray-400 text-xs font-medium mt-2 max-w-[270px] leading-relaxed">
              Gunakan tombol di bawah untuk absen masuk sesuai jadwal Anda
            </p>
          </div>
        @endif
      </div>

    </div>

    <div class="col-span-1 space-y-5">

      @unless ($profileFotoUrl)
        <a href="{{ route('siswa.profile') }}" class="flex items-center gap-3 bg-amber-50 border border-amber-200 rounded-2xl px-4 py-3.5">
          <div class="w-9 h-9 bg-amber-100 text-amber-600 rounded-full flex items-center justify-center shrink-0">
            <i class="fa-solid fa-camera-retro text-sm"></i>
          </div>
          <div class="flex-1">
            <div class="text-xs font-bold text-amber-800">Foto profil belum diatur</div>
            <div class="text-[11px] text-amber-700/80 font-medium mt-0.5">Wajib upload dulu biar absen wajah bisa dipakai</div>
          </div>
          <i class="fa-solid fa-chevron-right text-amber-500 text-xs"></i>
        </a>
      @endunless

      <div class="bg-white border border-gray-200 rounded-3xl overflow-hidden shadow-xs">
        <div class="bg-blue-600 text-white px-4 py-3 flex items-center justify-between gap-3 cursor-pointer hover:bg-blue-700 transition">
          <div class="flex items-center gap-2.5">
            <i class="fa-solid fa-circle-info text-sm shrink-0"></i>
            <span class="text-[11px] font-medium leading-snug">Pilih absen atau scan barcode.</span>
          </div>
          <i class="fa-solid fa-chevron-right text-[10px] opacity-80"></i>
        </div>

        <div class="p-4 grid grid-cols-2 gap-4">
          <button @click="openCamera('selfie')" {{ $sudahMasuk ? 'disabled' : '' }}
            class="border border-gray-200 rounded-2xl p-4 flex flex-col items-center justify-center gap-3.5 bg-white transition group {{ $sudahMasuk ? 'opacity-40 cursor-not-allowed' : 'hover:bg-gray-50 cursor-pointer' }}">
            <div class="w-12 h-12 bg-blue-50 text-blue-600 rounded-full flex items-center justify-center text-lg transition group-hover:scale-105 shadow-xs">
              <i class="fa-solid fa-user-check"></i>
            </div>
            <span class="text-xs font-bold text-gray-700 tracking-wide group-hover:text-blue-600 transition">Absensi</span>
          </button>

          {{-- Scan Barcode BUKAN buat absen, ini buat scan barcode kantin (tuker poin), jadi ga ikut disabled status absen --}}
          <button @click="openCamera('qr')"
            class="border border-gray-200 rounded-2xl p-4 flex flex-col items-center justify-center gap-3.5 bg-white hover:bg-gray-50 transition group cursor-pointer">
            <div class="w-12 h-12 bg-blue-50 text-blue-600 rounded-full flex items-center justify-center text-lg transition group-hover:scale-105 shadow-xs">
              <i class="fa-solid fa-qrcode"></i>
            </div>
            <span class="text-xs font-bold text-gray-700 tracking-wide group-hover:text-blue-600 transition">Scan Barcode</span>
          </button>
        </div>
      </div>

      <div class="space-y-3">
        <h3 class="text-base font-bold text-gray-900 tracking-tight">Aksi Absensi</h3>

        <div class="space-y-3.5">
          <button @click="openCamera('selfie')" {{ $sudahMasuk ? 'disabled' : '' }}
            class="w-full rounded-3xl p-4 flex items-center justify-between shadow-md transition text-left
            {{ $sudahMasuk ? 'bg-gray-50 text-gray-400 border border-gray-100 cursor-not-allowed' : 'bg-blue-600 text-white hover:bg-blue-700 cursor-pointer' }}">
            <div class="flex items-center gap-4">
              <div class="w-12 h-12 {{ $sudahMasuk ? 'bg-gray-100 text-gray-300' : 'bg-white/15 text-white' }} rounded-2xl flex items-center justify-center text-xl">
                <i class="fa-solid fa-right-to-bracket"></i>
              </div>
              <div>
                <div class="text-[10px] uppercase tracking-wider {{ $sudahMasuk ? 'text-gray-400/70' : 'text-blue-200' }} font-bold">Check In</div>
                <div class="text-sm font-bold tracking-wide mt-0.5">{{ $sudahMasuk ? 'Sudah Absen Masuk' : 'Check In Sekarang' }}</div>
                <div class="text-[11px] {{ $sudahMasuk ? 'text-gray-400/60' : 'text-blue-100/80' }} font-medium mt-0.5">
                  {{ $sudahMasuk ? 'Absen masuk sudah tercatat' : 'Tap untuk buka kamera absen' }}
                </div>
              </div>
            </div>
            <i class="fa-solid {{ $sudahMasuk ? 'fa-lock' : 'fa-chevron-right' }} text-xs {{ $sudahMasuk ? 'text-gray-300' : 'text-blue-200/80' }} mr-1"></i>
          </button>

          <button @click="openCamera('selfie-pulang')" {{ (!$sudahMasuk || $sudahPulang) ? 'disabled' : '' }}
            class="w-full rounded-3xl p-4 flex items-center justify-between border transition text-left
            {{ (!$sudahMasuk || $sudahPulang) ? 'bg-gray-50 text-gray-400 border-gray-100 cursor-not-allowed' : 'bg-white text-gray-800 border-gray-200 hover:bg-gray-50 cursor-pointer' }}">
            <div class="flex items-center gap-4">
              <div class="w-12 h-12 {{ (!$sudahMasuk || $sudahPulang) ? 'bg-gray-100 text-gray-300' : 'bg-blue-50 text-blue-600' }} rounded-2xl flex items-center justify-center text-xl">
                <i class="fa-solid fa-right-from-bracket"></i>
              </div>
              <div>
                <div class="text-[10px] uppercase tracking-wider {{ (!$sudahMasuk || $sudahPulang) ? 'text-gray-400/70' : 'text-blue-500' }} font-bold">Check Out</div>
                <div class="text-sm font-bold tracking-wide mt-0.5">
                  {{ $sudahPulang ? 'Sudah Absen Pulang' : ($sudahMasuk ? 'Check Out Sekarang' : 'Check Out') }}
                </div>
                <div class="text-[11px] font-medium mt-0.5 {{ (!$sudahMasuk || $sudahPulang) ? 'text-gray-400/60' : 'text-gray-400' }}">
                  {{ $sudahPulang ? 'Absen pulang sudah tercatat' : ($sudahMasuk ? 'Tap untuk buka kamera absen pulang' : 'Belum tersedia, absen masuk dulu') }}
                </div>
              </div>
            </div>
            <i class="fa-solid {{ (!$sudahMasuk || $sudahPulang) ? 'fa-lock' : 'fa-chevron-right' }} text-sm text-gray-300 mr-1"></i>
          </button>
        </div>
      </div>

    </div>

  </div>
</div>
@endsection