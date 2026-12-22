<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h2 class="font-bold text-xl text-red-900 leading-tight">
                    Form Peminjaman Ruangan — JEMANGPUS
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Aturan H-3, durasi terstruktur, pengecekan otomatis jadwal kuliah reguler &amp; buffer 20 menit.
                </p>
            </div>
            <a href="{{ route('dashboard') }}"
                class="inline-flex items-center px-3.5 py-1.5 border border-slate-300 rounded-lg text-xs font-medium text-slate-700 bg-white hover:bg-slate-50">
                &larr; Kembali ke Dashboard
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
                <div class="p-4 rounded-xl bg-red-50 border-2 border-red-400 text-red-900 text-sm font-medium flex items-start gap-2.5">
                    <svg class="w-5 h-5 text-red-700 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                    <div>
                        <p class="font-bold text-red-900">Jadwal Tidak Tersedia / Bentrok</p>
                        <p class="mt-0.5">{{ session('error') }}</p>
                    </div>
                </div>
            @endif

            @if($errors->any())
                <div class="p-4 rounded-xl bg-red-50 border border-red-300 text-red-800 text-sm">
                    <p class="font-semibold mb-1">Periksa kembali isian form:</p>
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if(Auth::user()->role === 'mahasiswa')
                @php
                    $minBookingDate = now()->addDays(3)->toDateString();
                @endphp
                <div class="bg-white p-6 rounded-xl shadow-sm border border-slate-200">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-5 pb-3 border-b border-slate-100">
                        <h3 class="text-lg font-semibold text-red-900">Ajukan Peminjaman Ruangan Baru</h3>
                        <span class="text-xs px-2.5 py-1 rounded-full bg-amber-50 text-amber-800 border border-amber-200 font-medium">
                            Wajib H-3 (Paling cepat {{ \Carbon\Carbon::parse($minBookingDate)->translatedFormat('d M Y') }})
                        </span>
                    </div>

                    <form method="POST" action="{{ route('bookings.store') }}" class="grid grid-cols-1 md:grid-cols-2 gap-5" id="booking-create-form">
                        @csrf

                        <div>
                            <label for="event_name" class="block text-sm font-medium text-slate-700 mb-1">
                                Nama Kegiatan / Acara <span class="text-red-600">*</span>
                            </label>
                            <input id="event_name" type="text" name="event_name" value="{{ old('event_name') }}" required
                                placeholder="Contoh: Seminar Teknologi Informasi / Rapat Kerja HMTIF"
                                class="w-full rounded-lg border-slate-300 shadow-sm text-sm focus:border-red-800 focus:ring-red-800">
                        </div>

                        <div>
                            <label for="prodi" class="block text-sm font-medium text-slate-700 mb-1">
                                Program Studi / Organisasi / Unit <span class="text-red-600">*</span>
                            </label>
                            <input id="prodi" type="text" name="prodi" value="{{ old('prodi', Auth::user()->organisasi_unit) }}" required
                                placeholder="Contoh: Teknik Informatika / HMTIF"
                                class="w-full rounded-lg border-slate-300 shadow-sm text-sm focus:border-red-800 focus:ring-red-800">
                        </div>

                        <!-- Rekomendasi Ruangan AI (opsional, form manual tetap berfungsi penuh) -->
                        <div class="md:col-span-2 p-4 rounded-xl bg-indigo-50/60 border border-indigo-200" id="ai-recommend-card"
                            data-url="{{ route('ai.recommendRoom') }}">
                            <p class="text-xs font-semibold uppercase tracking-wide text-indigo-900">Rekomendasi Ruangan AI</p>
                            <p class="text-xs text-slate-600 mt-0.5">
                                Bingung memilih ruangan? Isi dulu tanggal, jam mulai, durasi, dan jumlah peserta di bawah, lalu ceritakan kebutuhan acaramu. AI hanya memilih dari ruangan yang sudah kosong pada waktu tersebut.
                            </p>
                            <div class="mt-3 flex flex-col sm:flex-row gap-2">
                                <input id="ai-kebutuhan" type="text" maxlength="500"
                                    placeholder="Contoh: Rapat koordinasi 25 orang, butuh proyektor dan papan tulis"
                                    class="flex-1 rounded-lg border-slate-300 shadow-sm text-sm focus:border-indigo-700 focus:ring-indigo-700">
                                <button type="button" id="ai-recommend-btn"
                                    class="px-4 py-2 bg-indigo-700 hover:bg-indigo-800 text-white text-sm font-semibold rounded-lg shadow-sm transition whitespace-nowrap">
                                    Minta Rekomendasi AI
                                </button>
                            </div>
                            <div id="ai-recommend-result" class="hidden mt-3 p-3 rounded-lg text-sm" role="status" aria-live="polite"></div>
                        </div>

                        <div>
                            <label for="room_id" class="block text-sm font-medium text-slate-700 mb-1">
                                Pilih Ruangan <span class="text-red-600">*</span>
                            </label>
                            <select id="room_id" name="room_id" required
                                class="w-full rounded-lg border-slate-300 shadow-sm text-sm focus:border-red-800 focus:ring-red-800">
                                <option value="">-- Pilih Ruangan --</option>
                                @foreach($rooms as $room)
                                    <option value="{{ $room->id }}"
                                        {{ (int) old('room_id') === $room->id ? 'selected' : '' }}
                                        {{ $room->status_ruangan === 'perbaikan' ? 'disabled' : '' }}>
                                        {{ $room->kode_ruangan }} - {{ $room->nama_ruangan }} ({{ $room->gedung_lantai }}, Kapasitas {{ $room->kapasitas }} org){{ $room->status_ruangan === 'perbaikan' ? ' [Dalam Perbaikan]' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="participant_count" class="block text-sm font-medium text-slate-700 mb-1">
                                Perkiraan Jumlah Peserta <span class="text-red-600">*</span>
                            </label>
                            <input id="participant_count" type="number" name="participant_count" min="1" value="{{ old('participant_count', 30) }}" required
                                class="w-full rounded-lg border-slate-300 shadow-sm text-sm focus:border-red-800 focus:ring-red-800">
                        </div>

                        <div>
                            <label for="booking_date" class="block text-sm font-medium text-slate-700 mb-1">
                                Tanggal Peminjaman <span class="text-red-600">*</span>
                            </label>
                            <input id="booking_date" type="date" name="booking_date"
                                min="{{ $minBookingDate }}"
                                value="{{ old('booking_date', $minBookingDate) }}" required
                                class="w-full rounded-lg border-slate-300 shadow-sm text-sm focus:border-red-800 focus:ring-red-800">
                            <p class="text-xs text-slate-500 mt-1">
                                Pengajuan minimal 3 hari sebelum tanggal kegiatan (H-3).
                            </p>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="start_time" class="block text-sm font-medium text-slate-700 mb-1">
                                    Jam Mulai <span class="text-red-600">*</span>
                                </label>
                                <select id="start_time" name="start_time" required
                                    class="w-full rounded-lg border-slate-300 shadow-sm text-sm focus:border-red-800 focus:ring-red-800">
                                    @foreach($startTimeOptions as $timeOption)
                                        <option value="{{ $timeOption }}" {{ old('start_time', '09:00') === $timeOption ? 'selected' : '' }}>
                                            {{ $timeOption }} WIB
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label for="duration_hours" class="block text-sm font-medium text-slate-700 mb-1">
                                    Durasi Peminjaman <span class="text-red-600">*</span>
                                </label>
                                <select id="duration_hours" name="duration_hours" required
                                    class="w-full rounded-lg border-slate-300 shadow-sm text-sm focus:border-red-800 focus:ring-red-800">
                                    @foreach($durationOptions as $dur)
                                        <option value="{{ $dur }}" {{ (int) old('duration_hours', 2) === $dur ? 'selected' : '' }}>
                                            {{ $dur }} Jam
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <!-- Preview Otomatis Jam Selesai & Buffer 20 Menit -->
                        <div class="md:col-span-2 p-4 rounded-xl bg-slate-50 border border-slate-200" id="booking-time-preview">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-wide text-red-900">
                                        Ringkasan Waktu &amp; Buffer Ruangan
                                    </p>
                                    <p class="text-sm text-slate-800 mt-1" id="preview-main-text">
                                        Jam kegiatan: <strong>09:00 - 11:00 WIB</strong> (Durasi 2 jam)
                                    </p>
                                    <p class="text-xs text-slate-600 mt-0.5" id="preview-buffer-text">
                                        Ditambah <strong>buffer 20 menit</strong> di akhir peminjaman (11:00 - 11:20 WIB) untuk persiapan/pembersihan ruangan.
                                    </p>
                                </div>
                                <div class="text-right">
                                    <span class="inline-block px-3 py-1 rounded-lg bg-red-50 border border-red-200 text-xs font-semibold text-red-900" id="preview-end-badge">
                                        Selesai: 11:00 WIB (+20m buffer s/d 11:20)
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="md:col-span-2">
                            <label for="equipment_needed" class="block text-sm font-medium text-slate-700 mb-1">
                                Kebutuhan Perlengkapan / Fasilitas (Opsional)
                            </label>
                            <input id="equipment_needed" type="text" name="equipment_needed" value="{{ old('equipment_needed') }}"
                                placeholder="Contoh: Proyektor, 2 Mic Wireless, Kabel HDMI, Sound System"
                                class="w-full rounded-lg border-slate-300 shadow-sm text-sm focus:border-red-800 focus:ring-red-800">
                        </div>

                        <div class="md:col-span-2">
                            <label for="description" class="block text-sm font-medium text-slate-700 mb-1">
                                Deskripsi &amp; Tujuan Kegiatan <span class="text-red-600">*</span>
                            </label>
                            <textarea id="description" name="description" rows="3" required
                                placeholder="Jelaskan secara singkat agenda, susunan acara, serta kebutuhan penggunaan ruangan..."
                                class="w-full rounded-lg border-slate-300 shadow-sm text-sm focus:border-red-800 focus:ring-red-800">{{ old('description') }}</textarea>
                        </div>

                        <div class="md:col-span-2 flex justify-end">
                            <button type="submit" id="submit-booking-btn"
                                class="px-6 py-2.5 bg-red-800 hover:bg-red-900 text-white text-sm font-semibold rounded-lg shadow-sm transition">
                                Kirim Pengajuan Peminjaman
                            </button>
                        </div>
                    </form>
                </div>
            @endif

            <!-- Daftar Pengajuan -->
            <div class="bg-white p-6 rounded-xl shadow-sm border border-slate-200">
                <h3 class="text-lg font-semibold text-red-900 mb-4">
                    {{ Auth::user()->role === 'mahasiswa' ? 'Riwayat Pengajuan Saya' : 'Daftar Seluruh Pengajuan Peminjaman' }}
                </h3>

                @if($bookings->isEmpty())
                    <p class="text-sm text-slate-500">Belum ada data pengajuan peminjaman.</p>
                @else
                    <div class="space-y-3">
                        @foreach($bookings as $item)
                            @php
                                $bufferUntil = \Carbon\Carbon::createFromFormat('H:i:s', strlen($item->end_time) === 5 ? $item->end_time . ':00' : $item->end_time)
                                    ->addMinutes(20)
                                    ->format('H:i');
                            @endphp
                            <div class="p-4 rounded-xl border {{ $item->status === 'force_cancelled' ? 'border-red-300 bg-red-50/40' : 'border-slate-200 bg-slate-50/60' }}">
                                <div class="flex flex-wrap justify-between items-start gap-2">
                                    <div>
                                        <span class="font-semibold text-slate-900">{{ $item->event_name }}</span>
                                        <span class="text-xs text-slate-500 ml-2">({{ $item->booking_date->translatedFormat('d M Y') }})</span>
                                    </div>
                                    <x-booking-status-badge :status="$item->status" />
                                </div>
                                <p class="text-sm text-red-800 font-medium mt-1">
                                    Ruang: {{ $item->room?->nama_ruangan ?? 'Ruangan' }} ({{ $item->room?->kode_ruangan ?? '-' }}) • {{ $item->prodi }}
                                </p>
                                <p class="text-xs text-slate-600 mt-1">
                                    Waktu: {{ substr($item->start_time, 0, 5) }} - {{ substr($item->end_time, 0, 5) }} WIB
                                    ({{ $item->duration_hours }} jam, buffer s/d {{ $bufferUntil }})
                                    • Peserta: {{ $item->participant_count }} orang
                                    @if(Auth::user()->role === 'pihak_kampus')
                                        • Pemohon: {{ $item->user?->name ?? 'Pengguna dihapus' }}
                                    @endif
                                </p>
                                @if($item->admin_note)
                                    <p class="text-xs text-slate-600 mt-1">Catatan Kampus: {{ $item->admin_note }}</p>
                                @endif

                                @if($item->status === 'force_cancelled' && $item->cancel_reason)
                                    <div class="mt-2 p-2.5 rounded-lg bg-red-50 border border-red-300 text-xs text-red-900">
                                        <span class="font-semibold">Dibatalkan oleh Pihak Kampus:</span>
                                        {{ $item->cancel_reason }}
                                    </div>
                                @endif

                                <x-force-cancel-form :booking="$item" />
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

        </div>
    </div>

    <script>
        (function () {
            const startSelect = document.getElementById('start_time');
            const durationSelect = document.getElementById('duration_hours');
            const mainText = document.getElementById('preview-main-text');
            const bufferText = document.getElementById('preview-buffer-text');
            const endBadge = document.getElementById('preview-end-badge');
            const previewBox = document.getElementById('booking-time-preview');
            const submitBtn = document.getElementById('submit-booking-btn');

            if (!startSelect || !durationSelect) return;

            function formatMinutes(totalMins) {
                const hh = String(Math.floor(totalMins / 60) % 24).padStart(2, '0');
                const mm = String(totalMins % 60).padStart(2, '0');
                return `${hh}:${mm}`;
            }

            function updatePreview() {
                const [h, m] = startSelect.value.split(':').map(Number);
                const duration = parseInt(durationSelect.value, 10);
                const startMins = h * 60 + m;
                const endMins = startMins + duration * 60;
                const bufferMins = endMins + 20;

                const startStr = formatMinutes(startMins);
                const endStr = formatMinutes(endMins);
                const bufferStr = formatMinutes(bufferMins);

                if (endMins >= 24 * 60) {
                    previewBox.classList.remove('bg-slate-50', 'border-slate-200');
                    previewBox.classList.add('bg-red-50', 'border-red-300');
                    mainText.innerHTML = `<span class="text-red-800 font-semibold">Waktu selesai melewati tengah malam (24:00).</span>`;
                    bufferText.textContent = 'Silakan pilih jam mulai yang lebih awal atau durasi yang lebih singkat agar kegiatan selesai pada hari yang sama.';
                    endBadge.textContent = 'Melewati batas hari';
                    if (submitBtn) submitBtn.disabled = true;
                    if (submitBtn) submitBtn.classList.add('opacity-50', 'cursor-not-allowed');
                } else {
                    previewBox.classList.remove('bg-red-50', 'border-red-300');
                    previewBox.classList.add('bg-slate-50', 'border-slate-200');
                    mainText.innerHTML = `Jam kegiatan: <strong>${startStr} - ${endStr} WIB</strong> (Durasi ${duration} jam)`;
                    bufferText.innerHTML = `Ditambah <strong>buffer 20 menit</strong> di akhir peminjaman (${endStr} - ${bufferStr} WIB) untuk persiapan/pembersihan ruangan.`;
                    endBadge.textContent = `Selesai: ${endStr} WIB (+20m buffer s/d ${bufferStr})`;
                    if (submitBtn) submitBtn.disabled = false;
                    if (submitBtn) submitBtn.classList.remove('opacity-50', 'cursor-not-allowed');
                }
            }

            startSelect.addEventListener('change', updatePreview);
            durationSelect.addEventListener('change', updatePreview);
            updatePreview();
        })();
    </script>

    <script>
        (function () {
            const card = document.getElementById('ai-recommend-card');
            if (!card) return;

            const btn = document.getElementById('ai-recommend-btn');
            const input = document.getElementById('ai-kebutuhan');
            const result = document.getElementById('ai-recommend-result');
            const roomSelect = document.getElementById('room_id');
            const equipmentInput = document.getElementById('equipment_needed');
            const csrf = document.querySelector('#booking-create-form input[name="_token"]').value;

            const tones = {
                success: ['bg-emerald-50', 'border', 'border-emerald-300', 'text-emerald-900'],
                warning: ['bg-amber-50', 'border', 'border-amber-300', 'text-amber-900'],
                loading: ['bg-white', 'border', 'border-indigo-200', 'text-slate-700'],
            };

            function showResult(tone, title, message) {
                result.className = 'mt-3 p-3 rounded-lg text-sm ' + tones[tone].join(' ');
                result.replaceChildren();
                const strong = document.createElement('p');
                strong.className = 'font-semibold';
                strong.textContent = title;
                result.appendChild(strong);
                if (message) {
                    const p = document.createElement('p');
                    p.className = 'mt-0.5';
                    p.textContent = message;
                    result.appendChild(p);
                }
            }

            async function requestRecommendation() {
                const kebutuhan = input.value.trim();
                if (kebutuhan.length < 5) {
                    showResult('warning', 'Kebutuhan belum diisi', 'Tulis kebutuhan acaramu terlebih dahulu (minimal 5 karakter).');
                    input.focus();
                    return;
                }

                const jamMulai = document.getElementById('start_time').value;
                const [h, m] = jamMulai.split(':').map(Number);
                const endMins = h * 60 + m + parseInt(document.getElementById('duration_hours').value, 10) * 60;

                if (endMins >= 24 * 60) {
                    showResult('warning', 'Waktu selesai melewati tengah malam', 'Pilih jam mulai yang lebih awal atau durasi yang lebih singkat.');
                    return;
                }

                const jamSelesai = String(Math.floor(endMins / 60)).padStart(2, '0') + ':' + String(endMins % 60).padStart(2, '0');

                const payload = {
                    tanggal: document.getElementById('booking_date').value,
                    jam_mulai: jamMulai,
                    jam_selesai: jamSelesai,
                    jumlah_peserta: parseInt(document.getElementById('participant_count').value, 10) || null,
                    kebutuhan: kebutuhan,
                };

                btn.disabled = true;
                btn.classList.add('opacity-50', 'cursor-not-allowed');
                showResult('loading', 'AI sedang memilih ruangan...', 'Mohon tunggu, proses ini bisa memakan waktu beberapa detik.');

                const controller = new AbortController();
                const timer = setTimeout(() => controller.abort(), 40000);

                try {
                    const response = await fetch(card.dataset.url, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrf,
                        },
                        body: JSON.stringify(payload),
                        signal: controller.signal,
                    });

                    const data = await response.json().catch(() => ({}));

                    if (response.status === 422) {
                        const firstError = data.errors ? Object.values(data.errors)[0][0] : data.message;
                        showResult('warning', 'Isian belum lengkap', firstError);
                    } else if (response.status === 429) {
                        showResult('warning', 'Terlalu banyak permintaan', 'Tunggu sebentar lalu coba lagi, atau pilih ruangan secara manual.');
                    } else if (response.status === 419) {
                        showResult('warning', 'Sesi habis', 'Muat ulang halaman ini lalu coba lagi.');
                    } else if (response.status === 419) {
                        showResult('warning', 'Sesi habis', 'Muat ulang halaman ini lalu coba lagi.');
                    } else if (data.status === 'success') {
                        const option = roomSelect.querySelector('option[value="' + data.recommended_room_id + '"]');
                        if (option && !option.disabled) {
                            roomSelect.value = String(data.recommended_room_id);
                            roomSelect.dispatchEvent(new Event('change', { bubbles: true }));
                            roomSelect.classList.add('ring-2', 'ring-indigo-500');
                            setTimeout(() => roomSelect.classList.remove('ring-2', 'ring-indigo-500'), 2500);
                        }

                        let extraInfo = ' (Dropdown ruangan sudah dipilihkan, kamu tetap bisa menggantinya.)';
                        if (equipmentInput && Array.isArray(data.equipment_list) && data.equipment_list.length > 0) {
                            equipmentInput.value = data.equipment_list.join(', ');
                            equipmentInput.dispatchEvent(new Event('input', { bubbles: true }));
                            equipmentInput.classList.add('ring-2', 'ring-indigo-500');
                            setTimeout(() => equipmentInput.classList.remove('ring-2', 'ring-indigo-500'), 2500);
                            extraInfo = ' (Dropdown ruangan & kebutuhan perlengkapan sudah diisi otomatis, kamu tetap bisa mengubahnya.)';
                        }

                        showResult('success', 'Rekomendasi: ' + data.room_name, data.reason + extraInfo);
                    } else {
                        showResult('warning', 'Belum ada rekomendasi', data.message || 'Silakan pilih ruangan secara manual.');
                    }
                } catch (e) {
                    showResult('warning', 'Asisten AI tidak dapat dihubungi', 'Silakan pilih ruangan secara manual pada dropdown di atas.');
                } finally {
                    clearTimeout(timer);
                    btn.disabled = false;
                    btn.classList.remove('opacity-50', 'cursor-not-allowed');
                }
            }

            btn.addEventListener('click', requestRecommendation);
            input.addEventListener('keydown', function (event) {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    requestRecommendation();
                }
            });
        })();
    </script>
</x-app-layout>
