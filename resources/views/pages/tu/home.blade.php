@extends('layouts.tu')

@section('title', 'Beranda TU - SMK Kosgoro')

@php
  $kartuStat = [
    ['label' => 'Total Siswa', 'nilai' => $totalSiswa, 'icon' => 'fa-solid fa-user-graduate', 'bg' => 'bg-blue-50', 'txt' => 'text-[#1d63ed]'],
    ['label' => 'Siswa Aktif', 'nilai' => $totalAktif, 'icon' => 'fa-solid fa-circle-check', 'bg' => 'bg-green-50', 'txt' => 'text-[#0e7537]'],
    ['label' => 'Nonaktif', 'nilai' => $totalNonaktif, 'icon' => 'fa-solid fa-circle-xmark', 'bg' => 'bg-red-50', 'txt' => 'text-red-500'],
    ['label' => 'Hadir Hari Ini', 'nilai' => $hadirHariIni, 'icon' => 'fa-solid fa-fingerprint', 'bg' => 'bg-amber-50', 'txt' => 'text-amber-600'],
  ];
@endphp

{{-- ===================== MOBILE ===================== --}}
@section('mobile-content')
  <div class="p-5 space-y-5">

    <div>
      <p class="text-xs text-gray-400 font-semibold">Selamat datang,</p>
      <h1 class="text-xl font-extrabold text-gray-900 tracking-tight">{{ auth()->user()->name }}</h1>
    </div>

    <div class="grid grid-cols-2 gap-3">
      @foreach ($kartuStat as $s)
        <div class="bg-white border border-gray-100 rounded-2xl p-4 shadow-sm">
          <div class="w-9 h-9 {{ $s['bg'] }} {{ $s['txt'] }} rounded-lg flex items-center justify-center mb-2">
            <i class="{{ $s['icon'] }} text-sm"></i>
          </div>
          <div class="text-xl font-black text-gray-800">{{ $s['nilai'] }}</div>
          <div class="text-[10px] text-gray-400 font-semibold mt-0.5">{{ $s['label'] }}</div>
        </div>
      @endforeach
    </div>

    <a href="{{ route('tu.siswa.create') }}" class="w-full bg-blue-600 hover:bg-blue-700 transition rounded-2xl p-5 flex items-center gap-4 text-left shadow-md cursor-pointer">
      <div class="w-12 h-12 bg-white/15 rounded-2xl flex items-center justify-center shrink-0">
        <i class="fa-solid fa-user-plus text-xl text-white"></i>
      </div>
      <div class="flex-1">
        <div class="text-white font-bold text-sm leading-tight">Tambah Akun Siswa</div>
        <div class="text-blue-100 text-[11px] font-medium mt-0.5">Buat akun & data siswa baru</div>
      </div>
      <i class="fa-solid fa-chevron-right text-white/70 text-sm"></i>
    </a>

    <a href="{{ route('tu.leaderboard') }}" class="w-full bg-white border border-gray-100 rounded-2xl p-4 flex items-center gap-4 text-left shadow-sm hover:bg-gray-50 transition cursor-pointer">
      <div class="w-12 h-12 bg-amber-50 text-amber-500 rounded-xl flex items-center justify-center shrink-0">
        <i class="fa-solid fa-trophy text-xl"></i>
      </div>
      <div class="flex-1">
        <div class="text-sm font-bold text-gray-800">Leaderboard Per Angkatan</div>
        <div class="text-[11px] text-gray-400 font-medium mt-0.5">Lihat peringkat streak absen siswa</div>
      </div>
      <i class="fa-solid fa-chevron-right text-gray-300 text-sm"></i>
    </a>

    <div class="space-y-3">
      <div class="flex items-center justify-between">
        <h3 class="text-sm font-bold text-gray-800">Siswa Terbaru</h3>
        <a href="{{ route('tu.siswa.index') }}" class="text-[11px] font-bold text-blue-600 cursor-pointer">Lihat semua</a>
      </div>
      <div class="bg-white border border-gray-100 rounded-2xl divide-y divide-gray-100 overflow-hidden shadow-2xs">
        @forelse ($siswaTerbaru as $u)
          <a href="{{ route('tu.siswa.edit', $u) }}" class="p-3.5 flex items-center gap-3 hover:bg-gray-50 transition cursor-pointer">
            <div class="w-9 h-9 rounded-full bg-blue-50 text-blue-600 flex items-center justify-center text-[10px] font-bold overflow-hidden shrink-0">
              @if ($u->studentProfile->foto)
                <img src="{{ asset('storage/' . $u->studentProfile->foto) }}" class="w-full h-full object-cover" alt="">
              @else
                {{ $u->studentProfile->inisial }}
              @endif
            </div>
            <div class="flex-1 min-w-0">
              <div class="text-xs font-bold text-gray-800 truncate">{{ $u->studentProfile->nama_lengkap }}</div>
              <div class="text-[10px] text-gray-400">{{ $u->studentProfile->kelas }}</div>
            </div>
            <i class="fa-solid fa-chevron-right text-gray-300 text-xs"></i>
          </a>
        @empty
          <div class="p-4 text-xs text-gray-400 text-center">Belum ada data siswa.</div>
        @endforelse
      </div>
    </div>

  </div>
@endsection

{{-- ===================== DESKTOP ===================== --}}
@section('desktop-content')
  <div class="mb-2">
    <h1 class="text-blue-900 font-black text-2xl tracking-wide uppercase">Beranda TU</h1>
    <p class="text-gray-500 text-xs font-semibold mt-0.5">Selamat datang, {{ auth()->user()->name }}</p>
  </div>

  <div class="grid grid-cols-4 gap-4 mt-6">
    @foreach ($kartuStat as $s)
      <div class="bg-white border border-gray-100 rounded-2xl p-5 shadow-sm">
        <div class="w-10 h-10 {{ $s['bg'] }} {{ $s['txt'] }} rounded-lg flex items-center justify-center mb-3">
          <i class="{{ $s['icon'] }} text-base"></i>
        </div>
        <div class="text-2xl font-black text-gray-800">{{ $s['nilai'] }}</div>
        <div class="text-xs text-gray-400 font-semibold mt-0.5">{{ $s['label'] }}</div>
      </div>
    @endforeach
  </div>

  <div class="grid grid-cols-3 gap-6 items-start mt-6">

    <div class="col-span-2 space-y-3">
      <div class="flex items-center justify-between">
        <h3 class="text-sm font-bold text-gray-800">Siswa Terbaru</h3>
        <a href="{{ route('tu.siswa.index') }}" class="text-xs font-bold text-blue-600 cursor-pointer">Lihat semua</a>
      </div>
      <div class="bg-white border border-gray-100 rounded-2xl divide-y divide-gray-100 overflow-hidden shadow-2xs">
        @forelse ($siswaTerbaru as $u)
          <a href="{{ route('tu.siswa.edit', $u) }}" class="p-3.5 flex items-center gap-3 hover:bg-gray-50 transition cursor-pointer">
            <div class="w-9 h-9 rounded-full bg-blue-50 text-blue-600 flex items-center justify-center text-[10px] font-bold overflow-hidden shrink-0">
              @if ($u->studentProfile->foto)
                <img src="{{ asset('storage/' . $u->studentProfile->foto) }}" class="w-full h-full object-cover" alt="">
              @else
                {{ $u->studentProfile->inisial }}
              @endif
            </div>
            <div class="flex-1 min-w-0">
              <div class="text-xs font-bold text-gray-800 truncate">{{ $u->studentProfile->nama_lengkap }}</div>
              <div class="text-[10px] text-gray-400">{{ $u->studentProfile->kelas }} &middot; {{ $u->email }}</div>
            </div>
            <i class="fa-solid fa-pen text-gray-300 text-xs"></i>
          </a>
        @empty
          <div class="p-4 text-xs text-gray-400 text-center">Belum ada data siswa.</div>
        @endforelse
      </div>
    </div>

    <div class="col-span-1 space-y-4">
      <a href="{{ route('tu.siswa.create') }}" class="w-full bg-blue-600 hover:bg-blue-700 transition rounded-2xl p-5 flex items-center gap-4 text-left shadow-md cursor-pointer block">
        <div class="w-12 h-12 bg-white/15 rounded-2xl flex items-center justify-center shrink-0">
          <i class="fa-solid fa-user-plus text-xl text-white"></i>
        </div>
        <div>
          <div class="text-white font-bold text-sm leading-tight">Tambah Akun Siswa</div>
          <div class="text-blue-100 text-[11px] font-medium mt-0.5">Buat akun & data baru</div>
        </div>
      </a>

      <a href="{{ route('tu.leaderboard') }}" class="w-full bg-white border border-gray-100 rounded-2xl p-4 flex items-center gap-4 text-left shadow-sm hover:bg-gray-50 transition cursor-pointer block">
        <div class="w-11 h-11 bg-amber-50 text-amber-500 rounded-xl flex items-center justify-center shrink-0">
          <i class="fa-solid fa-trophy text-lg"></i>
        </div>
        <div class="flex-1">
          <div class="text-xs font-bold text-gray-800">Leaderboard</div>
          <div class="text-[10px] text-gray-400 font-medium mt-0.5">Peringkat per angkatan</div>
        </div>
      </a>
    </div>

  </div>
@endsection
