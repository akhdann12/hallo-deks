{{-- resources/views/partials/bottom-nav.blade.php --}}
<nav class="md:hidden bg-white border-t border-gray-100 px-2 py-2 flex justify-between items-center z-50 h-18 shadow-lg shrink-0">
  <a href="{{ route('siswa.home') }}"
     class="flex flex-col items-center justify-center flex-1 transition cursor-pointer {{ request()->routeIs('siswa.home') ? 'text-blue-600' : 'text-gray-400 hover:text-blue-600' }}">
    <i class="fa-solid fa-house text-lg"></i>
    <span class="text-[9px] font-bold mt-1">Home</span>
  </a>

  <div class="flex-1 flex flex-col items-center justify-center relative -top-4">
    <a href="{{ route('siswa.absen') }}"
       class="w-14 h-14 bg-blue-600 text-white rounded-full flex flex-col items-center justify-center shadow-md border-4 border-white hover:bg-blue-700 transition cursor-pointer active:scale-95">
      <i class="fa-solid fa-fingerprint text-lg leading-none"></i>
      <span class="text-[8px] font-bold mt-0.5">Absen</span>
    </a>
  </div>

  <a href="{{ route('siswa.profile') }}"
     class="flex flex-col items-center justify-center flex-1 transition cursor-pointer {{ request()->routeIs('siswa.profile') ? 'text-blue-600' : 'text-gray-400 hover:text-blue-600' }}">
    <i class="fa-regular fa-user text-lg"></i>
    <span class="text-[9px] font-semibold mt-1">Profil</span>
  </a>
</nav>
