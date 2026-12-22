@props(['tanggalDipilih', 'carbonDate', 'logbookHariIni', 'jadwalKuliah', 'rooms' => collect(), 'showRooms' => true, 'statusFilter' => null])

<div class="space-y-6">
    <!-- Filter Tanggal Cek Ketersediaan -->
    <div class="bg-white p-6 rounded-xl shadow-sm border border-slate-200">
        <form method="GET" action="{{ route('dashboard') }}" class="flex flex-wrap items-end gap-4">
            @if($statusFilter)
                <input type="hidden" name="status" value="{{ $statusFilter }}">
            @endif
            <div>
                <label for="tanggal" class="block text-sm font-medium text-slate-700 mb-1.5">
                    Cek Ketersediaan &amp; Jadwal Ruangan per Tanggal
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

    <!-- Grid 2 Kolom: Jadwal Terpakai (Bookings + Kuliah) -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <!-- Kolom 1: Logbook & Peminjaman Acara -->
        <div class="bg-white p-6 rounded-xl shadow-sm border border-slate-200">
            <h3 class="text-lg font-semibold text-red-900 mb-4">
                Agenda Peminjaman &amp; Logbook BIMA ({{ $logbookHariIni->count() }})
            </h3>
            @if($logbookHariIni->isEmpty())
                <p class="text-sm text-slate-500">Belum ada peminjaman ruangan aktif pada tanggal ini.</p>
            @else
                <div class="space-y-3">
                    @foreach($logbookHariIni as $item)
                        @php
                            $bufferUntil = \Carbon\Carbon::createFromFormat('H:i:s', strlen($item->end_time) === 5 ? $item->end_time . ':00' : $item->end_time)
                                ->addMinutes(20)
                                ->format('H:i');
                        @endphp
                        <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/70">
                            <div class="flex justify-between items-start gap-2">
                                <div>
                                    <span class="font-semibold text-slate-900">{{ $item->event_name }}</span>
                                    @if($item->source === 'bima_logbook')
                                        <span class="ml-1.5 text-[11px] px-2 py-0.5 rounded bg-indigo-100 text-indigo-800 font-medium">Logbook BIMA</span>
                                    @endif
                                </div>
                                <x-booking-status-badge :status="$item->status" />
                            </div>
                            <p class="text-sm text-red-800 font-medium mt-1">
                                Ruang: {{ $item->room?->nama_ruangan ?? 'Ruangan' }} ({{ $item->room?->kode_ruangan ?? '-' }})
                            </p>
                            <p class="text-xs text-slate-600 mt-1">
                                Waktu: {{ substr($item->start_time, 0, 5) }} - {{ substr($item->end_time, 0, 5) }} WIB
                                <span class="text-slate-500">(Buffer s/d {{ $bufferUntil }})</span>
                                | Peminjam: {{ $item->user?->name ?? 'Pengguna dihapus' }} ({{ $item->prodi }})
                            </p>
                            @if($item->admin_note)
                                <p class="text-xs text-slate-500 mt-0.5">Catatan: {{ $item->admin_note }}</p>
                            @endif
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
                                Waktu: {{ substr($kuliah->jam_mulai, 0, 5) }} - {{ substr($kuliah->jam_selesai, 0, 5) }} WIB
                            </p>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    @if($showRooms && $rooms->isNotEmpty())
        <x-rooms-table :rooms="$rooms" />
    @endif
</div>
