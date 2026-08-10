<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>@yield('title', 'SMK Kosgoro')</title>
  <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
  <style>
    body { font-family: 'Plus Jakarta Sans', sans-serif; }
    [x-cloak] { display: none !important; }
  </style>
  @stack('styles')

  {{-- Alpine.js — dipakai buat dropdown, modal konfirmasi hapus, dan repeater ekskul di form siswa. --}}
  <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.1/dist/cdn.min.js"></script>
</head>
<body class="bg-gray-100 text-gray-800 antialiased">

  {{-- Flash message sederhana, dipakai di semua halaman TU --}}
  @if (session('success') || session('info') || session('error') || $errors->any())
    <div class="fixed top-3 left-1/2 -translate-x-1/2 z-[999] px-4 py-2 rounded-xl text-xs font-bold shadow-lg
      {{ session('success') ? 'bg-green-600 text-white' : ((session('error') || $errors->any()) ? 'bg-red-600 text-white' : 'bg-blue-600 text-white') }}">
      {{ session('success') ?? session('error') ?? session('info') ?? $errors->first() }}
    </div>
  @endif

  {{-- ===================== MOBILE UI (< md) ===================== --}}
  <div class="md:hidden h-screen">
    <div class="w-full bg-white flex flex-col overflow-hidden h-screen relative">
      @include('partials.tu-topbar')

      <main class="flex-1 overflow-y-auto pb-6">
        @yield('mobile-content')
      </main>

      @include('partials.tu-bottom-nav')
    </div>
  </div>

  {{-- ===================== DESKTOP UI (>= md) ===================== --}}
  <div class="hidden md:flex h-screen overflow-hidden">
    @include('partials.tu-sidebar')

    <div class="flex-1 flex flex-col overflow-hidden">
      @include('partials.tu-topbar')

      <main class="p-8 flex-1 overflow-y-auto">
        @yield('desktop-content')
      </main>
    </div>
  </div>

  @stack('scripts')
</body>
</html>
