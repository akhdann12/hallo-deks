{{--
  resources/views/partials/podium-card.blade.php
  Dipakai buat 1 kartu di podium leaderboard.
  Variabel yang wajib dikirim: $posisi (1/2/3), $item (array data siswa atau null kalau kosong)
--}}
@php
  $warnaPodium = [
    1 => ['ring' => 'ring-amber-400', 'badge' => 'bg-amber-400', 'bar' => 'from-amber-400 to-amber-500'],
    2 => ['ring' => 'ring-gray-300', 'badge' => 'bg-gray-400', 'bar' => 'from-gray-300 to-gray-400'],
    3 => ['ring' => 'ring-orange-300', 'badge' => 'bg-orange-400', 'bar' => 'from-orange-300 to-orange-400'],
  ][$posisi];

  $isTop1 = $posisi === 1;
  $ukuranAvatar = $isTop1 ? 'w-20 h-20 text-sm' : 'w-14 h-14 text-xs';
  $lebarKartu = $isTop1 ? 'w-28' : 'w-24';
  $tinggiBar = ['1' => 'h-24', '2' => 'h-16', '3' => 'h-12'][(string) $posisi];
@endphp

<div class="{{ $lebarKartu }} flex flex-col items-center shrink-0">
  <div class="relative">
    @if ($isTop1)
      <i class="fa-solid fa-crown text-amber-400 text-lg absolute -top-5 left-1/2 -translate-x-1/2"></i>
    @endif

    <div class="{{ $ukuranAvatar }} rounded-full ring-4 {{ $warnaPodium['ring'] }} overflow-hidden bg-blue-50 flex items-center justify-center text-blue-600 font-bold shadow-sm">
      @if ($item && !empty($item['foto']))
        <img src="{{ asset('storage/' . $item['foto']) }}" class="w-full h-full object-cover" alt="{{ $item['nama'] }}">
      @elseif ($item)
        {{ $item['inisial'] }}
      @else
        <i class="fa-solid fa-user text-gray-300"></i>
      @endif
    </div>

    @if ($item)
      <span class="absolute -bottom-1 -right-1 w-5 h-5 {{ $warnaPodium['badge'] }} text-white text-[10px] font-black rounded-full flex items-center justify-center border-2 border-white">{{ $posisi }}</span>
    @endif
  </div>

  <p class="text-[11px] font-bold text-gray-800 mt-2 text-center truncate w-full">{{ $item['nama'] ?? 'Kosong' }}</p>
  <p class="text-[9px] text-gray-400">{{ $item['kelas'] ?? '-' }}</p>

  <div class="{{ $item ? 'bg-gradient-to-b ' . $warnaPodium['bar'] : 'bg-gray-100' }} rounded-t-xl w-full {{ $tinggiBar }} mt-2 flex items-start justify-center pt-2.5">
    @if ($item)
      <span class="text-white font-black text-xs">{{ $item['streak'] }}<span class="text-[8px] font-bold"> hr</span></span>
    @endif
  </div>
</div>