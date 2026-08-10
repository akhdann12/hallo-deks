@php
  $mode = isset($siswa) ? 'edit' : 'create';
  $ekskulAwal = isset($profile) ? $profile->ekskuls->map(fn ($e) => [
      'id' => $e->id,
      'nama' => $e->nama,
      'jabatan' => $e->jabatan,
      'sejak_tahun' => $e->sejak_tahun,
      'status' => $e->status,
      'warna' => $e->warna,
      'icon' => $e->icon,
  ])->values() : collect();
@endphp

<div x-data="siswaForm({{ $ekskulAwal->toJson() }})" class="{{ $wrapperClass ?? '' }}">

  <div class="flex items-center gap-3 mb-5">
    <a href="{{ route('tu.siswa.index') }}" class="w-9 h-9 rounded-xl bg-white border border-gray-100 flex items-center justify-center text-gray-500 hover:bg-gray-50 transition cursor-pointer shrink-0">
      <i class="fa-solid fa-arrow-left text-xs"></i>
    </a>
    <div>
      <h1 class="text-blue-900 font-black text-xl tracking-wide uppercase">{{ $mode === 'edit' ? 'Edit Akun Siswa' : 'Tambah Akun Siswa' }}</h1>
      <p class="text-gray-500 text-xs font-semibold mt-0.5">
        {{ $mode === 'edit' ? 'Perbarui data & ekskul ' . $profile->nama_lengkap : 'Isi data akun & profil siswa baru' }}
      </p>
    </div>
  </div>

  <form method="POST"
        action="{{ $mode === 'edit' ? route('tu.siswa.update', $siswa) : route('tu.siswa.store') }}"
        enctype="multipart/form-data" class="space-y-5" @submit="siapkanSubmit">
    @csrf
    @if ($mode === 'edit')
      @method('PUT')
    @endif

    {{-- ============ FOTO ============ --}}
    <div class="bg-white border border-gray-100 rounded-2xl p-5 shadow-2xs flex items-center gap-4">
      <div class="w-16 h-16 rounded-full bg-blue-50 text-[#1d63ed] flex items-center justify-center overflow-hidden shrink-0 border-2 border-blue-100">
        <template x-if="fotoPreview">
          <img :src="fotoPreview" class="w-full h-full object-cover">
        </template>
        <template x-if="!fotoPreview">
          <i class="fa-solid fa-user text-xl"></i>
        </template>
      </div>
      <div class="flex-1">
        <label class="text-xs font-bold text-gray-800">Foto Profil</label>
        <p class="text-[11px] text-gray-400 mt-0.5">Opsional. JPG/PNG, maks 3MB. Foto ini juga dipakai untuk verifikasi wajah saat absen.</p>
        <input type="file" name="foto" accept="image/*" @change="pilihFoto" class="mt-2 text-[11px] file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-blue-50 file:text-[#1d63ed] file:text-xs file:font-bold cursor-pointer">
        <x-input-error :messages="$errors->get('foto')" class="mt-1" />
      </div>
      @if ($mode === 'edit' && $profile->foto)
        <img src="{{ asset('storage/' . $profile->foto) }}" x-show="!fotoPreview" class="w-12 h-12 rounded-full object-cover border-2 border-gray-100 shrink-0">
      @endif
    </div>

    {{-- ============ DATA AKUN ============ --}}
    <div class="bg-white border border-gray-100 rounded-2xl p-5 shadow-2xs space-y-4">
      <div class="flex items-center gap-2 text-gray-800 font-bold text-sm">
        <div class="w-7 h-7 bg-blue-50 text-[#1d63ed] rounded-lg flex items-center justify-center">
          <i class="fa-solid fa-user-lock text-xs"></i>
        </div>
        <h3>Data Akun</h3>
      </div>

      <div class="grid sm:grid-cols-2 gap-4">
        <div>
          <x-input-label for="email" value="Email (untuk login)" class="text-xs font-bold text-gray-600" />
          <x-text-input id="email" name="email" type="email" class="mt-1 block w-full text-sm" value="{{ old('email', $siswa->email ?? '') }}" required />
          <x-input-error :messages="$errors->get('email')" class="mt-1" />
        </div>
        <div></div>
        <div>
          <x-input-label for="password" :value="$mode === 'edit' ? 'Password Baru (opsional)' : 'Password'" class="text-xs font-bold text-gray-600" />
          @if ($mode === 'edit')
            <x-text-input id="password" name="password" type="password" class="mt-1 block w-full text-sm" placeholder="Kosongkan jika tidak diganti" />
          @else
            <x-text-input id="password" name="password" type="password" class="mt-1 block w-full text-sm" placeholder="Minimal 8 karakter" required />
          @endif
          <x-input-error :messages="$errors->get('password')" class="mt-1" />
        </div>
        <div>
          <x-input-label for="password_confirmation" value="Konfirmasi Password" class="text-xs font-bold text-gray-600" />
          @if ($mode === 'edit')
            <x-text-input id="password_confirmation" name="password_confirmation" type="password" class="mt-1 block w-full text-sm" />
          @else
            <x-text-input id="password_confirmation" name="password_confirmation" type="password" class="mt-1 block w-full text-sm" required />
          @endif
        </div>
      </div>
    </div>

    {{-- ============ DATA PRIBADI ============ --}}
    <div class="bg-white border border-gray-100 rounded-2xl p-5 shadow-2xs space-y-4">
      <div class="flex items-center gap-2 text-gray-800 font-bold text-sm">
        <div class="w-7 h-7 bg-blue-50 text-[#1d63ed] rounded-lg flex items-center justify-center">
          <i class="fa-solid fa-id-card text-xs"></i>
        </div>
        <h3>Data Pribadi</h3>
      </div>

      <div class="grid sm:grid-cols-2 gap-4">
        <div class="sm:col-span-2">
          <x-input-label for="nama_lengkap" value="Nama Lengkap" class="text-xs font-bold text-gray-600" />
          <x-text-input id="nama_lengkap" name="nama_lengkap" type="text" class="mt-1 block w-full text-sm" value="{{ old('nama_lengkap', $profile->nama_lengkap ?? '') }}" required />
          <x-input-error :messages="$errors->get('nama_lengkap')" class="mt-1" />
        </div>

        <div>
          <x-input-label for="kelas" value="Kelas" class="text-xs font-bold text-gray-600" />
          <x-text-input id="kelas" name="kelas" type="text" placeholder="contoh: 10-A" class="mt-1 block w-full text-sm" value="{{ old('kelas', $profile->kelas ?? '') }}" required />
          <x-input-error :messages="$errors->get('kelas')" class="mt-1" />
        </div>

        <div>
          <x-input-label for="status" value="Status Keaktifan" class="text-xs font-bold text-gray-600" />
          <select id="status" name="status" class="mt-1 block w-full text-sm border-gray-300 focus:border-blue-500 focus:ring-blue-500 rounded-md shadow-sm">
            <option value="aktif" @selected(old('status', $profile->status ?? 'aktif') === 'aktif')>Aktif</option>
            <option value="nonaktif" @selected(old('status', $profile->status ?? '') === 'nonaktif')>Nonaktif</option>
          </select>
          <x-input-error :messages="$errors->get('status')" class="mt-1" />
        </div>

        <div>
          <x-input-label for="nip" value="NIP" class="text-xs font-bold text-gray-600" />
          <x-text-input id="nip" name="nip" type="text" class="mt-1 block w-full text-sm" value="{{ old('nip', $profile->nip ?? '') }}" />
          <x-input-error :messages="$errors->get('nip')" class="mt-1" />
        </div>

        <div>
          <x-input-label for="nik" value="NIK" class="text-xs font-bold text-gray-600" />
          <x-text-input id="nik" name="nik" type="text" class="mt-1 block w-full text-sm" value="{{ old('nik', $profile->nik ?? '') }}" />
          <x-input-error :messages="$errors->get('nik')" class="mt-1" />
        </div>

        <div>
          <x-input-label for="jenis_kelamin" value="Jenis Kelamin" class="text-xs font-bold text-gray-600" />
          <select id="jenis_kelamin" name="jenis_kelamin" class="mt-1 block w-full text-sm border-gray-300 focus:border-blue-500 focus:ring-blue-500 rounded-md shadow-sm" required>
            <option value="" disabled @selected(old('jenis_kelamin', $profile->jenis_kelamin ?? '') === '')>Pilih</option>
            <option value="L" @selected(old('jenis_kelamin', $profile->jenis_kelamin ?? '') === 'L')>Laki-laki</option>
            <option value="P" @selected(old('jenis_kelamin', $profile->jenis_kelamin ?? '') === 'P')>Perempuan</option>
          </select>
          <x-input-error :messages="$errors->get('jenis_kelamin')" class="mt-1" />
        </div>

        <div>
          <x-input-label for="tanggal_bergabung" value="Tanggal Bergabung" class="text-xs font-bold text-gray-600" />
          <x-text-input id="tanggal_bergabung" name="tanggal_bergabung" type="date" class="mt-1 block w-full text-sm" value="{{ old('tanggal_bergabung', optional($profile->tanggal_bergabung ?? null)->format('Y-m-d')) }}" />
          <x-input-error :messages="$errors->get('tanggal_bergabung')" class="mt-1" />
          <p class="text-[10px] text-gray-400 mt-1">Menentukan angkatan siswa untuk leaderboard.</p>
        </div>

        <div>
          <x-input-label for="tempat_lahir" value="Tempat Lahir" class="text-xs font-bold text-gray-600" />
          <x-text-input id="tempat_lahir" name="tempat_lahir" type="text" class="mt-1 block w-full text-sm" value="{{ old('tempat_lahir', $profile->tempat_lahir ?? '') }}" />
          <x-input-error :messages="$errors->get('tempat_lahir')" class="mt-1" />
        </div>

        <div>
          <x-input-label for="tanggal_lahir" value="Tanggal Lahir" class="text-xs font-bold text-gray-600" />
          <x-text-input id="tanggal_lahir" name="tanggal_lahir" type="date" class="mt-1 block w-full text-sm" value="{{ old('tanggal_lahir', optional($profile->tanggal_lahir ?? null)->format('Y-m-d')) }}" />
          <x-input-error :messages="$errors->get('tanggal_lahir')" class="mt-1" />
        </div>
      </div>
    </div>

    {{-- ============ EKSKUL & ORGANISASI ============ --}}
    <div class="bg-white border border-gray-100 rounded-2xl p-5 shadow-2xs space-y-4">
      <div class="flex items-center justify-between">
        <div class="flex items-center gap-2 text-gray-800 font-bold text-sm">
          <div class="w-7 h-7 bg-blue-50 text-[#1d63ed] rounded-lg flex items-center justify-center">
            <i class="fa-solid fa-people-group text-xs"></i>
          </div>
          <h3>Ekskul & Organisasi</h3>
        </div>
        <button type="button" @click="tambahEkskul()" class="text-[11px] font-bold text-blue-600 hover:text-blue-700 transition cursor-pointer flex items-center gap-1">
          <i class="fa-solid fa-plus text-[10px]"></i> Tambah
        </button>
      </div>

      <template x-if="ekskul.length === 0">
        <p class="text-xs text-gray-400 text-center py-3">Belum ada ekskul. Klik "Tambah" untuk menambahkan.</p>
      </template>

      <div class="space-y-3">
        <template x-for="(e, i) in ekskul" :key="e._key">
          <div class="border border-gray-100 rounded-xl p-3.5 relative">
            <button type="button" @click="hapusEkskul(i)" class="absolute top-2.5 right-2.5 w-6 h-6 rounded-lg bg-red-50 text-red-500 flex items-center justify-center hover:bg-red-100 transition cursor-pointer">
              <i class="fa-solid fa-xmark text-xs"></i>
            </button>

            <input type="hidden" :name="`ekskul[${i}][id]`" x-model="e.id">

            <div class="grid sm:grid-cols-2 gap-3 pr-8">
              <div>
                <label class="text-[10px] font-bold text-gray-500">Nama Ekskul/Organisasi</label>
                <input type="text" :name="`ekskul[${i}][nama]`" x-model="e.nama" placeholder="contoh: OSIS, Pramuka, Futsal"
                       class="mt-1 block w-full text-xs rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
              </div>
              <div>
                <label class="text-[10px] font-bold text-gray-500">Jabatan</label>
                <input type="text" :name="`ekskul[${i}][jabatan]`" x-model="e.jabatan" placeholder="contoh: Anggota, Ketua"
                       class="mt-1 block w-full text-xs rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
              </div>
              <div>
                <label class="text-[10px] font-bold text-gray-500">Sejak Tahun</label>
                <input type="number" :name="`ekskul[${i}][sejak_tahun]`" x-model="e.sejak_tahun" min="2000" max="2100"
                       class="mt-1 block w-full text-xs rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
              </div>
              <div>
                <label class="text-[10px] font-bold text-gray-500">Status</label>
                <select :name="`ekskul[${i}][status]`" x-model="e.status" class="mt-1 block w-full text-xs rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
                  <option value="aktif">Aktif</option>
                  <option value="nonaktif">Nonaktif</option>
                </select>
              </div>
              <div>
                <label class="text-[10px] font-bold text-gray-500">Warna Ikon</label>
                <select :name="`ekskul[${i}][warna]`" x-model="e.warna" class="mt-1 block w-full text-xs rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
                  <option value="blue">Biru</option>
                  <option value="amber">Amber</option>
                  <option value="emerald">Hijau</option>
                </select>
              </div>
              <div>
                <label class="text-[10px] font-bold text-gray-500">Ikon (Font Awesome)</label>
                <input type="text" :name="`ekskul[${i}][icon]`" x-model="e.icon" placeholder="fa-solid fa-people-group"
                       class="mt-1 block w-full text-xs rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
              </div>
            </div>
          </div>
        </template>
      </div>
    </div>

    <div class="flex items-center gap-3 pb-6">
      <button type="submit" class="flex-1 sm:flex-none bg-blue-600 hover:bg-blue-700 transition text-white text-xs font-bold px-6 py-3 rounded-xl shadow-md cursor-pointer">
        <i class="fa-solid fa-check mr-1"></i> {{ $mode === 'edit' ? 'Simpan Perubahan' : 'Buat Akun Siswa' }}
      </button>
      <a href="{{ route('tu.siswa.index') }}" class="flex-1 sm:flex-none text-center bg-gray-100 hover:bg-gray-200 transition text-gray-700 text-xs font-bold px-6 py-3 rounded-xl cursor-pointer">
        Batal
      </a>
    </div>
  </form>
</div>

@push('scripts')
<script>
  function siswaForm(ekskulAwal) {
    return {
      fotoPreview: null,
      ekskul: (ekskulAwal || []).map((e, i) => ({ ...e, _key: 'awal-' + i })),
      _counter: 0,

      pilihFoto(e) {
        const file = e.target.files[0];
        if (!file) { this.fotoPreview = null; return; }
        this.fotoPreview = URL.createObjectURL(file);
      },

      tambahEkskul() {
        this._counter++;
        this.ekskul.push({
          id: '', nama: '', jabatan: 'Anggota', sejak_tahun: new Date().getFullYear(),
          status: 'aktif', warna: 'blue', icon: 'fa-solid fa-people-group',
          _key: 'baru-' + this._counter,
        });
      },

      hapusEkskul(i) {
        this.ekskul.splice(i, 1);
      },

      siapkanSubmit() {
        // no-op — hidden index re-render otomatis dari x-for, biarin form submit normal
      },
    };
  }
</script>
@endpush
