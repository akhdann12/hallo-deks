@php
  $profil = $u->studentProfile;
@endphp

<div class="p-3.5 flex items-center gap-3.5">
  <div class="w-10 h-10 rounded-full bg-blue-50 text-blue-600 flex items-center justify-center text-[10px] font-bold overflow-hidden shrink-0">
    @if ($profil && $profil->foto)
      <img src="{{ asset('storage/' . $profil->foto) }}" class="w-full h-full object-cover" alt="">
    @else
      {{ $profil->inisial ?? '?' }}
    @endif
  </div>

  <div class="flex-1 min-w-0">
    <div class="text-xs font-bold text-gray-800 truncate">{{ $profil->nama_lengkap ?? $u->name }}</div>
    <div class="text-[10px] text-gray-400 mt-0.5 truncate">{{ $profil->kelas ?? '-' }} &middot; {{ $u->email }}</div>
  </div>

  <span class="hidden sm:inline-flex text-[10px] font-bold px-2.5 py-1 rounded-full shrink-0
    {{ ($profil->status ?? 'aktif') === 'aktif' ? 'bg-green-50 text-[#0e7537]' : 'bg-red-50 text-red-500' }}">
    {{ ucfirst($profil->status ?? '-') }}
  </span>

  <div class="flex items-center gap-1.5 shrink-0">
    <a href="{{ route('tu.siswa.edit', $u) }}"
       class="w-8 h-8 rounded-lg bg-blue-50 text-[#1d63ed] flex items-center justify-center hover:bg-blue-100 transition cursor-pointer" title="Edit">
      <i class="fa-solid fa-pen text-xs"></i>
    </a>

    <form method="POST" action="{{ route('tu.siswa.destroy', $u) }}" class="hidden" data-form-hapus>
      @csrf
      @method('DELETE')
    </form>
    <button type="button"
            @click="minta($el.previousElementSibling)"
            class="w-8 h-8 rounded-lg bg-red-50 text-red-500 flex items-center justify-center hover:bg-red-100 transition cursor-pointer" title="Hapus">
      <i class="fa-solid fa-trash text-xs"></i>
    </button>
  </div>
</div>
