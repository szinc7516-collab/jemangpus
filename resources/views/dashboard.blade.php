<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <h2 class="font-bold text-xl text-red-900 leading-tight">
                JEMANGPUS — Ketersediaan & Logbook Ruangan
            </h2>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <!-- Filter Tanggal Cek Ketersediaan -->
            <div class="bg-white p-6 rounded-xl shadow-sm border border-slate-200">
                <form method="GET" action="{{ route('dashboard') }}" class="flex flex-wrap items-end gap-4">
                    <div>
                        <label for="tanggal" class="block text-sm font-medium text-slate-700 mb-1.5">
                            Pilih Tanggal Cek Jadwal Ruangan
                        </label>
                        <input type="date" id="tanggal" name="tanggal" value="{{ $tanggalDipilih }}"
                            class="rounded-lg border-slate-300 text-sm text-slate-800 shadow-sm focus:border-red-800 focus:ring-red-800">
                    </div>
                    <button type="submit"
                        class="px-4 py-2 bg-red-800 hover:bg-red-900 text-white text-sm font-medium rounded-lg shadow-sm transition ease-in-out duration-150">
                        Cek Ketersediaan
                    </button>
                    <p class="text-sm text-slate-500 pb-2">
                        Menampilkan jadwal: <strong class="font-semibold text-red-900">{{ $carbonDate->translatedFormat('l, d F Y') }}</strong>
                    </p>
                </form>
            </div>

            <!-- Grid 2 Kolom: Jadwal Terpakai (Logbook + Kuliah) -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                <!-- Kolom 1: Logbook Peminjaman Acara -->
                <div class="bg-white p-6 rounded-xl shadow-sm border border-slate-200">
                    <h3 class="text-lg font-semibold text-red-900 mb-4">
                        Logbook Peminjaman Ruangan ({{ $logbookHariIni->count() }})
                    </h3>
                    @if($logbookHariIni->isEmpty())
                        <p class="text-sm text-slate-500">Belum ada peminjaman acara pada tanggal ini.</p>
                    @else
                        <div class="space-y-3">
                            @foreach($logbookHariIni as $item)
                                <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/70">
                                    <div class="flex justify-between items-start gap-2">
                                        <span class="font-semibold text-slate-900">{{ $item->nama_kegiatan }}</span>
                                        <span class="shrink-0 text-xs px-2.5 py-0.5 rounded-md uppercase font-semibold
                                            {{ $item->status === 'approved' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                            {{ $item->status }}
                                        </span>
                                    </div>
                                    <p class="text-sm text-red-800 font-medium mt-1">
                                        Ruang: {{ $item->rooms->pluck('nama_ruangan')->join(', ') }}
                                    </p>
                                    <p class="text-xs text-slate-600 mt-1">
                                        Waktu: {{ substr($item->jam_mulai, 0, 5) }} - {{ substr($item->jam_selesai, 0, 5) }} | Peminjam: {{ $item->peminjam?->name ?? 'Pengguna dihapus' }} ({{ $item->organisasi_kegiatan }})
                                    </p>
                                    <p class="text-xs text-slate-500 mt-0.5">
                                        Kontak WA: {{ $item->kontak_peminjam }}
                                        @if($item->catatan_admin)
                                            | Catatan: {{ $item->catatan_admin }}
                                        @endif
                                    </p>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <!-- Kolom 2: Jadwal Perkuliahan Reguler (Otomatis Terblokir) -->
                <div class="bg-white p-6 rounded-xl shadow-sm border border-slate-200">
                    <h3 class="text-lg font-semibold text-red-900 mb-4">
                        Jadwal Perkuliahan Reguler ({{ $jadwalKuliah->count() }})
                    </h3>
                    @if($jadwalKuliah->isEmpty())
                        <p class="text-sm text-slate-500">Tidak ada jadwal perkuliahan reguler pada hari ini.</p>
                    @else
                        <div class="space-y-3">
                            @foreach($jadwalKuliah as $kuliah)
                                <div class="p-4 rounded-xl border border-amber-200 bg-amber-50/70">
                                    <div class="flex justify-between items-start gap-3">
                                        <span class="font-semibold text-slate-900">{{ $kuliah->kode_mk }} - {{ $kuliah->nama_mk }}</span>
                                        <span class="shrink-0 text-xs font-medium px-2.5 py-0.5 rounded-md bg-amber-200/80 text-amber-900">
                                            Kelas {{ $kuliah->nama_kelas }}
                                        </span>
                                    </div>
                                    <p class="text-sm text-amber-800 font-medium mt-1">
                                        Ruang: {{ $kuliah->room?->nama_ruangan ?? 'Ruangan' }}
                                    </p>
                                    <p class="text-xs text-slate-600 mt-1">
                                        Waktu: {{ substr($kuliah->jam_mulai, 0, 5) }} - {{ substr($kuliah->jam_selesai, 0, 5) }}
                                    </p>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

            </div>

            <!-- Daftar Master Ruangan Kampus -->
            <div class="bg-white p-6 rounded-xl shadow-sm border border-slate-200">
                <h3 class="text-lg font-semibold text-red-900 mb-4">Daftar Ruangan Kampus</h3>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-4 py-2.5 text-left font-medium text-slate-600">Kode</th>
                                <th class="px-4 py-2.5 text-left font-medium text-slate-600">Nama Ruangan</th>
                                <th class="px-4 py-2.5 text-left font-medium text-slate-600">Lokasi</th>
                                <th class="px-4 py-2.5 text-left font-medium text-slate-600">Kapasitas</th>
                                <th class="px-4 py-2.5 text-left font-medium text-slate-600">Fasilitas</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @foreach($rooms as $room)
                                <tr class="hover:bg-slate-50/60">
                                    <td class="px-4 py-2.5 font-semibold text-red-900">{{ $room->kode_ruangan }}</td>
                                    <td class="px-4 py-2.5 text-slate-800">{{ $room->nama_ruangan }}</td>
                                    <td class="px-4 py-2.5 text-slate-600">{{ $room->gedung_lantai }}</td>
                                    <td class="px-4 py-2.5 text-slate-600">{{ $room->kapasitas }} orang</td>
                                    <td class="px-4 py-2.5 text-slate-600">{{ $room->fasilitas }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>