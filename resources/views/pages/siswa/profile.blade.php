@extends('layouts.siswa')

@section('title', 'Profil Siswa - SMK Kosgoro')

@php
  $warnaIkon = fn ($w) => match ($w) {
    'amber' => ['bg-amber-50', 'text-amber-600'],
    'emerald' => ['bg-emerald-50', 'text-emerald-600'],
    default => ['bg-blue-50', 'text-[#1d63ed]'],
  };
@endphp

@push('styles')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.2/cropper.min.css">
@endpush

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.2/cropper.min.js"></script>
<script>
  // Modal ganti foto profil: pilih/foto -> crop & atur ukuran (Cropper.js) -> upload.
  // Foto ini nantinya juga jadi acuan verifikasi wajah pas absen (lihat absen.blade.php).
  function profilePhotoModal() {
    return {
      open: false,
      imageUrl: null,
      cropper: null,
      zoom: 1,
      saving: false,
      error: '',

      openPicker() {
        this.error = '';
        this.$refs.fileInput.value = '';
        this.$refs.fileInput.click();
      },

      onFileSelected(e) {
        const file = e.target.files[0];
        if (!file) return;
        if (!file.type.startsWith('image/')) {
          this.error = 'File harus berupa gambar.';
          return;
        }
        this.imageUrl = URL.createObjectURL(file);
        this.open = true;
        this.zoom = 1;
        this.$nextTick(() => this.initCropper());
      },

      initCropper() {
        if (this.cropper) this.cropper.destroy();
        this.cropper = new Cropper(this.$refs.cropImage, {
          aspectRatio: 1,       // wajib persegi biar pas buat avatar & deteksi wajah
          viewMode: 1,
          dragMode: 'move',
          autoCropArea: 1,
          background: false,
          zoomOnWheel: true,
        });
      },

      setZoom(val) {
        if (this.cropper) this.cropper.zoomTo(parseFloat(val));
      },

      async save() {
        if (!this.cropper) return;
        this.saving = true;
        this.error = '';
        try {
          const canvas = this.cropper.getCroppedCanvas({ width: 600, height: 600, imageSmoothingQuality: 'high' });
          const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/jpeg', 0.9));

          const formData = new FormData();
          formData.append('foto', blob, 'profile.jpg');

          const res = await fetch('{{ route('siswa.profile.updatePhoto') }}', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
            body: formData,
          });
          const data = await res.json().catch(() => ({}));

          if (res.ok) {
            window.location.reload(); // biar avatar & referensi foto (termasuk di halaman absen) ke-refresh
          } else {
            this.error = data.message ?? 'Gagal upload foto, coba lagi.';
            this.saving = false;
          }
        } catch (e) {
          this.error = 'Gagal terhubung ke server, coba lagi.';
          this.saving = false;
        }
      },

      close() {
        if (this.cropper) { this.cropper.destroy(); this.cropper = null; }
        if (this.imageUrl) { URL.revokeObjectURL(this.imageUrl); this.imageUrl = null; }
        this.open = false;
        this.saving = false;
      },
    };
  }
</script>
@endpush

{{-- ===================== MOBILE ===================== --}}
@section('mobile-content')

  <div x-data="profilePhotoModal()" x-cloak class="bg-gradient-to-b from-[#1d63ed] to-[#1554d1] pt-8 pb-16 flex flex-col items-center justify-center relative text-white text-center px-4">

    <input type="file" accept="image/*" class="hidden" x-ref="fileInput" @change="onFileSelected">

    {{-- modal crop & atur ukuran foto profil --}}
    <div x-show="open" x-transition.opacity style="display:none" class="fixed inset-0 z-[999] bg-black/70 flex items-center justify-center p-4 text-left">
      <div class="bg-white rounded-3xl w-full max-w-sm overflow-hidden shadow-2xl" @click.outside="close()">
        <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
          <h3 class="text-sm font-bold text-gray-800">Atur Foto Profil</h3>
          <button @click="close()" class="w-8 h-8 rounded-full bg-gray-100 text-gray-500 flex items-center justify-center cursor-pointer">
            <i class="fa-solid fa-xmark text-sm"></i>
          </button>
        </div>
        <div class="p-5">
          <div class="w-full max-h-72 bg-gray-100 rounded-2xl overflow-hidden">
            <img x-ref="cropImage" :src="imageUrl" class="max-w-full block">
          </div>
          <div class="flex items-center gap-3 mt-4">
            <i class="fa-solid fa-magnifying-glass-minus text-gray-400 text-xs"></i>
            <input type="range" min="0.1" max="3" step="0.05" x-model="zoom" @input="setZoom($event.target.value)" class="flex-1 accent-blue-600">
            <i class="fa-solid fa-magnifying-glass-plus text-gray-400 text-xs"></i>
          </div>
          <p class="text-[11px] text-gray-400 mt-2 text-center">Geser buat pindah posisi, atur slider buat ukuran/zoom.</p>
          <p x-show="error" x-text="error" class="text-[11px] text-red-600 font-semibold text-center mt-3"></p>
          <button @click="save()" :disabled="saving" class="w-full mt-4 bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white text-xs font-bold py-3 rounded-2xl transition cursor-pointer">
            <span x-show="!saving">Simpan Foto</span>
            <span x-show="saving">Menyimpan...</span>
          </button>
        </div>
      </div>
    </div>

    <button @click="openPicker()" type="button" class="w-24 h-24 bg-white/10 rounded-full border-2 border-white/40 flex items-center justify-center mb-2 shadow-inner overflow-hidden cursor-pointer">
      @if ($profile->foto)
        <img src="{{ asset('storage/' . $profile->foto) }}" class="w-full h-full object-cover" alt="{{ $profile->nama_lengkap }}">
      @else
        <span class="text-xl font-bold tracking-wide">{{ $profile->inisial }}</span>
      @endif
    </button>

    <button @click="openPicker()" type="button" class="flex items-center gap-1.5 text-[11px] text-white/90 font-semibold bg-white/15 hover:bg-white/25 px-3 py-1 rounded-full transition cursor-pointer mb-1">
      <i class="fa-solid fa-camera text-[10px]"></i> Ubah Foto
    </button>

    <h2 class="text-lg font-bold tracking-tight">{{ $profile->nama_lengkap }}</h2>
    <p class="text-xs text-blue-100 font-medium opacity-90 mt-1">Siswa Kelas {{ $profile->kelas }}</p>

    <div class="flex items-center gap-2 mt-4">
      <span class="bg-[#0e7537] text-white text-[11px] font-bold px-3 py-1 rounded-full flex items-center gap-1.5 shadow-xs">
        <i class="fa-solid fa-circle-check text-[9px]"></i> {{ ucfirst($profile->status) }}
      </span>
      @if ($profile->nip)
        <span class="bg-white/15 text-white text-[11px] font-semibold px-3 py-1 rounded-full border border-white/10 shadow-xs">
          # NIP {{ $profile->nip }}
        </span>
      @endif
    </div>
  </div>

  <div class="px-5 -mt-8 relative z-10">
    <div class="bg-white border border-gray-100 rounded-2xl grid grid-cols-3 py-4 shadow-md text-center divide-x divide-gray-100">
      <div class="flex flex-col items-center justify-center px-1">
        <div class="w-8 h-8 bg-blue-50 text-[#1d63ed] rounded-lg flex items-center justify-center mb-1.5">
          <i class="fa-solid fa-graduation-cap text-sm"></i>
        </div>
        <span class="text-xs font-bold text-gray-800 leading-tight">Siswa</span>
        <span class="text-[10px] text-gray-400 mt-0.5 font-medium">Status</span>
      </div>
      <div class="flex flex-col items-center justify-center px-1">
        <div class="w-8 h-8 bg-green-50 text-[#0e7537] rounded-lg flex items-center justify-center mb-1.5">
          <i class="fa-solid fa-square-check text-sm"></i>
        </div>
        <span class="text-xs font-bold text-gray-800 leading-tight">{{ ucfirst($profile->status) }}</span>
        <span class="text-[10px] text-gray-400 mt-0.5 font-medium">Status</span>
      </div>
      <div class="flex flex-col items-center justify-center px-1">
        <div class="w-8 h-8 bg-amber-50 text-amber-600 rounded-lg flex items-center justify-center mb-1.5">
          <i class="fa-regular fa-calendar-days text-sm"></i>
        </div>
        <span class="text-xs font-bold text-gray-800 leading-tight">{{ optional($profile->tanggal_bergabung)->format('Y-m-d') ?? '-' }}</span>
        <span class="text-[10px] text-gray-400 mt-0.5 font-medium">Bergabung</span>
      </div>
    </div>
  </div>

  <div class="mt-6 px-5 space-y-3">
    <div class="flex items-center gap-2 text-gray-800 font-bold text-sm">
      <div class="w-7 h-7 bg-blue-50 text-[#1d63ed] rounded-lg flex items-center justify-center">
        <i class="fa-solid fa-id-card text-xs"></i>
      </div>
      <h3>Data Pribadi</h3>
    </div>

    <div class="bg-white border border-gray-100 rounded-2xl divide-y divide-gray-100 shadow-2xs overflow-hidden">
      <div class="p-3.5 flex items-start gap-3.5">
        <i class="fa-regular fa-user text-gray-400 text-sm mt-0.5 w-4 text-center"></i>
        <div>
          <div class="text-[11px] font-semibold text-gray-400 tracking-wide">Nama Lengkap</div>
          <div class="text-xs font-bold text-gray-800 mt-0.5">{{ $profile->nama_lengkap }}</div>
        </div>
      </div>

      <div class="p-3.5 flex items-start gap-3.5">
        <i class="fa-solid fa-hashtag text-gray-400 text-sm mt-0.5 w-4 text-center"></i>
        <div>
          <div class="text-[11px] font-semibold text-gray-400 tracking-wide">NIP</div>
          <div class="text-xs font-bold text-gray-800 mt-0.5">{{ $profile->nip ?? '-' }}</div>
        </div>
      </div>

      <div class="p-3.5 flex items-start gap-3.5">
        <i class="fa-regular fa-address-card text-gray-400 text-sm mt-0.5 w-4 text-center"></i>
        <div>
          <div class="text-[11px] font-semibold text-gray-400 tracking-wide">NIK</div>
          <div class="text-xs font-bold text-gray-800 mt-0.5">{{ $profile->nik ?? '-' }}</div>
        </div>
      </div>

      <div class="p-3.5 flex items-start gap-3.5">
        <i class="fa-solid fa-location-dot text-gray-400 text-sm mt-0.5 w-4 text-center"></i>
        <div>
          <div class="text-[11px] font-semibold text-gray-400 tracking-wide">Tempat, Tgl Lahir</div>
          <div class="text-xs font-bold text-gray-800 mt-0.5">
            {{ $profile->tempat_lahir }}{{ $profile->tanggal_lahir ? ', ' . $profile->tanggal_lahir->format('Y-m-d') : '' }}
          </div>
        </div>
      </div>

      <div class="p-3.5 flex items-start gap-3.5">
        <i class="fa-solid fa-user-group text-gray-400 text-sm mt-0.5 w-4 text-center"></i>
        <div>
          <div class="text-[11px] font-semibold text-gray-400 tracking-wide">Jenis Kelamin</div>
          <div class="text-xs font-bold text-gray-800 mt-0.5">{{ $profile->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}</div>
        </div>
      </div>
    </div>
  </div>

  <div class="mt-6 px-5 space-y-3">
    <div class="flex items-center gap-2 text-gray-800 font-bold text-sm">
      <div class="w-7 h-7 bg-blue-50 text-[#1d63ed] rounded-lg flex items-center justify-center">
        <i class="fa-solid fa-people-group text-xs"></i>
      </div>
      <h3>Ekskul & Organisasi</h3>
    </div>

    <div class="bg-white border border-gray-100 rounded-2xl divide-y divide-gray-100 shadow-2xs overflow-hidden">
      @forelse ($ekskuls as $e)
        @php [$bg, $txt] = $warnaIkon($e->warna); @endphp
        <div class="p-3.5 flex items-center gap-3.5">
          <div class="w-9 h-9 {{ $bg }} {{ $txt }} rounded-lg flex items-center justify-center shrink-0">
            <i class="{{ $e->icon }} text-sm"></i>
          </div>
          <div class="flex-1">
            <div class="text-xs font-bold text-gray-800">{{ $e->nama }}</div>
            <div class="text-[10px] text-gray-400 font-medium mt-0.5">{{ $e->jabatan }} &middot; Sejak {{ $e->sejak_tahun }}</div>
          </div>
          <span class="bg-green-50 text-[#0e7537] text-[10px] font-bold px-2.5 py-1 rounded-full shrink-0">{{ ucfirst($e->status) }}</span>
        </div>
      @empty
        <div class="p-4 text-xs text-gray-400 text-center">Belum ikut ekskul atau organisasi apa pun.</div>
      @endforelse
    </div>
  </div>

  <div class="mt-6 px-5 space-y-3">
    <div class="flex items-center gap-2 text-gray-800 font-bold text-sm">
      <div class="w-7 h-7 bg-blue-50 text-[#1d63ed] rounded-lg flex items-center justify-center">
        <i class="fa-solid fa-chart-line text-xs"></i>
      </div>
      <h3>Rapor Digital</h3>
    </div>

    <div class="bg-white border border-gray-100 rounded-2xl shadow-2xs overflow-hidden">
      @if ($raporTerbaru)
        <div class="grid grid-cols-3 divide-x divide-gray-100 text-center py-4">
          <div class="px-1">
            <div class="text-base font-extrabold text-gray-800">{{ number_format($raporTerbaru->rata_rata, 1) }}</div>
            <div class="text-[9px] text-gray-400 font-semibold mt-0.5">Rata-rata</div>
          </div>
          <div class="px-1">
            <div class="text-base font-extrabold text-[#0e7537]">{{ $raporTerbaru->predikat }}</div>
            <div class="text-[9px] text-gray-400 font-semibold mt-0.5">Predikat</div>
          </div>
          <div class="px-1">
            <div class="text-base font-extrabold text-gray-800">{{ $raporTerbaru->semester }}</div>
            <div class="text-[9px] text-gray-400 font-semibold mt-0.5">{{ $raporTerbaru->tahun_ajaran }}</div>
          </div>
        </div>
        <a href="{{ $raporTerbaru->file_pdf ?? '#' }}" class="flex items-center justify-between px-4 py-3 border-t border-gray-100 bg-amber-50/60 hover:bg-amber-50 transition cursor-pointer">
          <span class="text-xs font-bold text-amber-800">Lihat Rapor Lengkap</span>
          <i class="fa-solid fa-chevron-right text-amber-600 text-xs"></i>
        </a>
      @else
        <div class="p-4 text-xs text-gray-400 text-center">Rapor belum tersedia.</div>
      @endif
    </div>
  </div>

  <div class="h-4"></div>
@endsection

{{-- ===================== DESKTOP ===================== --}}
@section('desktop-content')

  <div x-data="profilePhotoModal()" x-cloak class="bg-gradient-to-r from-[#1d63ed] to-[#1554d1] rounded-2xl p-8 pb-14 relative overflow-hidden shadow-md text-white">
    <div class="absolute -right-10 -top-10 w-56 h-56 border-8 border-white/10 rounded-full pointer-events-none"></div>
    <div class="absolute right-16 bottom-[-40px] w-32 h-32 border-4 border-white/10 rounded-full pointer-events-none"></div>

    <input type="file" accept="image/*" class="hidden" x-ref="fileInput" @change="onFileSelected">

    {{-- modal crop & atur ukuran foto profil --}}
    <div x-show="open" x-transition.opacity style="display:none" class="fixed inset-0 z-[999] bg-black/70 flex items-center justify-center p-4 text-left">
      <div class="bg-white rounded-3xl w-full max-w-sm overflow-hidden shadow-2xl" @click.outside="close()">
        <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
          <h3 class="text-sm font-bold text-gray-800">Atur Foto Profil</h3>
          <button @click="close()" class="w-8 h-8 rounded-full bg-gray-100 text-gray-500 flex items-center justify-center cursor-pointer">
            <i class="fa-solid fa-xmark text-sm"></i>
          </button>
        </div>
        <div class="p-5">
          <div class="w-full max-h-72 bg-gray-100 rounded-2xl overflow-hidden">
            <img x-ref="cropImage" :src="imageUrl" class="max-w-full block">
          </div>
          <div class="flex items-center gap-3 mt-4">
            <i class="fa-solid fa-magnifying-glass-minus text-gray-400 text-xs"></i>
            <input type="range" min="0.1" max="3" step="0.05" x-model="zoom" @input="setZoom($event.target.value)" class="flex-1 accent-blue-600">
            <i class="fa-solid fa-magnifying-glass-plus text-gray-400 text-xs"></i>
          </div>
          <p class="text-[11px] text-gray-400 mt-2 text-center">Geser buat pindah posisi, atur slider buat ukuran/zoom.</p>
          <p x-show="error" x-text="error" class="text-[11px] text-red-600 font-semibold text-center mt-3"></p>
          <button @click="save()" :disabled="saving" class="w-full mt-4 bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white text-xs font-bold py-3 rounded-2xl transition cursor-pointer">
            <span x-show="!saving">Simpan Foto</span>
            <span x-show="saving">Menyimpan...</span>
          </button>
        </div>
      </div>
    </div>

    <div class="flex items-center justify-between relative z-10">
      <div class="flex items-center gap-5">
        <button @click="openPicker()" type="button" class="w-20 h-20 bg-white/10 rounded-full border-2 border-white/40 flex items-center justify-center shadow-inner shrink-0 overflow-hidden cursor-pointer">
          @if ($profile->foto)
            <img src="{{ asset('storage/' . $profile->foto) }}" class="w-full h-full object-cover" alt="{{ $profile->nama_lengkap }}">
          @else
            <span class="text-xl font-bold tracking-wide">{{ $profile->inisial }}</span>
          @endif
        </button>
        <div>
          <h2 class="text-xl font-bold tracking-tight">{{ $profile->nama_lengkap }}</h2>
          <p class="text-xs text-blue-100 font-medium opacity-90 mt-0.5">Siswa Kelas {{ $profile->kelas }}</p>
          <div class="flex items-center gap-2 mt-2.5">
            <span class="bg-[#0e7537] text-white text-[11px] font-bold px-3 py-1 rounded-full flex items-center gap-1.5 shadow-xs">
              <i class="fa-solid fa-circle-check text-[9px]"></i> {{ ucfirst($profile->status) }}
            </span>
            @if ($profile->nip)
              <span class="bg-white/15 text-white text-[11px] font-semibold px-3 py-1 rounded-full border border-white/10 shadow-xs">
                # NIP {{ $profile->nip }}
              </span>
            @endif
          </div>
        </div>
      </div>

      <div class="flex items-center gap-2 shrink-0">
        <button class="bg-white/10 hover:bg-white/20 text-white text-xs font-bold px-4 py-2.5 rounded-xl transition border border-white/15 cursor-pointer flex items-center gap-2">
          <i class="fa-solid fa-key text-[11px]"></i> Ganti Password
        </button>
        <button @click="openPicker()" class="bg-white hover:bg-blue-50 text-[#1d63ed] text-xs font-bold px-4 py-2.5 rounded-xl transition shadow-xs cursor-pointer flex items-center gap-2">
          <i class="fa-solid fa-pen text-[11px]"></i> Edit Profil
        </button>
      </div>
    </div>
  </div>

  <div class="grid grid-cols-3 gap-6 items-start mt-6">

    <div class="col-span-1 space-y-4 -mt-14 relative z-10">
      <div class="bg-white border border-gray-100 rounded-2xl shadow-md divide-y divide-gray-100 overflow-hidden">
        <div class="p-4 flex items-center gap-3">
          <div class="w-9 h-9 bg-blue-50 text-[#1d63ed] rounded-lg flex items-center justify-center shrink-0">
            <i class="fa-solid fa-graduation-cap text-sm"></i>
          </div>
          <div>
            <div class="text-[10px] text-gray-400 font-medium uppercase tracking-wider">Status</div>
            <div class="text-sm font-bold text-gray-800 mt-0.5">Siswa</div>
          </div>
        </div>
        <div class="p-4 flex items-center gap-3">
          <div class="w-9 h-9 bg-green-50 text-[#0e7537] rounded-lg flex items-center justify-center shrink-0">
            <i class="fa-solid fa-square-check text-sm"></i>
          </div>
          <div>
            <div class="text-[10px] text-gray-400 font-medium uppercase tracking-wider">Status Keaktifan</div>
            <div class="text-sm font-bold text-gray-800 mt-0.5">{{ ucfirst($profile->status) }}</div>
          </div>
        </div>
        <div class="p-4 flex items-center gap-3">
          <div class="w-9 h-9 bg-amber-50 text-amber-600 rounded-lg flex items-center justify-center shrink-0">
            <i class="fa-regular fa-calendar-days text-sm"></i>
          </div>
          <div>
            <div class="text-[10px] text-gray-400 font-medium uppercase tracking-wider">Bergabung Sejak</div>
            <div class="text-sm font-bold text-gray-800 mt-0.5">{{ optional($profile->tanggal_bergabung)->translatedFormat('d F Y') ?? '-' }}</div>
          </div>
        </div>
      </div>
    </div>

    <div class="col-span-2 space-y-6">

      <div class="space-y-3">
        <div class="flex items-center gap-2 text-gray-800 font-bold text-sm">
          <div class="w-7 h-7 bg-blue-50 text-[#1d63ed] rounded-lg flex items-center justify-center">
            <i class="fa-solid fa-id-card text-xs"></i>
          </div>
          <h3>Data Pribadi</h3>
        </div>

        <div class="bg-white border border-gray-100 rounded-2xl shadow-2xs p-2 grid grid-cols-2 gap-x-4">
          <div class="p-3.5 flex items-start gap-3.5 border-b border-gray-100">
            <i class="fa-regular fa-user text-gray-400 text-sm mt-0.5 w-4 text-center"></i>
            <div>
              <div class="text-[11px] font-semibold text-gray-400 tracking-wide">Nama Lengkap</div>
              <div class="text-xs font-bold text-gray-800 mt-0.5">{{ $profile->nama_lengkap }}</div>
            </div>
          </div>

          <div class="p-3.5 flex items-start gap-3.5 border-b border-gray-100">
            <i class="fa-solid fa-hashtag text-gray-400 text-sm mt-0.5 w-4 text-center"></i>
            <div>
              <div class="text-[11px] font-semibold text-gray-400 tracking-wide">NIP</div>
              <div class="text-xs font-bold text-gray-800 mt-0.5">{{ $profile->nip ?? '-' }}</div>
            </div>
          </div>

          <div class="p-3.5 flex items-start gap-3.5 border-b border-gray-100">
            <i class="fa-regular fa-address-card text-gray-400 text-sm mt-0.5 w-4 text-center"></i>
            <div>
              <div class="text-[11px] font-semibold text-gray-400 tracking-wide">NIK</div>
              <div class="text-xs font-bold text-gray-800 mt-0.5">{{ $profile->nik ?? '-' }}</div>
            </div>
          </div>

          <div class="p-3.5 flex items-start gap-3.5 border-b border-gray-100">
            <i class="fa-solid fa-location-dot text-gray-400 text-sm mt-0.5 w-4 text-center"></i>
            <div>
              <div class="text-[11px] font-semibold text-gray-400 tracking-wide">Tempat, Tgl Lahir</div>
              <div class="text-xs font-bold text-gray-800 mt-0.5">
                {{ $profile->tempat_lahir }}{{ $profile->tanggal_lahir ? ', ' . $profile->tanggal_lahir->format('Y-m-d') : '' }}
              </div>
            </div>
          </div>

          <div class="p-3.5 flex items-start gap-3.5 col-span-2">
            <i class="fa-solid fa-user-group text-gray-400 text-sm mt-0.5 w-4 text-center"></i>
            <div>
              <div class="text-[11px] font-semibold text-gray-400 tracking-wide">Jenis Kelamin</div>
              <div class="text-xs font-bold text-gray-800 mt-0.5">{{ $profile->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}</div>
            </div>
          </div>
        </div>
      </div>

      <div class="grid grid-cols-2 gap-6">

        <div class="space-y-3">
          <div class="flex items-center gap-2 text-gray-800 font-bold text-sm">
            <div class="w-7 h-7 bg-blue-50 text-[#1d63ed] rounded-lg flex items-center justify-center">
              <i class="fa-solid fa-people-group text-xs"></i>
            </div>
            <h3>Ekskul & Organisasi</h3>
          </div>

          <div class="bg-white border border-gray-100 rounded-2xl divide-y divide-gray-100 shadow-2xs overflow-hidden">
            @forelse ($ekskuls as $e)
              @php [$bg, $txt] = $warnaIkon($e->warna); @endphp
              <div class="p-3.5 flex items-center gap-3.5">
                <div class="w-9 h-9 {{ $bg }} {{ $txt }} rounded-lg flex items-center justify-center shrink-0">
                  <i class="{{ $e->icon }} text-sm"></i>
                </div>
                <div class="flex-1">
                  <div class="text-xs font-bold text-gray-800">{{ $e->nama }}</div>
                  <div class="text-[10px] text-gray-400 font-medium mt-0.5">{{ $e->jabatan }} &middot; Sejak {{ $e->sejak_tahun }}</div>
                </div>
                <span class="bg-green-50 text-[#0e7537] text-[10px] font-bold px-2.5 py-1 rounded-full shrink-0">{{ ucfirst($e->status) }}</span>
              </div>
            @empty
              <div class="p-4 text-xs text-gray-400 text-center">Belum ikut ekskul atau organisasi apa pun.</div>
            @endforelse
          </div>
        </div>

        <div class="space-y-3">
          <div class="flex items-center gap-2 text-gray-800 font-bold text-sm">
            <div class="w-7 h-7 bg-blue-50 text-[#1d63ed] rounded-lg flex items-center justify-center">
              <i class="fa-solid fa-chart-line text-xs"></i>
            </div>
            <h3>Rapor Digital</h3>
          </div>

          <div class="bg-white border border-gray-100 rounded-2xl shadow-2xs overflow-hidden">
            @if ($raporTerbaru)
              <div class="grid grid-cols-3 divide-x divide-gray-100 text-center py-4">
                <div class="px-1">
                  <div class="text-base font-extrabold text-gray-800">{{ number_format($raporTerbaru->rata_rata, 1) }}</div>
                  <div class="text-[9px] text-gray-400 font-semibold mt-0.5">Rata-rata</div>
                </div>
                <div class="px-1">
                  <div class="text-base font-extrabold text-[#0e7537]">{{ $raporTerbaru->predikat }}</div>
                  <div class="text-[9px] text-gray-400 font-semibold mt-0.5">Predikat</div>
                </div>
                <div class="px-1">
                  <div class="text-base font-extrabold text-gray-800">{{ $raporTerbaru->semester }}</div>
                  <div class="text-[9px] text-gray-400 font-semibold mt-0.5">{{ $raporTerbaru->tahun_ajaran }}</div>
                </div>
              </div>
              <a href="{{ $raporTerbaru->file_pdf ?? '#' }}" class="flex items-center justify-between px-4 py-3 border-t border-gray-100 bg-amber-50/60 hover:bg-amber-50 transition cursor-pointer">
                <span class="text-xs font-bold text-amber-800">Lihat Rapor Lengkap</span>
                <i class="fa-solid fa-chevron-right text-amber-600 text-xs"></i>
              </a>
            @else
              <div class="p-4 text-xs text-gray-400 text-center">Rapor belum tersedia.</div>
            @endif
          </div>
        </div>

      </div>

    </div>
  </div>
@endsection