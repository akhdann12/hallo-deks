@extends('layouts.siswa')

@section('title', 'Beranda - SMK Kosgoro')

{{-- ===================== MOBILE ===================== --}}
@section('mobile-content')
  <div class="p-5 space-y-5">

    <div>
      <p class="text-xs text-gray-400 font-semibold">{{ $sapaan }},</p>
      <h1 class="text-xl font-extrabold text-gray-900 tracking-tight">
        {{ $profile->nama_lengkap ?? $user->name }}
      </h1>
    </div>

    {{-- Streak Hero --}}
    <div class="bg-gradient-to-br from-orange-500 via-orange-500 to-amber-400 rounded-3xl p-5 text-white relative overflow-hidden shadow-md">
      <div class="flex items-center justify-between relative z-10">
        <div>
          <div class="text-[10px] font-bold text-orange-50/90 uppercase tracking-wider">Streak Beruntun</div>
          <div class="flex items-baseline gap-1.5 mt-1">
            <span class="text-4xl font-black tracking-tight">{{ $streak }}</span>
            <span class="text-sm font-bold text-orange-50">hari</span>
          </div>
          <p class="text-[11px] text-orange-50/90 font-medium mt-1">
            @if ($absenHariIni && $absenHariIni->jam_masuk)
              Mantap, kamu sudah absen hari ini 🔥
            @else
              Absen hari ini biar streak-nya lanjut 🔥
            @endif
          </p>
        </div>
        <div class="flame text-5xl drop-shadow-lg">
          <i class="fa-solid fa-fire text-white/90"></i>
        </div>
      </div>
    </div>

    {{-- Status Absen --}}
    <div class="bg-white border border-gray-100 rounded-2xl p-4 flex items-center justify-between shadow-sm">
      <div class="flex items-center gap-3">
        <div class="w-1.5 h-11 {{ $absenHariIni && $absenHariIni->jam_masuk ? 'bg-green-500' : 'bg-red-500' }} rounded-full shrink-0"></div>
        <div>
          <div class="text-[9px] font-bold text-gray-400 tracking-wider">STATUS HARI INI</div>
          <div class="text-lg font-bold {{ $absenHariIni && $absenHariIni->jam_masuk ? 'text-green-600' : 'text-red-600' }} mt-0.5 tracking-tight">
            {{ $absenHariIni && $absenHariIni->jam_masuk ? 'Sudah Absen' : 'Belum Absen' }}
          </div>
        </div>
      </div>
      <span class="text-[10px] font-bold text-gray-400">{{ now('Asia/Jakarta')->translatedFormat('D, d M') }}</span>
    </div>

    {{-- Scan CTA --}}
    <a href="{{ route('siswa.absen') }}" class="w-full bg-blue-600 hover:bg-blue-700 transition rounded-2xl p-5 flex items-center gap-4 text-left shadow-md cursor-pointer relative overflow-hidden">
      <div class="absolute inset-0 scan-ring opacity-20 pointer-events-none"></div>
      <div class="w-14 h-14 bg-white/15 rounded-2xl flex items-center justify-center shrink-0 relative">
        <i class="fa-solid fa-qrcode text-2xl text-white"></i>
      </div>
      <div class="relative">
        <div class="text-white font-bold text-base leading-tight">Scan QR / Barcode</div>
        <div class="text-blue-100 text-[11px] font-medium mt-0.5">Absen harian & bayar makanan kantin</div>
      </div>
      <i class="fa-solid fa-chevron-right text-white/70 ml-auto text-sm relative"></i>
    </a>

    {{-- Leaderboard --}}
    <a href="{{ route('siswa.leaderboard') }}" class="w-full bg-white border border-gray-100 rounded-2xl p-4 flex items-center gap-4 text-left shadow-sm hover:bg-gray-50 transition cursor-pointer">
      <div class="w-12 h-12 bg-amber-50 text-amber-500 rounded-xl flex items-center justify-center shrink-0">
        <i class="fa-solid fa-trophy text-xl"></i>
      </div>
      <div class="flex-1">
        <div class="text-sm font-bold text-gray-800">Peringkat Kamu</div>
        <div class="text-[11px] text-gray-400 font-medium mt-0.5">Lihat posisimu di leaderboard streak</div>
      </div>
      <div class="flex items-center gap-2 shrink-0">
        <span class="bg-amber-50 text-amber-600 text-xs font-extrabold px-2.5 py-1 rounded-lg">#{{ $peringkat }}</span>
        <i class="fa-solid fa-chevron-right text-gray-300 text-sm"></i>
      </div>
    </a>

  </div>
@endsection

{{-- ===================== DESKTOP ===================== --}}
@section('desktop-content')
  <div class="mb-2">
    <h1 class="text-blue-900 font-black text-2xl tracking-wide uppercase">Beranda</h1>
    <p class="text-gray-500 text-xs font-semibold mt-0.5">{{ $sapaan }}, {{ $profile->nama_lengkap ?? $user->name }}</p>
  </div>

  <div class="grid grid-cols-3 gap-6 items-start mt-6">

    <div class="col-span-2 space-y-6">

      {{-- Streak Hero --}}
      <div class="bg-gradient-to-br from-orange-500 via-orange-500 to-amber-400 rounded-3xl p-6 text-white relative overflow-hidden shadow-md">
        <div class="absolute -top-6 -right-6 w-28 h-28 border-4 border-white/15 rounded-full pointer-events-none"></div>
        <div class="absolute -top-2 -right-2 w-24 h-24 border-2 border-white/10 rounded-full pointer-events-none"></div>

        <div class="flex items-center justify-between relative z-10">
          <div>
            <div class="text-[10px] font-bold text-orange-50/90 uppercase tracking-wider">Streak Beruntun</div>
            <div class="flex items-baseline gap-1.5 mt-1">
              <span class="text-5xl font-black tracking-tight">{{ $streak }}</span>
              <span class="text-base font-bold text-orange-50">hari</span>
            </div>
            <p class="text-xs text-orange-50/90 font-medium mt-2">
              @if ($absenHariIni && $absenHariIni->jam_masuk)
                Mantap, kamu sudah absen hari ini 🔥
              @else
                Absen hari ini biar streak-nya lanjut 🔥
              @endif
            </p>
          </div>
          <div class="flame text-6xl drop-shadow-lg">
            <i class="fa-solid fa-fire text-white/90"></i>
          </div>
        </div>
      </div>

      {{-- Status Absen --}}
      <div class="bg-white border border-gray-100 rounded-2xl p-5 flex items-center justify-between shadow-sm">
        <div class="flex items-center gap-3">
          <div class="w-1.5 h-11 {{ $absenHariIni && $absenHariIni->jam_masuk ? 'bg-green-500' : 'bg-red-500' }} rounded-full shrink-0"></div>
          <div>
            <div class="text-[9px] font-bold text-gray-400 tracking-wider">STATUS HARI INI</div>
            <div class="text-lg font-bold {{ $absenHariIni && $absenHariIni->jam_masuk ? 'text-green-600' : 'text-red-600' }} mt-0.5 tracking-tight">
              {{ $absenHariIni && $absenHariIni->jam_masuk ? 'Sudah Absen' : 'Belum Absen' }}
            </div>
          </div>
        </div>
        <span class="text-xs font-bold text-gray-400">{{ now('Asia/Jakarta')->translatedFormat('l, d F Y') }}</span>
      </div>

    </div>

    <div class="col-span-1 space-y-5">
      <h3 class="text-sm font-bold text-gray-800">Aksi Cepat</h3>

      <a href="{{ route('siswa.absen') }}" class="w-full bg-blue-600 hover:bg-blue-700 transition rounded-2xl p-5 flex items-center gap-4 text-left shadow-md cursor-pointer relative overflow-hidden block">
        <div class="absolute inset-0 scan-ring opacity-20 pointer-events-none"></div>
        <div class="w-12 h-12 bg-white/15 rounded-2xl flex items-center justify-center shrink-0 relative">
          <i class="fa-solid fa-qrcode text-xl text-white"></i>
        </div>
        <div class="relative">
          <div class="text-white font-bold text-sm leading-tight">Scan QR / Barcode</div>
          <div class="text-blue-100 text-[10px] font-medium mt-0.5">Absen & bayar kantin</div>
        </div>
      </a>

      <a href="{{ route('siswa.leaderboard') }}" class="w-full bg-white border border-gray-100 rounded-2xl p-4 flex items-center gap-4 text-left shadow-sm hover:bg-gray-50 transition cursor-pointer block">
        <div class="w-11 h-11 bg-amber-50 text-amber-500 rounded-xl flex items-center justify-center shrink-0">
          <i class="fa-solid fa-trophy text-lg"></i>
        </div>
        <div class="flex-1">
          <div class="text-xs font-bold text-gray-800">Peringkat Kamu</div>
          <div class="text-[10px] text-gray-400 font-medium mt-0.5">Lihat leaderboard streak</div>
        </div>
        <span class="bg-amber-50 text-amber-600 text-[11px] font-extrabold px-2.5 py-1 rounded-lg shrink-0">#{{ $peringkat }}</span>
      </a>
    </div>

  </div>
@endsection
