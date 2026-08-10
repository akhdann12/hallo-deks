<div x-show="open" x-cloak x-transition.opacity style="display:none"
     class="fixed inset-0 z-[999] bg-black/60 flex items-center justify-center p-4">
  <div class="bg-white rounded-3xl w-full max-w-sm overflow-hidden shadow-2xl" @click.outside="batal()">
    <div class="p-5 text-center">
      <div class="w-12 h-12 bg-red-50 text-red-500 rounded-full flex items-center justify-center mx-auto mb-3">
        <i class="fa-solid fa-triangle-exclamation text-lg"></i>
      </div>
      <h3 class="text-sm font-bold text-gray-800">Hapus akun siswa ini?</h3>
      <p class="text-xs text-gray-400 mt-1.5">Data profil, ekskul, rapor, dan riwayat absen siswa ini akan ikut terhapus. Tindakan ini tidak bisa dibatalkan.</p>

      <div class="flex items-center gap-2 mt-5">
        <button type="button" @click="batal()" class="flex-1 bg-gray-100 hover:bg-gray-200 transition text-gray-700 text-xs font-bold py-2.5 rounded-xl cursor-pointer">Batal</button>
        <button type="button" @click="lanjut()" class="flex-1 bg-red-600 hover:bg-red-700 transition text-white text-xs font-bold py-2.5 rounded-xl cursor-pointer">Ya, Hapus</button>
      </div>
    </div>
  </div>
</div>
