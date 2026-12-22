<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="font-bold text-xl text-red-900 leading-tight">
                    Tiket Digital Peminjaman — JEMANGPUS
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Bukti resmi peminjaman ruangan yang telah disetujui Pihak Kampus.
                </p>
            </div>
            <a href="{{ route('bookings.history') }}"
                class="inline-flex items-center justify-center px-3.5 py-1.5 border border-slate-300 rounded-lg text-xs font-medium text-slate-700 bg-white hover:bg-slate-50">
                &larr; Kembali ke Riwayat Peminjaman
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8">
            @php
                $ticketCode = $booking->ticketCode();
                $approver = $booking->approver;
                $approverName = $approver?->name ?? 'Pihak Kampus JEMANGPUS';
                $approvedAt = $booking->updated_at;
                $startTime = substr($booking->start_time, 0, 5);
                $endTime = substr($booking->end_time, 0, 5);
            @endphp

            <article class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                <!-- Header E-Ticket -->
                <div class="bg-red-800 text-white p-5 sm:p-7">
                    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
                        <div>
                            <p class="text-[11px] font-semibold uppercase tracking-[0.22em] text-red-100">
                                JEMANGPUS E-Ticket
                            </p>
                            <h3 class="text-xl sm:text-2xl font-bold mt-1 leading-tight">
                                Tiket Peminjaman Ruangan
                            </h3>
                        </div>
                        <span class="inline-flex items-center gap-1.5 self-start px-3 py-1.5 rounded-full bg-emerald-400/20 border border-emerald-200/50 text-emerald-50 text-[11px] sm:text-xs font-bold uppercase tracking-wide whitespace-nowrap">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                    d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            APPROVED / DISETUJUI
                        </span>
                    </div>

                    <div class="mt-5 p-4 rounded-xl bg-red-900/40 border border-red-700/70">
                        <p class="text-[11px] font-medium uppercase tracking-wide text-red-200">Kode Tiket Unik</p>
                        <p class="font-mono text-lg sm:text-xl font-bold tracking-wider text-white mt-0.5 break-all">
                            {{ $ticketCode }}
                        </p>
                    </div>
                </div>

                <!-- Pembatas Kartu -->
                <div class="relative border-t border-dashed border-slate-300">
                    <span class="absolute -left-3 -top-3 h-6 w-6 rounded-full bg-slate-50 border border-slate-200"></span>
                    <span class="absolute -right-3 -top-3 h-6 w-6 rounded-full bg-slate-50 border border-slate-200"></span>
                </div>

                <div class="p-5 sm:p-7 space-y-6">
                    <!-- Peminjam -->
                    <section>
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-red-900">Informasi Peminjam</p>
                        <div class="mt-2 p-4 rounded-xl bg-slate-50 border border-slate-200">
                            <p class="text-sm sm:text-base font-semibold text-slate-900">
                                {{ $booking->user?->name ?? 'Pengguna dihapus' }}
                            </p>
                            <p class="text-xs sm:text-sm text-slate-600 mt-0.5 break-all">
                                {{ $booking->user?->email ?? '-' }}
                            </p>
                            <p class="text-xs text-slate-500 mt-1">
                                {{ $booking->prodi }}
                                @if($booking->user?->nim_nip)
                                    &bull; NIM/NIP: {{ $booking->user->nim_nip }}
                                @endif
                            </p>
                        </div>
                    </section>

                    <!-- Ruangan -->
                    <section>
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-red-900">Ruangan</p>
                        <div class="mt-2 grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                                <p class="text-[11px] uppercase tracking-wide text-slate-500">Nama Ruangan</p>
                                <p class="mt-0.5 text-sm font-semibold text-slate-900">
                                    {{ $booking->room?->nama_ruangan ?? 'Ruangan' }}
                                    ({{ $booking->room?->kode_ruangan ?? '-' }})
                                </p>
                            </div>
                            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                                <p class="text-[11px] uppercase tracking-wide text-slate-500">Lokasi</p>
                                <p class="mt-0.5 text-sm font-semibold text-slate-900">
                                    {{ $booking->room?->gedung_lantai ?? 'Kampus Utama' }}
                                </p>
                                <p class="text-xs text-slate-500 mt-0.5">
                                    Kapasitas {{ $booking->room?->kapasitas ?? '-' }} orang
                                </p>
                            </div>
                        </div>
                    </section>

                    <!-- Jadwal -->
                    <section>
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-red-900">Jadwal Kegiatan</p>
                        <div class="mt-2 p-4 rounded-xl bg-red-50 border border-red-200">
                            <p class="text-sm font-semibold text-red-900">
                                {{ $booking->booking_date->translatedFormat('l, d M Y') }}
                            </p>
                            <div class="mt-2 flex flex-wrap items-center gap-2">
                                <p class="text-lg sm:text-xl font-bold text-red-900">
                                    {{ $startTime }} - {{ $endTime }} WIB
                                </p>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-md bg-white border border-red-200 text-xs font-semibold text-red-800">
                                    Durasi {{ $booking->duration_hours }} jam
                                </span>
                            </div>
                        </div>
                    </section>

                    <!-- Kegiatan -->
                    <section>
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-red-900">Detail Kegiatan</p>
                        <div class="mt-2 p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                            <div>
                                <p class="text-[11px] uppercase tracking-wide text-slate-500">Nama Kegiatan</p>
                                <p class="text-sm font-semibold text-slate-900 mt-0.5">{{ $booking->event_name }}</p>
                            </div>
                            <div>
                                <p class="text-[11px] uppercase tracking-wide text-slate-500">Deskripsi Kegiatan</p>
                                <p class="text-sm text-slate-700 mt-0.5 leading-relaxed break-words">{{ $booking->description }}</p>
                            </div>
                            <div class="flex flex-wrap gap-x-5 gap-y-1 pt-1 text-xs text-slate-600">
                                <span><strong class="text-slate-700">Peserta:</strong> {{ $booking->participant_count }} orang</span>
                                @if($booking->equipment_needed)
                                    <span><strong class="text-slate-700">Perlengkapan:</strong> {{ $booking->equipment_needed }}</span>
                                @endif
                            </div>
                        </div>
                    </section>

                    <!-- Persetujuan -->
                    <section>
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-red-900">Persetujuan Pihak Kampus</p>
                        <div class="mt-2 p-4 rounded-xl bg-emerald-50 border border-emerald-200">
                            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                                <div>
                                    <p class="text-[11px] uppercase tracking-wide text-emerald-700">Disetujui Oleh</p>
                                    <p class="text-sm font-semibold text-emerald-900 mt-0.5">{{ $approverName }}</p>
                                    @if($approver?->nim_nip)
                                        <p class="text-xs text-emerald-800 mt-0.5">NIM/NIP: {{ $approver->nim_nip }}</p>
                                    @endif
                                </div>
                                <div class="sm:text-right">
                                    <p class="text-[11px] uppercase tracking-wide text-emerald-700">Waktu Persetujuan</p>
                                    <p class="text-sm font-semibold text-emerald-900 mt-0.5">
                                        {{ $approvedAt ? $approvedAt->translatedFormat('d M Y, H:i') . ' WIB' : '-' }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </section>
                </div>

                <!-- Footer -->
                <div class="px-5 sm:px-7 py-5 bg-slate-50 border-t border-slate-200 space-y-4">
                    <p class="text-xs text-slate-600 text-center leading-relaxed">
                        Tunjukkan tiket digital ini kepada Security/Teknisi saat verifikasi di lokasi.
                        Tiket berlaku hanya untuk jadwal dan ruangan yang tertera.
                    </p>
                    <a href="{{ route('bookings.history') }}"
                        class="inline-flex items-center justify-center w-full px-4 py-2.5 bg-red-800 hover:bg-red-900 text-white text-sm font-semibold rounded-lg shadow-sm transition">
                        &larr; Kembali ke Riwayat Peminjaman
                    </a>
                </div>
            </article>
        </div>
    </div>
</x-app-layout>
