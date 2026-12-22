<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="font-bold text-xl text-red-900 leading-tight">
                    Dashboard Mahasiswa - JEMANGPUS
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Pantau status pengajuan, lengkapi revisi sebelum tenggat waktu, dan cek ketersediaan ruangan.
                </p>
            </div>
            <a href="{{ route('bookings.create') }}"
                class="inline-flex items-center justify-center px-4 py-2 bg-red-800 hover:bg-red-900 text-white text-sm font-medium rounded-lg shadow-sm transition">
                + Ajukan Peminjaman Ruangan
            </a>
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
                    <p class="font-semibold mb-1">Periksa kembali input Anda:</p>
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
                :showRooms="false"
            />

            <!-- Ringkasan Statistik Mahasiswa -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white p-5 rounded-xl shadow-sm border border-slate-200">
                    <p class="text-xs font-medium text-slate-500 uppercase">Total Pengajuan</p>
                    <p class="text-2xl font-bold text-slate-900 mt-1">{{ $stats['total'] }}</p>
                </div>
                <div class="bg-white p-5 rounded-xl shadow-sm border border-amber-200">
                    <p class="text-xs font-medium text-amber-700 uppercase">Menunggu Verifikasi</p>
                    <p class="text-2xl font-bold text-amber-800 mt-1">{{ $stats['pending'] }}</p>
                </div>
                <div class="bg-white p-5 rounded-xl shadow-sm border border-orange-200">
                    <p class="text-xs font-medium text-orange-700 uppercase">Perlu Revisi</p>
                    <p class="text-2xl font-bold text-orange-800 mt-1">{{ $stats['revisi'] }}</p>
                </div>
                <div class="bg-white p-5 rounded-xl shadow-sm border border-emerald-200">
                    <p class="text-xs font-medium text-emerald-700 uppercase">Disetujui</p>
                    <p class="text-2xl font-bold text-emerald-800 mt-1">{{ $stats['approved'] }}</p>
                </div>
            </div>

            <!-- Riwayat Pengajuan & Form Revisi Mahasiswa -->
            <div class="bg-white p-6 rounded-xl shadow-sm border border-slate-200">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                    <h3 class="text-lg font-semibold text-red-900">
                        Riwayat Pengajuan Peminjaman Saya ({{ $myBookings->count() }})
                    </h3>
                    <a href="{{ route('bookings.create') }}" class="text-sm font-medium text-red-800 hover:underline">
                        + Buat Pengajuan Baru
                    </a>
                </div>

                @if($myBookings->isEmpty())
                    <p class="text-sm text-slate-500">Anda belum memiliki pengajuan peminjaman ruangan.</p>
                @else
                    <div class="space-y-4">
                        @foreach($myBookings as $booking)
                            @php
                                $bufferUntil = \Carbon\Carbon::createFromFormat('H:i:s', strlen($booking->end_time) === 5 ? $booking->end_time . ':00' : $booking->end_time)
                                    ->addMinutes(20)
                                    ->format('H:i');
                            @endphp
                            <div class="p-5 rounded-xl border {{ $booking->status === 'force_cancelled' ? 'border-red-300 bg-red-50/40' : ($booking->status === 'revisi' ? 'border-orange-300 bg-orange-50/40' : 'border-slate-200 bg-slate-50/60') }}">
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

                                <div class="mt-3 grid grid-cols-1 sm:grid-cols-3 gap-2 text-xs text-slate-600">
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
                                @if($booking->admin_note)
                                    <div class="mt-2.5 p-3 rounded-lg bg-white border border-slate-200 text-xs text-slate-700">
                                        <span class="font-semibold text-slate-900">Catatan Pihak Kampus:</span>
                                        {{ $booking->admin_note }}
                                    </div>
                                @endif

                                @if($booking->status === 'force_cancelled' && $booking->cancel_reason)
                                    <div class="mt-2.5 p-3 rounded-lg bg-red-50 border border-red-300 text-xs text-red-900">
                                        <span class="font-semibold">Peminjaman Dibatalkan oleh Pihak Kampus:</span>
                                        {{ $booking->cancel_reason }}
                                    </div>
                                @endif

                                @if($booking->status === 'revisi')
                                    <div x-data="{ openRevision: true }" class="mt-4 pt-4 border-t border-orange-200">
                                        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                                            <div class="text-xs text-orange-900 bg-orange-100 border border-orange-200 px-3 py-1.5 rounded-lg">
                                                <strong>Tenggat Waktu Revisi:</strong>
                                                @if($booking->revision_deadline)
                                                    {{ $booking->revision_deadline->translatedFormat('d M Y, H:i') }} WIB
                                                    ({{ $booking->revision_deadline->diffForHumans() }})
                                                @else
                                                    -
                                                @endif
                                                — Jika melewati batas waktu, pengajuan otomatis hangus (expired).
                                            </div>
                                            <button type="button" @click="openRevision = !openRevision"
                                                class="text-xs font-semibold text-orange-900 underline">
                                                <span x-text="openRevision ? 'Sembunyikan Form Revisi' : 'Buka Form Revisi'"></span>
                                            </button>
                                        </div>

                                        <form x-show="openRevision" method="POST" action="{{ route('bookings.submitRevision', $booking->id) }}"
                                            class="bg-white p-4 rounded-xl border border-orange-200 grid grid-cols-1 md:grid-cols-2 gap-3 revision-form">
                                            @csrf
                                            @method('PATCH')

                                            <div>
                                                <label class="block text-xs font-medium text-slate-700 mb-1">Nama Kegiatan</label>
                                                <input type="text" name="event_name" value="{{ old('event_name', $booking->event_name) }}" required
                                                    class="w-full rounded-lg border-slate-300 text-sm focus:border-red-800 focus:ring-red-800">
                                            </div>

                                            <div>
                                                <label class="block text-xs font-medium text-slate-700 mb-1">Prodi / Organisasi</label>
                                                <input type="text" name="prodi" value="{{ old('prodi', $booking->prodi) }}" required
                                                    class="w-full rounded-lg border-slate-300 text-sm focus:border-red-800 focus:ring-red-800">
                                            </div>

                                            <div>
                                                <label class="block text-xs font-medium text-slate-700 mb-1">Ruangan</label>
                                                <select name="room_id" required
                                                    class="w-full rounded-lg border-slate-300 text-sm focus:border-red-800 focus:ring-red-800">
                                                    @foreach($rooms as $room)
                                                        <option value="{{ $room->id }}"
                                                            {{ (int) old('room_id', $booking->room_id) === $room->id ? 'selected' : '' }}
                                                            {{ $room->status_ruangan === 'perbaikan' ? 'disabled' : '' }}>
                                                            {{ $room->kode_ruangan }} - {{ $room->nama_ruangan }} (Kapasitas {{ $room->kapasitas }})
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>

                                            <div>
                                                <label class="block text-xs font-medium text-slate-700 mb-1">Jumlah Peserta</label>
                                                <input type="number" name="participant_count" min="1" value="{{ old('participant_count', $booking->participant_count) }}" required
                                                    class="w-full rounded-lg border-slate-300 text-sm focus:border-red-800 focus:ring-red-800">
                                            </div>

                                            <div>
                                                <label class="block text-xs font-medium text-slate-700 mb-1">Tanggal Kegiatan</label>
                                                <input type="date" name="booking_date" min="{{ now()->toDateString() }}"
                                                    value="{{ old('booking_date', $booking->booking_date->toDateString()) }}" required
                                                    class="w-full rounded-lg border-slate-300 text-sm focus:border-red-800 focus:ring-red-800">
                                            </div>

                                            <div class="grid grid-cols-2 gap-2">
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-700 mb-1">Jam Mulai</label>
                                                    <select name="start_time" required
                                                        class="js-start-time w-full rounded-lg border-slate-300 text-sm focus:border-red-800 focus:ring-red-800">
                                                        @foreach($startTimeOptions as $timeOption)
                                                            <option value="{{ $timeOption }}"
                                                                {{ old('start_time', substr($booking->start_time, 0, 5)) === $timeOption ? 'selected' : '' }}>
                                                                {{ $timeOption }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-700 mb-1">Durasi</label>
                                                    <select name="duration_hours" required
                                                        class="js-duration-hours w-full rounded-lg border-slate-300 text-sm focus:border-red-800 focus:ring-red-800">
                                                        @foreach($durationOptions as $dur)
                                                            <option value="{{ $dur }}"
                                                                {{ (int) old('duration_hours', $booking->duration_hours) === $dur ? 'selected' : '' }}>
                                                                {{ $dur }} Jam
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            </div>

                                            <div class="md:col-span-2 p-2.5 rounded-lg bg-slate-50 border border-slate-200 text-xs text-slate-700 js-time-preview">
                                                Jam selesai &amp; buffer +20 menit akan dihitung otomatis.
                                            </div>

                                            <div>
                                                <label class="block text-xs font-medium text-slate-700 mb-1">Perlengkapan Dibutuhkan</label>
                                                <input type="text" name="equipment_needed" value="{{ old('equipment_needed', $booking->equipment_needed) }}"
                                                    placeholder="Contoh: Proyektor, Mic, Sound System"
                                                    class="w-full rounded-lg border-slate-300 text-sm focus:border-red-800 focus:ring-red-800">
                                            </div>

                                            <div>
                                                <label class="block text-xs font-medium text-slate-700 mb-1">Deskripsi Kegiatan</label>
                                                <textarea name="description" rows="2" required
                                                    class="w-full rounded-lg border-slate-300 text-sm focus:border-red-800 focus:ring-red-800">{{ old('description', $booking->description) }}</textarea>
                                            </div>

                                            <div class="md:col-span-2 flex justify-end">
                                                <button type="submit"
                                                    class="px-4 py-2 bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold rounded-lg shadow-sm transition">
                                                    Kirim Ulang Revisi
                                                </button>
                                            </div>
                                        </form>
                                    </div>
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

    <script>
        document.querySelectorAll('.revision-form').forEach(function (form) {
            const startSelect = form.querySelector('.js-start-time');
            const durationSelect = form.querySelector('.js-duration-hours');
            const previewBox = form.querySelector('.js-time-preview');

            function updatePreview() {
                if (!startSelect || !durationSelect || !previewBox) return;
                const [h, m] = startSelect.value.split(':').map(Number);
                const duration = parseInt(durationSelect.value, 10);
                const totalStartMins = h * 60 + m;
                const endMins = totalStartMins + duration * 60;
                const bufferMins = endMins + 20;

                const fmt = (mins) => {
                    const hh = String(Math.floor(mins / 60) % 24).padStart(2, '0');
                    const mm = String(mins % 60).padStart(2, '0');
                    return `${hh}:${mm}`;
                };

                if (endMins >= 24 * 60) {
                    previewBox.innerHTML = `<span class="text-red-700 font-semibold">Peringatan:</span> Waktu selesai melewati pukul 23:59. Silakan pilih jam mulai lebih awal atau durasi lebih singkat.`;
                } else {
                    previewBox.innerHTML = `<strong>Estimasi Selesai:</strong> ${fmt(endMins)} WIB &bull; <strong>Buffer Pembersihan (+20 menit):</strong> ${fmt(endMins)} - ${fmt(bufferMins)} WIB`;
                }
            }

            startSelect?.addEventListener('change', updatePreview);
            durationSelect?.addEventListener('change', updatePreview);
            updatePreview();
        });
    </script>
</x-app-layout>
