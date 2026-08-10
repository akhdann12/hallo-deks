{{-- resources/views/partials/topbar.blade.php --}}
<header class="flex items-center justify-between px-5 py-4 border-b border-gray-100 bg-white z-50 shrink-0 relative">
  <div class="flex items-center gap-3">
    <button class="md:hidden text-gray-700 hover:text-blue-600 transition">
      <i class="fa-solid fa-bars text-xl"></i>
    </button>
    <div class="flex items-center gap-2">
      <div class="w-9 h-9 bg-blue-600 rounded-full flex items-center justify-center text-white shadow-sm">
        <i class="fa-solid fa-graduation-cap text-sm"></i>
      </div>
      <div>
        <div class="text-xs font-bold leading-tight tracking-wide">
          <span class="text-blue-600">SMK</span> <span class="text-amber-500">KOSGORO</span>
        </div>
        <div class="text-[8px] text-gray-400 font-semibold tracking-wider">Sekolah Berwawasan Kebangsaan</div>
      </div>
    </div>
  </div>

  <div class="flex items-center gap-2">

    {{-- ============ NOTIFIKASI ============ --}}
    <div x-data="{ open: false, unread: localStorage.getItem('smk_notif_read') !== 'true' }" class="relative">
      <button @click="open = !open; unread = false; localStorage.setItem('smk_notif_read', 'true')"
              class="relative p-2 text-gray-500 hover:bg-gray-50 rounded-full transition cursor-pointer">
        <i class="fa-regular fa-bell text-xl"></i>
        <span x-show="unread" x-cloak class="absolute top-2 right-2.5 w-2 h-2 bg-red-500 rounded-full"></span>
      </button>

      <div x-show="open" x-cloak @click.outside="open = false"
           x-transition.opacity.duration.150ms
           class="absolute right-0 mt-2 w-80 max-w-[90vw] bg-white border border-gray-100 rounded-2xl shadow-lg overflow-hidden z-[60]"
           style="display:none">
        <div class="px-4 py-3 border-b border-gray-100 flex items-center justify-between">
          <span class="text-sm font-bold text-gray-800">Notifikasi</span>
        </div>

        <div class="max-h-80 overflow-y-auto divide-y divide-gray-50">
          {{-- TODO: ganti jadi @foreach($notifikasis as $n) kalau nanti udah ada tabel notifications --}}
          <a href="#" class="flex items-start gap-3 px-4 py-3 hover:bg-gray-50 transition cursor-pointer">
            <div class="w-8 h-8 bg-blue-50 text-blue-600 rounded-lg flex items-center justify-center shrink-0">
              <i class="fa-solid fa-fingerprint text-xs"></i>
            </div>
            <div class="flex-1 min-w-0">
              <p class="text-xs font-bold text-gray-800">Absen berhasil dicatat</p>
              <p class="text-[11px] text-gray-400 mt-0.5">Absen masuk hari ini sudah tersimpan.</p>
              <p class="text-[10px] text-gray-300 mt-1">Hari ini</p>
            </div>
          </a>
          <a href="#" class="flex items-start gap-3 px-4 py-3 hover:bg-gray-50 transition cursor-pointer">
            <div class="w-8 h-8 bg-amber-50 text-amber-600 rounded-lg flex items-center justify-center shrink-0">
              <i class="fa-solid fa-chart-line text-xs"></i>
            </div>
            <div class="flex-1 min-w-0">
              <p class="text-xs font-bold text-gray-800">Rapor semester genap terbit</p>
              <p class="text-[11px] text-gray-400 mt-0.5">Rapor digital kamu sudah bisa dilihat di Profil.</p>
              <p class="text-[10px] text-gray-300 mt-1">2 hari lalu</p>
            </div>
          </a>
          <a href="#" class="flex items-start gap-3 px-4 py-3 hover:bg-gray-50 transition cursor-pointer">
            <div class="w-8 h-8 bg-emerald-50 text-emerald-600 rounded-lg flex items-center justify-center shrink-0">
              <i class="fa-solid fa-trophy text-xs"></i>
            </div>
            <div class="flex-1 min-w-0">
              <p class="text-xs font-bold text-gray-800">Streak naik ke peringkat baru</p>
              <p class="text-[11px] text-gray-400 mt-0.5">Kamu naik posisi di leaderboard streak minggu ini.</p>
              <p class="text-[10px] text-gray-300 mt-1">3 hari lalu</p>
            </div>
          </a>
        </div>

        <div class="px-4 py-2.5 border-t border-gray-100 text-center">
          <span class="text-[11px] font-bold text-gray-400">Notifikasi masih contoh statis, belum tersambung database</span>
        </div>
      </div>
    </div>

    {{-- ============ PROFIL ============ --}}
    @php
      $topbarFoto = auth()->user()?->studentProfile?->foto;
    @endphp
    <div x-data="{ open: false }" class="relative">
      <button @click="open = !open" class="text-blue-600 p-0.5 hover:scale-105 transition cursor-pointer">
        @if ($topbarFoto)
          <img src="{{ asset('storage/' . $topbarFoto) }}" alt="Foto profil" class="w-8 h-8 rounded-full object-cover border-2 border-blue-100">
        @else
          <i class="fa-solid fa-circle-user text-3xl"></i>
        @endif
      </button>

      <div x-show="open" x-cloak @click.outside="open = false"
           x-transition.opacity.duration.150ms
           class="absolute right-0 mt-2 w-56 bg-white border border-gray-100 rounded-2xl shadow-lg overflow-hidden z-[60]"
           style="display:none">
        <div class="px-4 py-3 border-b border-gray-100">
          <p class="text-sm font-bold text-gray-800 truncate">{{ auth()->user()->name ?? 'Siswa' }}</p>
          <p class="text-[11px] text-gray-400 truncate">{{ auth()->user()->email ?? '' }}</p>
        </div>

        <div class="py-1.5">
          <a href="{{ route('siswa.profile') }}" class="flex items-center gap-3 px-4 py-2.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 transition cursor-pointer">
            <i class="fa-solid fa-camera text-gray-400 w-4 text-center"></i>
            Edit Foto Profil
          </a>
          <a href="{{ route('siswa.profile') }}" class="flex items-center gap-3 px-4 py-2.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 transition cursor-pointer">
            <i class="fa-solid fa-key text-gray-400 w-4 text-center"></i>
            Ganti Password
          </a>
        </div>

        <div class="border-t border-gray-100 py-1.5">
          <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="w-full flex items-center gap-3 px-4 py-2.5 text-xs font-semibold text-red-600 hover:bg-red-50 transition cursor-pointer">
              <i class="fa-solid fa-right-from-bracket w-4 text-center"></i>
              Keluar
            </button>
          </form>
        </div>
      </div>
    </div>

  </div>
</header>