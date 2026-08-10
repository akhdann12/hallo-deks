{{-- resources/views/partials/tu-topbar.blade.php --}}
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
        <div class="text-[8px] text-gray-400 font-semibold tracking-wider">Panel Tata Usaha</div>
      </div>
    </div>
  </div>

  <div class="flex items-center gap-2">

    {{-- ============ PROFIL / AKUN ============ --}}
    <div x-data="{ open: false }" class="relative">
      <button @click="open = !open" class="flex items-center gap-2 pl-1 pr-2.5 py-1 rounded-full hover:bg-gray-50 transition cursor-pointer">
        <span class="w-8 h-8 rounded-full bg-blue-600 text-white flex items-center justify-center text-xs font-bold shrink-0">
          {{ strtoupper(substr(auth()->user()->name ?? 'T', 0, 1)) }}
        </span>
        <span class="hidden sm:block text-xs font-bold text-gray-700 max-w-[120px] truncate">{{ auth()->user()->name ?? 'Tata Usaha' }}</span>
        <i class="fa-solid fa-chevron-down text-[10px] text-gray-400"></i>
      </button>

      <div x-show="open" x-cloak @click.outside="open = false"
           x-transition.opacity.duration.150ms
           class="absolute right-0 mt-2 w-56 bg-white border border-gray-100 rounded-2xl shadow-lg overflow-hidden z-[60]"
           style="display:none">
        <div class="px-4 py-3 border-b border-gray-100">
          <p class="text-sm font-bold text-gray-800 truncate">{{ auth()->user()->name ?? 'Tata Usaha' }}</p>
          <p class="text-[11px] text-gray-400 truncate">{{ auth()->user()->email ?? '' }}</p>
        </div>

        <div class="py-1.5">
          <a href="{{ route('profile.edit') }}" class="flex items-center gap-3 px-4 py-2.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 transition cursor-pointer">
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
