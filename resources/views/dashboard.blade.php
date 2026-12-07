<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                JEMANGPUS — Ketersediaan & Logbook Ruangan
            </h2>
            <span class="text-sm px-3 py-1 rounded-full bg-indigo-100 text-indigo-800 font-medium">
                Login sebagai: {{ Auth::user()->name }} ({{ strtoupper(str_replace('_', ' ', Auth::user()->role)) }})
            </span>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <!-- Filter Tanggal Cek Ketersediaan + Tombol Pintasan -->
            <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200 flex flex-wrap items-end justify-between gap-4">
                <form method="GET" action="{{ route('dashboard') }}" class="flex flex-wrap items-end gap-4">
                    <div>
                        <label for="tanggal" class="block text-sm font-medium text-gray-700 mb-1">
                            Pilih Tanggal Cek Jadwal Ruangan
                        </label>
                        <input type="date" id="tanggal" name="tanggal" value="{{ $tanggalDipilih }}"
                            class="rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>
                    <button type="submit"
                        class="px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-md hover:bg-indigo-700">
                        Cek Ketersediaan
                    </button>
                    <p class="text-sm text-gray-500 pb-2">
                        Menampilkan jadwal: <strong>{{ $carbonDate->translatedFormat('l, d F Y') }}</strong>
                    </p>
                </form>

                <a href="{{ route('bookings.index') }}"
                    class="px-4 py-2 bg-emerald-600 text-white text-sm font-medium rounded-md hover:bg-emerald-700">
                    {{ Auth::user()->role === 'mahasiswa' ? '+ Ajukan Peminjaman Ruangan' : 'Kelola Pengajuan Masuk' }}
                </a>
            </div>

            <!-- Grid 2 Kolom: Jadwal Terpakai (Logbook + Kuliah) -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                
                <!-- Kolom 1: Logbook Peminjaman Acara -->
                <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">
                        Logbook Peminjaman Ruangan ({{ $logbookHariIni->count() }})
                    </h3>
                    @if($logbookHariIni->isEmpty())
                        <p class="text-sm text-gray-500">Belum ada peminjaman acara pada tanggal ini.</p>
                    @else
                        <div class="space-y-3">
                            @foreach($logbookHariIni as $item)
                                <div class="p-4 rounded-md border border-gray-200 bg-gray-50">
                                    <div class="flex justify-between items-start gap-2">
                                        <span class="font-semibold text-gray-900">{{ $item->nama_kegiatan }}</span>
                                        <span class="text-xs px-2 py-0.5 rounded uppercase font-semibold
                                            {{ $item->status === 'approved' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800' }}">
                                            {{ $item->status }}
                                        </span>
                                    </div>
                                    <p class="text-sm text-indigo-700 font-medium mt-1">
                                        Ruang: {{ $item->rooms->pluck('nama_ruangan')->join(', ') }}
                                    </p>
                                    <p class="text-xs text-gray-600 mt-1">
                                        Waktu: {{ substr($item->jam_mulai, 0, 5) }} - {{ substr($item->jam_selesai, 0, 5) }} | Peminjam: {{ $item->peminjam->name }} ({{ $item->organisasi_kegiatan }})
                                    </p>
                                    <p class="text-xs text-gray-500 mt-0.5">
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
                <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">
                        Jadwal Perkuliahan Reguler ({{ $jadwalKuliah->count() }})
                    </h3>
                    @if($jadwalKuliah->isEmpty())
                        <p class="text-sm text-gray-500">Tidak ada jadwal perkuliahan reguler pada hari ini.</p>
                    @else
                        <div class="space-y-3">
                            @foreach($jadwalKuliah as $kuliah)
                                <div class="p-3 rounded-md border border-amber-200 bg-amber-50">
                                    <div class="flex justify-between items-start">
                                        <span class="font-semibold text-gray-900">{{ $kuliah->kode_mk }} - {{ $kuliah->nama_mk }}</span>
                                        <span class="text-xs px-2 py-0.5 rounded bg-amber-200 text-amber-900">
                                            Kelas {{ $kuliah->nama_kelas }}
                                        </span>
                                    </div>
                                    <p class="text-sm text-amber-800 font-medium mt-1">
                                        Ruang: {{ $kuliah->room->nama_ruangan }}
                                    </p>
                                    <p class="text-xs text-gray-600 mt-1">
                                        Waktu: {{ substr($kuliah->jam_mulai, 0, 5) }} - {{ substr($kuliah->jam_selesai, 0, 5) }}
                                    </p>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

            </div>

            <!-- Daftar Master Ruangan Kampus -->
            <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">Daftar Ruangan Kampus</h3>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-2 text-left font-medium text-gray-600">Kode</th>
                                <th class="px-4 py-2 text-left font-medium text-gray-600">Nama Ruangan</th>
                                <th class="px-4 py-2 text-left font-medium text-gray-600">Lokasi</th>
                                <th class="px-4 py-2 text-left font-medium text-gray-600">Kapasitas</th>
                                <th class="px-4 py-2 text-left font-medium text-gray-600">Fasilitas</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @foreach($rooms as $room)
                                <tr>
                                    <td class="px-4 py-2 font-medium text-gray-900">{{ $room->kode_ruangan }}</td>
                                    <td class="px-4 py-2 text-gray-800">{{ $room->nama_ruangan }}</td>
                                    <td class="px-4 py-2 text-gray-600">{{ $room->gedung_lantai }}</td>
                                    <td class="px-4 py-2 text-gray-600">{{ $room->kapasitas }} orang</td>
                                    <td class="px-4 py-2 text-gray-600">{{ $room->fasilitas }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>