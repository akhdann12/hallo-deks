@extends('layouts.tu')

@section('title', 'Data Siswa - SMK Kosgoro')

@push('scripts')
<script>
  function konfirmasiHapus() {
    return {
      open: false,
      formTarget: null,
      minta(form) {
        this.formTarget = form;
        this.open = true;
      },
      batal() {
        this.open = false;
        this.formTarget = null;
      },
      lanjut() {
        if (this.formTarget) this.formTarget.submit();
      },
    };
  }
</script>
@endpush

{{-- ===================== MOBILE ===================== --}}
@section('mobile-content')
  <div class="p-5 space-y-5" x-data="konfirmasiHapus()">
    <div class="flex items-center justify-between">
      <div>
        <h1 class="text-blue-900 font-black text-2xl tracking-wide uppercase">Data Siswa</h1>
        <p class="text-gray-500 text-xs font-semibold mt-0.5">{{ $siswa->total() }} akun siswa terdaftar</p>
      </div>
    </div>

    <a href="{{ route('tu.siswa.create') }}" class="w-full bg-blue-600 hover:bg-blue-700 transition rounded-2xl py-3 flex items-center justify-center gap-2 text-white text-xs font-bold shadow-md cursor-pointer">
      <i class="fa-solid fa-user-plus"></i> Tambah Akun Siswa
    </a>

    <form method="GET" class="flex items-center gap-2">
      <div class="flex-1 relative">
        <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-300 text-xs"></i>
        <input type="text" name="q" value="{{ $q }}" placeholder="Cari nama, NIP, kelas..."
               class="w-full bg-white border border-gray-100 rounded-xl pl-9 pr-3 py-2.5 text-xs font-semibold placeholder:text-gray-300 focus:outline-none focus:ring-2 focus:ring-blue-100">
      </div>
      <select name="kelas" onchange="this.form.submit()" class="bg-white border border-gray-100 rounded-xl px-2.5 py-2.5 text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-blue-100">
        <option value="">Semua Kelas</option>
        @foreach ($daftarKelas as $k)
          <option value="{{ $k }}" @selected($kelasTerpilih === $k)>{{ $k }}</option>
        @endforeach
      </select>
    </form>

    <div class="bg-white border border-gray-100 rounded-2xl divide-y divide-gray-100 overflow-hidden shadow-2xs">
      @forelse ($siswa as $u)
        @include('pages.tu.siswa._baris-siswa', ['u' => $u])
      @empty
        <div class="p-6 text-xs text-gray-400 text-center">Tidak ada siswa yang cocok.</div>
      @endforelse
    </div>

    <div class="pt-2">{{ $siswa->links() }}</div>

    @include('pages.tu.siswa._modal-hapus')
  </div>
@endsection

{{-- ===================== DESKTOP ===================== --}}
@section('desktop-content')
  <div x-data="konfirmasiHapus()">
    <div class="flex items-center justify-between mb-2">
      <div>
        <h1 class="text-blue-900 font-black text-2xl tracking-wide uppercase">Data Siswa</h1>
        <p class="text-gray-500 text-xs font-semibold mt-0.5">{{ $siswa->total() }} akun siswa terdaftar</p>
      </div>
      <a href="{{ route('tu.siswa.create') }}" class="bg-blue-600 hover:bg-blue-700 transition rounded-xl px-4 py-2.5 flex items-center gap-2 text-white text-xs font-bold shadow-sm cursor-pointer">
        <i class="fa-solid fa-user-plus"></i> Tambah Akun Siswa
      </a>
    </div>

    <form method="GET" class="flex items-center gap-2 mt-6 max-w-lg">
      <div class="flex-1 relative">
        <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-300 text-xs"></i>
        <input type="text" name="q" value="{{ $q }}" placeholder="Cari nama, NIP, kelas..."
               class="w-full bg-white border border-gray-100 rounded-xl pl-9 pr-3 py-2.5 text-xs font-semibold placeholder:text-gray-300 focus:outline-none focus:ring-2 focus:ring-blue-100">
      </div>
      <select name="kelas" onchange="this.form.submit()" class="bg-white border border-gray-100 rounded-xl px-3 py-2.5 text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-blue-100">
        <option value="">Semua Kelas</option>
        @foreach ($daftarKelas as $k)
          <option value="{{ $k }}" @selected($kelasTerpilih === $k)>{{ $k }}</option>
        @endforeach
      </select>
      <button type="submit" class="bg-gray-800 hover:bg-gray-900 transition rounded-xl px-4 py-2.5 text-white text-xs font-bold cursor-pointer">Cari</button>
    </form>

    <div class="bg-white border border-gray-100 rounded-2xl divide-y divide-gray-100 overflow-hidden shadow-2xs mt-6">
      @forelse ($siswa as $u)
        @include('pages.tu.siswa._baris-siswa', ['u' => $u])
      @empty
        <div class="p-6 text-xs text-gray-400 text-center">Tidak ada siswa yang cocok.</div>
      @endforelse
    </div>

    <div class="mt-4">{{ $siswa->links() }}</div>

    @include('pages.tu.siswa._modal-hapus')
  </div>
@endsection
