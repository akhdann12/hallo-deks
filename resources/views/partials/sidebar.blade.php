{{-- resources/views/partials/sidebar.blade.php --}}
<aside class="hidden md:flex w-56 shrink-0 bg-white border-r border-gray-100 flex-col py-6 px-4">
  <div class="flex items-center gap-2 px-2 mb-8">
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

  <nav class="flex flex-col gap-1">
    <a href="{{ route('siswa.home') }}"
       class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition cursor-pointer {{ request()->routeIs('siswa.home') ? 'bg-blue-50 text-blue-600' : 'text-gray-400 hover:bg-gray-50 hover:text-blue-600' }}">
      <i class="fa-solid fa-house text-base w-5 text-center"></i>
      <span class="text-xs font-bold">Home</span>
    </a>
    <a href="{{ route('siswa.absen') }}"
       class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition cursor-pointer {{ request()->routeIs('siswa.absen') ? 'bg-blue-50 text-blue-600' : 'text-gray-400 hover:bg-gray-50 hover:text-blue-600' }}">
      <i class="fa-solid fa-fingerprint text-base w-5 text-center"></i>
      <span class="text-xs font-semibold">Absen</span>
    </a>
    <a href="{{ route('siswa.profile') }}"
       class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition cursor-pointer {{ request()->routeIs('siswa.profile') ? 'bg-blue-50 text-blue-600' : 'text-gray-400 hover:bg-gray-50 hover:text-blue-600' }}">
      <i class="fa-regular fa-user text-base w-5 text-center"></i>
      <span class="text-xs font-semibold">Profil</span>
    </a>
  </nav>
</aside>
