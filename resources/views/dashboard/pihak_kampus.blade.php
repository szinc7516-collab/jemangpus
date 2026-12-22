<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h2 class="font-bold text-xl text-red-900 leading-tight">
                    Dashboard Pihak Kampus - Verifikasi &amp; Logbook JEMANGPUS
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Verifikasi pengajuan peminjaman ruangan mahasiswa (Setujui, Minta Revisi, atau Tolak) dan pantau jadwal ruangan.
                </p>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            @if(session('success'))
                <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium">
                    {{ session('success') }}
                </div>
            @endif

            @if(session('error'))
                <div class="p-4 rounded-xl bg-red-50 border border-red-300 text-red-800 text-sm font-medium">
                    {{ session('error') }}
                </div>
            @endif

            @if($errors->any())
                <div class="p-4 rounded-xl bg-red-50 border border-red-300 text-red-800 text-sm">
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Cek Ketersediaan & Jadwal Ruangan per Tanggal (Posisi Atas) -->
            <x-availability-section
                :tanggalDipilih="$tanggalDipilih"
                :carbonDate="$carbonDate"
                :logbookHariIni="$logbookHariIni"
                :jadwalKuliah="$jadwalKuliah"
                :statusFilter="$statusFilter"
                :showRooms="false"
            />

            <!-- Ringkasan Statistik Admin -->
            <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
                <div class="bg-white p-5 rounded-xl shadow-sm border border-amber-200">
                    <p class="text-xs font-medium text-amber-700 uppercase">Menunggu Verifikasi</p>
                    <p class="text-2xl font-bold text-amber-800 mt-1">{{ $stats['pending'] }}</p>
                </div>
                <div class="bg-white p-5 rounded-xl shadow-sm border border-orange-200">
                    <p class="text-xs font-medium text-orange-700 uppercase">Dalam Revisi</p>
                    <p class="text-2xl font-bold text-orange-800 mt-1">{{ $stats['revisi'] }}</p>
                </div>
                <div class="bg-white p-5 rounded-xl shadow-sm border border-emerald-200">
                    <p class="text-xs font-medium text-emerald-700 uppercase">Disetujui (Termasuk BIMA)</p>
                    <p class="text-2xl font-bold text-emerald-800 mt-1">{{ $stats['approved'] }}</p>
                </div>
                <div class="bg-white p-5 rounded-xl shadow-sm border border-red-200">
                    <p class="text-xs font-medium text-red-700 uppercase">Dibatalkan Kampus</p>
                    <p class="text-2xl font-bold text-red-800 mt-1">{{ $stats['force_cancelled'] }}</p>
                </div>
                <div class="bg-white p-5 rounded-xl shadow-sm border border-slate-200">
                    <p class="text-xs font-medium text-slate-500 uppercase">Ditolak / Expired</p>
                    <p class="text-2xl font-bold text-slate-700 mt-1">{{ $stats['rejected_expired'] }}</p>
                </div>
            </div>

            <!-- Daftar Pengajuan Masuk & Verifikasi -->
            <div class="bg-white p-6 rounded-xl shadow-sm border border-slate-200">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
                    <h3 class="text-lg font-semibold text-red-900">
                        Daftar Pengajuan &amp; Logbook Peminjaman ({{ $bookings->count() }})
                    </h3>

                    <div class="flex flex-wrap gap-1.5">
                        @foreach(['all' => 'Semua', 'pending' => 'Pending', 'revisi' => 'Revisi', 'approved' => 'Approved', 'force_cancelled' => 'Dibatalkan Kampus', 'rejected' => 'Rejected', 'expired' => 'Expired'] as $key => $label)
                            <a href="{{ route('dashboard', ['status' => $key, 'tanggal' => $tanggalDipilih]) }}"
                                class="px-3 py-1.5 rounded-lg text-xs font-medium border transition {{ $statusFilter === $key ? 'bg-red-800 text-white border-red-800' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50' }}">
                                {{ $label }}
                            </a>
                        @endforeach
                    </div>
                </div>

                @if($bookings->isEmpty())
                    <p class="text-sm text-slate-500">Belum ada pengajuan peminjaman pada filter ini.</p>
                @else
                    <div class="space-y-4">
                        @foreach($bookings as $booking)
                            @php
                                $bufferUntil = \Carbon\Carbon::createFromFormat('H:i:s', strlen($booking->end_time) === 5 ? $booking->end_time . ':00' : $booking->end_time)
                                    ->addMinutes(20)
                                    ->format('H:i');
                            @endphp
                            <div class="p-5 rounded-xl border {{ $booking->status === 'force_cancelled' ? 'border-red-300 bg-red-50/40' : ($booking->status === 'pending' ? 'border-amber-300 bg-amber-50/30' : 'border-slate-200 bg-slate-50/60') }}">
                                <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-2">
                                    <div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <h4 class="font-semibold text-base text-slate-900">{{ $booking->event_name }}</h4>
                                            @if($booking->source === 'bima_logbook')
                                                <span class="text-[11px] px-2 py-0.5 rounded bg-indigo-100 text-indigo-800 font-medium">Logbook BIMA</span>
                                            @endif
                                        </div>
                                        <p class="text-sm text-red-800 font-medium mt-0.5">
                                            {{ $booking->room?->nama_ruangan ?? 'Ruangan' }} ({{ $booking->room?->kode_ruangan ?? '-' }}) • {{ $booking->prodi }}
                                        </p>
                                    </div>
                                    <x-booking-status-badge :status="$booking->status" />
                                </div>

                                <div class="mt-3 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2 text-xs text-slate-600">
                                    <div>
                                        <span class="font-medium text-slate-700">Pemohon:</span>
                                        {{ $booking->user?->name ?? 'Pengguna dihapus' }}
                                        @if($booking->user?->nim_nip) ({{ $booking->user->nim_nip }}) @endif
                                    </div>
                                    <div>
                                        <span class="font-medium text-slate-700">Tanggal:</span>
                                        {{ $booking->booking_date->translatedFormat('l, d M Y') }}
                                    </div>
                                    <div>
                                        <span class="font-medium text-slate-700">Waktu:</span>
                                        {{ substr($booking->start_time, 0, 5) }} - {{ substr($booking->end_time, 0, 5) }} WIB
                                        ({{ $booking->duration_hours }} jam, buffer s/d {{ $bufferUntil }})
                                    </div>
                                    <div>
                                        <span class="font-medium text-slate-700">Peserta:</span>
                                        {{ $booking->participant_count }} orang
                                        @if($booking->user?->no_hp) • WA: {{ $booking->user->no_hp }} @endif
                                    </div>
                                </div>

                                <p class="text-xs text-slate-600 mt-2">
                                    <span class="font-medium text-slate-700">Deskripsi:</span> {{ $booking->description }}
                                </p>
                                @if($booking->equipment_needed)
                                    <p class="text-xs text-slate-600 mt-1">
                                        <span class="font-medium text-slate-700">Perlengkapan:</span> {{ $booking->equipment_needed }}
                                    </p>
                                @endif

                                @if($booking->status === 'revisi' && $booking->revision_deadline)
                                    <p class="text-xs text-orange-800 font-medium mt-2">
                                        Menunggu revisi mahasiswa sebelum {{ $booking->revision_deadline->translatedFormat('d M Y, H:i') }} WIB
                                        ({{ $booking->revision_deadline->diffForHumans() }}).
                                    </p>
                                @endif

                                @if($booking->admin_note)
                                    <div class="mt-2.5 p-3 rounded-lg bg-white border border-slate-200 text-xs text-slate-700">
                                        <span class="font-semibold text-slate-900">Catatan Verifikator:</span>
                                        {{ $booking->admin_note }}
                                    </div>
                                @endif

                                @if($booking->status === 'force_cancelled' && $booking->cancel_reason)
                                    <div class="mt-2.5 p-3 rounded-lg bg-red-50 border border-red-300 text-xs text-red-900">
                                        <span class="font-semibold">Alasan Pembatalan Kampus:</span>
                                        {{ $booking->cancel_reason }}
                                    </div>
                                @endif

                                <x-force-cancel-form :booking="$booking" />

                                @if($booking->status === 'pending')
                                    <form method="POST" action="{{ route('bookings.verify', $booking->id) }}"
                                        class="mt-4 pt-3 border-t border-amber-200 space-y-2.5">
                                        @csrf
                                        @method('PATCH')
                                        <div>
                                            <label class="block text-xs font-medium text-slate-700 mb-1">
                                                Catatan Verifikasi / Alasan Revisi atau Penolakan (opsional untuk ACC, disarankan untuk Revisi/Tolak)
                                            </label>
                                            <input type="text" name="admin_note"
                                                placeholder="Contoh: Mohon perjelas rundown kegiatan atau kurangi jumlah peserta sesuai kapasitas ruang."
                                                class="w-full rounded-lg border-slate-300 text-xs shadow-sm focus:border-red-800 focus:ring-red-800">
                                        </div>
                                        <div class="flex flex-wrap gap-2">
                                            <button type="submit" name="status" value="approved"
                                                class="px-3.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-lg shadow-sm transition">
                                                Setujui
                                            </button>
                                            <button type="submit" name="status" value="revisi"
                                                class="px-3.5 py-1.5 bg-orange-500 hover:bg-orange-600 text-white text-xs font-semibold rounded-lg shadow-sm transition">
                                                Minta Revisi
                                            </button>
                                            <button type="submit" name="status" value="rejected"
                                                class="px-3.5 py-1.5 bg-red-700 hover:bg-red-800 text-white text-xs font-semibold rounded-lg shadow-sm transition">
                                                Tolak
                                            </button>
                                        </div>
                                    </form>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- Daftar Master Ruangan Kampus -->
            <x-rooms-table :rooms="$rooms" />
        </div>
    </div>
</x-app-layout>
