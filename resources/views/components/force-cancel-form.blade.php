@props(['booking'])

@if(Auth::user()->role === 'pihak_kampus' && $booking->status === 'approved')
    <div x-data="{ openForceCancel: false }" class="mt-4 pt-3 border-t border-emerald-200">
        <button type="button" @click="openForceCancel = true"
            class="px-3.5 py-1.5 bg-red-700 hover:bg-red-800 text-white text-xs font-semibold rounded-lg shadow-sm transition">
            Force Cancel
        </button>

        <!-- Modal Konfirmasi Force Cancel -->
        <div x-show="openForceCancel" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4"
            role="dialog" aria-modal="true" aria-labelledby="force-cancel-title-{{ $booking->id }}">
            <div class="absolute inset-0 bg-slate-900/60" @click="openForceCancel = false"></div>

            <div class="relative w-full max-w-lg bg-white rounded-xl shadow-xl border border-red-200 p-5">
                <h4 id="force-cancel-title-{{ $booking->id }}" class="text-base font-semibold text-red-900">
                    Force Cancel Peminjaman
                </h4>
                <p class="text-xs text-slate-600 mt-1">
                    Peminjaman <strong>{{ $booking->event_name }}</strong>
                    ({{ $booking->room?->nama_ruangan ?? 'Ruangan' }}) akan dibatalkan sepihak.
                    Slot ruangan akan terbuka kembali dan alasan pembatalan akan terlihat oleh mahasiswa.
                </p>

                <form method="POST" action="{{ route('bookings.forceCancel', $booking->id) }}" class="mt-4 space-y-3">
                    @csrf
                    @method('PATCH')

                    <div>
                        <label for="cancel_reason_{{ $booking->id }}" class="block text-xs font-medium text-slate-700 mb-1">
                            Alasan Pembatalan <span class="text-red-600">*</span>
                        </label>
                        <textarea id="cancel_reason_{{ $booking->id }}" name="cancel_reason" rows="3" required
                            minlength="5" maxlength="1000"
                            placeholder="Contoh: Ruangan dialihkan untuk agenda insidental rektorat."
                            class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-red-800 focus:ring-red-800"></textarea>
                        <p class="text-[11px] text-slate-500 mt-1">Minimal 5 karakter dan wajib diisi.</p>
                        @error('cancel_reason')
                            <p class="text-xs text-red-700 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex flex-wrap justify-end gap-2 pt-1">
                        <button type="button" @click="openForceCancel = false"
                            class="px-3.5 py-1.5 bg-white border border-slate-300 text-slate-700 text-xs font-semibold rounded-lg hover:bg-slate-50 transition">
                            Batal
                        </button>
                        <button type="submit"
                            class="px-3.5 py-1.5 bg-red-700 hover:bg-red-800 text-white text-xs font-semibold rounded-lg shadow-sm transition">
                            Ya, Batalkan Peminjaman
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endif
