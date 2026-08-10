@extends('layouts.tu')

@section('title', 'Leaderboard Per Angkatan - SMK Kosgoro')

{{-- ===================== MOBILE ===================== --}}
@section('mobile-content')
  <div class="p-5 space-y-6">

    <div>
      <h1 class="text-blue-900 font-black text-2xl tracking-wide uppercase">Leaderboard</h1>
      <p class="text-gray-500 text-xs font-semibold mt-0.5">Peringkat streak absen per angkatan</p>
    </div>

    <form method="GET" class="flex items-center gap-2">
      <select name="angkatan" onchange="this.form.submit()" class="flex-1 bg-white border border-gray-100 rounded-xl px-3 py-2.5 text-xs font-bold focus:outline-none focus:ring-2 focus:ring-blue-100">
        @forelse ($daftarAngkatan as $a)
          <option value="{{ $a }}" @selected($angkatanTerpilih === $a)>Angkatan {{ $a }}</option>
        @empty
          <option value="">Belum ada data angkatan</option>
        @endforelse
      </select>
    </form>

    @if ($daftarAngkatan->isEmpty())
      <div class="bg-white border border-gray-100 rounded-2xl p-6 text-xs text-gray-400 text-center">
        Belum ada siswa dengan tanggal bergabung terisi.
      </div>
    @else
      <div class="bg-white border border-gray-100 rounded-2xl p-5 shadow-sm overflow-x-auto">
        <div class="flex items-end justify-center gap-3 min-w-max px-2">
          @include('partials.podium-card', ['posisi' => 2, 'item' => $top3[1] ?? null])
          @include('partials.podium-card', ['posisi' => 1, 'item' => $top3[0] ?? null])
          @include('partials.podium-card', ['posisi' => 3, 'item' => $top3[2] ?? null])
        </div>
      </div>

      <div class="bg-gradient-to-br from-blue-700 to-blue-500 rounded-3xl p-5 text-white shadow-md flex items-center justify-between">
        <div>
          <div class="text-[10px] font-bold text-blue-100 uppercase tracking-wider">Angkatan {{ $angkatanTerpilih }}</div>
          <div class="text-lg font-black mt-1">{{ $totalSiswaAngkatan }} siswa</div>
        </div>
        <i class="fa-solid fa-users text-3xl text-blue-100/70"></i>
      </div>

      @if ($peringkat4dst->isNotEmpty())
        <div class="space-y-3">
          <h3 class="text-sm font-bold text-gray-800">Peringkat 4 dan Seterusnya</h3>
          <div class="bg-white border border-gray-100 rounded-2xl divide-y divide-gray-100 overflow-hidden shadow-2xs">
            @foreach ($peringkat4dst as $i => $s)
              <div class="p-3.5 flex items-center gap-3">
                <span class="w-6 text-center text-xs font-bold text-gray-400">{{ $i + 4 }}</span>
                <div class="w-9 h-9 rounded-full bg-blue-50 text-blue-600 flex items-center justify-center text-[10px] font-bold overflow-hidden shrink-0">
                  @if ($s['foto'])
                    <img src="{{ asset('storage/' . $s['foto']) }}" class="w-full h-full object-cover" alt="">
                  @else
                    {{ $s['inisial'] }}
                  @endif
                </div>
                <div class="flex-1 min-w-0">
                  <div class="text-xs font-bold text-gray-800 truncate">{{ $s['nama'] }}</div>
                  <div class="text-[10px] text-gray-400">{{ $s['kelas'] }}</div>
                </div>
                <span class="text-xs font-bold text-blue-600">{{ $s['streak'] }} hr</span>
              </div>
            @endforeach
          </div>
        </div>
      @endif
    @endif

  </div>
@endsection

{{-- ===================== DESKTOP ===================== --}}
@section('desktop-content')
  <div class="flex items-center justify-between mb-2">
    <div>
      <h1 class="text-blue-900 font-black text-2xl tracking-wide uppercase">Leaderboard</h1>
      <p class="text-gray-500 text-xs font-semibold mt-0.5">Peringkat streak absen per angkatan</p>
    </div>
    <form method="GET">
      <select name="angkatan" onchange="this.form.submit()" class="bg-white border border-gray-100 rounded-xl px-3 py-2.5 text-xs font-bold focus:outline-none focus:ring-2 focus:ring-blue-100">
        @forelse ($daftarAngkatan as $a)
          <option value="{{ $a }}" @selected($angkatanTerpilih === $a)>Angkatan {{ $a }}</option>
        @empty
          <option value="">Belum ada data angkatan</option>
        @endforelse
      </select>
    </form>
  </div>

  @if ($daftarAngkatan->isEmpty())
    <div class="bg-white border border-gray-100 rounded-2xl p-8 text-xs text-gray-400 text-center mt-6">
      Belum ada siswa dengan tanggal bergabung terisi.
    </div>
  @else
    <div class="grid grid-cols-3 gap-6 items-start mt-6">

      <div class="col-span-2 space-y-6">
        <div class="bg-white border border-gray-100 rounded-2xl p-8 shadow-sm">
          <div class="flex items-end justify-center gap-6">
            @include('partials.podium-card', ['posisi' => 2, 'item' => $top3[1] ?? null])
            @include('partials.podium-card', ['posisi' => 1, 'item' => $top3[0] ?? null])
            @include('partials.podium-card', ['posisi' => 3, 'item' => $top3[2] ?? null])
          </div>
        </div>

        @if ($peringkat4dst->isNotEmpty())
          <div class="space-y-3">
            <h3 class="text-sm font-bold text-gray-800">Peringkat 4 dan Seterusnya</h3>
            <div class="bg-white border border-gray-100 rounded-2xl divide-y divide-gray-100 overflow-hidden shadow-2xs">
              @foreach ($peringkat4dst as $i => $s)
                <div class="p-3.5 flex items-center gap-3">
                  <span class="w-6 text-center text-xs font-bold text-gray-400">{{ $i + 4 }}</span>
                  <div class="w-9 h-9 rounded-full bg-blue-50 text-blue-600 flex items-center justify-center text-[10px] font-bold overflow-hidden shrink-0">
                    @if ($s['foto'])
                      <img src="{{ asset('storage/' . $s['foto']) }}" class="w-full h-full object-cover" alt="">
                    @else
                      {{ $s['inisial'] }}
                    @endif
                  </div>
                  <div class="flex-1 min-w-0">
                    <div class="text-xs font-bold text-gray-800 truncate">{{ $s['nama'] }}</div>
                    <div class="text-[10px] text-gray-400">{{ $s['kelas'] }}</div>
                  </div>
                  <span class="text-xs font-bold text-blue-600">{{ $s['streak'] }} hr</span>
                </div>
              @endforeach
            </div>
          </div>
        @endif
      </div>

      <div class="col-span-1">
        <div class="bg-gradient-to-br from-blue-700 to-blue-500 rounded-3xl p-6 text-white shadow-md">
          <div class="text-[10px] font-bold text-blue-100 uppercase tracking-wider">Angkatan {{ $angkatanTerpilih }}</div>
          <div class="text-3xl font-black mt-1">{{ $totalSiswaAngkatan }}</div>
          <div class="text-xs font-semibold text-blue-100 mt-0.5">siswa di angkatan ini</div>
        </div>
      </div>

    </div>
  @endif
@endsection
