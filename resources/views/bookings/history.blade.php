<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="font-bold text-xl text-red-900 leading-tight">
                    Riwayat Peminjaman — JEMANGPUS
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    {{ Auth::user()->role === 'pihak_kampus'
                        ? 'Pantau seluruh pengajuan peminjaman ruangan mahasiswa dan buka tiket digital yang telah disetujui.'
                        : 'Lihat status pengajuan peminjaman ruangan Anda dan buka tiket digital untuk pengajuan yang disetujui.' }}
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @if(Auth::user()->role === 'mahasiswa')
                    <a href="{{ route('bookings.create') }}"
                        class="inline-flex items-center justify-center px-3.5 py-1.5 bg-red-800 hover:bg-red-900 text-white text-xs font-semibold rounded-lg shadow-sm transition">
                        + Ajukan Peminjaman
                    </a>
                @endif
                <a href="{{ route('dashboard') }}"
                    class="inline-flex items-center justify-center px-3.5 py-1.5 border border-slate-300 rounded-lg text-xs font-medium text-slate-700 bg-white hover:bg-slate-50">
                    &larr; Kembali ke Dashboard
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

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

            <!-- Filter Status -->
            <div class="bg-white p-4 sm:p-5 rounded-xl shadow-sm border border-slate-200">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-red-900">Filter Status</p>
                        <p class="text-xs text-slate-500 mt-0.5">
                            {{ $bookings->count() }} peminjaman ditemukan
                        </p>
                    </div>
                    <div class="flex gap-2 overflow-x-auto pb-1 sm:pb-0 -mx-1 px-1 sm:mx-0 sm:px-0">
                        @foreach([
                            'all' => 'Semua',
                            'pending' => 'Pending',
                            'revisi' => 'Revisi',
                            'approved' => 'Approved',
                            'rejected' => 'Rejected',
                            'expired' => 'Expired',
                        ] as $key => $label)
                            <a href="{{ route('bookings.history', ['status' => $key]) }}"
                                class="whitespace-nowrap px-3 py-1.5 rounded-lg text-xs font-medium border transition {{ $statusFilter === $key ? 'bg-red-800 text-white border-red-800 shadow-sm' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50 hover:text-red-900' }}">
                                {{ $label }}
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- Daftar Riwayat -->
            @if($bookings->isEmpty())
                <div class="bg-white p-8 rounded-xl shadow-sm border border-slate-200 text-center">
                    <div class="mx-auto w-12 h-12 rounded-full bg-slate-100 flex items-center justify-center text-slate-400">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                    </div>
                    <p class="mt-3 text-sm font-medium text-slate-700">Belum ada riwayat peminjaman pada filter ini.</p>
                    <p class="mt-1 text-xs text-slate-500">
                        {{ Auth::user()->role === 'mahasiswa' ? 'Ajukan peminjaman ruangan baru untuk mulai mengisi riwayat.' : 'Belum ada pengajuan peminjaman yang tercatat.' }}
                    </p>
                </div>
            @else
                <div class="space-y-4">
                    @foreach($bookings as $booking)
                        <article class="bg-white p-5 rounded-xl shadow-sm border border-slate-200">
                            <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
                                <div class="min-w-0">
                                    <h3 class="text-base sm:text-lg font-semibold text-red-900 leading-snug">
                                        {{ $booking->room?->nama_ruangan ?? 'Ruangan' }}
                                        <span class="text-xs sm:text-sm font-normal text-slate-500">
                                            ({{ $booking->room?->kode_ruangan ?? '-' }})
                                        </span>
                                    </h3>
                                    <p class="text-sm font-medium text-slate-900 mt-0.5 break-words">
                                        {{ $booking->event_name }}
                                    </p>
                                    <p class="text-xs text-slate-500 mt-0.5">
                                        {{ $booking->prodi }}
                                        @if(Auth::user()->role === 'pihak_kampus')
                                            &bull; Pemohon: {{ $booking->user?->name ?? 'Pengguna dihapus' }}
                                            @if($booking->user?->nim_nip)
                                                ({{ $booking->user->nim_nip }})
                                            @endif
                                        @endif
                                    </p>
                                </div>
                                <div class="flex sm:justify-end shrink-0">
                                    <x-booking-status-badge :status="$booking->status" />
                                </div>
                            </div>

                            <div class="mt-4 grid grid-cols-1 sm:grid-cols-3 gap-2.5 text-xs sm:text-sm">
                                <div class="p-3 rounded-lg bg-slate-50 border border-slate-100">
                                    <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Tanggal</p>
                                    <p class="mt-0.5 font-medium text-slate-800">
                                        {{ $booking->booking_date->translatedFormat('l, d M Y') }}
                                    </p>
                                </div>
                                <div class="p-3 rounded-lg bg-slate-50 border border-slate-100">
                                    <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Waktu &amp; Durasi</p>
                                    <p class="mt-0.5 font-medium text-slate-800">
                                        {{ substr($booking->start_time, 0, 5) }} - {{ substr($booking->end_time, 0, 5) }} WIB
                                    </p>
                                    <p class="text-xs text-slate-500 mt-0.5">{{ $booking->duration_hours }} jam</p>
                                </div>
                                <div class="p-3 rounded-lg bg-slate-50 border border-slate-100">
                                    <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Peserta</p>
                                    <p class="mt-0.5 font-medium text-slate-800">{{ $booking->participant_count }} orang</p>
                                </div>
                            </div>

                            @if(in_array($booking->status, ['revisi', 'rejected'], true))
                                <div class="mt-3 p-3 rounded-lg border text-xs {{ $booking->status === 'revisi' ? 'bg-orange-50 border-orange-200 text-orange-900' : 'bg-red-50 border-red-200 text-red-900' }}">
                                    <p class="font-semibold">
                                        {{ $booking->status === 'revisi' ? 'Catatan Revisi Admin:' : 'Catatan Penolakan Admin:' }}
                                    </p>
                                    <p class="mt-1 leading-relaxed">
                                        {{ $booking->admin_note ?: 'Admin tidak memberikan catatan tambahan.' }}
                                    </p>
                                </div>
                            @endif

                            @if($booking->status === 'force_cancelled' && $booking->cancel_reason)
                                <div class="mt-3 p-3 rounded-lg bg-red-50 border border-red-300 text-xs text-red-900">
                                    <p class="font-semibold">Dibatalkan oleh Pihak Kampus:</p>
                                    <p class="mt-1 leading-relaxed">{{ $booking->cancel_reason }}</p>
                                </div>
                            @endif

                            @if($booking->status === 'approved')
                                <div class="mt-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pt-4 border-t border-slate-100">
                                    <p class="text-xs text-slate-500">
                                        Peminjaman telah disetujui. Tunjukkan tiket digital saat verifikasi di lokasi.
                                    </p>
                                    <a href="{{ route('bookings.ticket', $booking) }}"
                                        class="inline-flex items-center justify-center gap-2 px-4 py-2 bg-red-800 hover:bg-red-900 text-white text-sm font-semibold rounded-lg shadow-sm transition">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z" />
                                        </svg>
                                        Lihat Tiket Digital
                                    </a>
                                </div>
                            @endif
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
