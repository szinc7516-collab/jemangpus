<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Peminjaman Ruangan
            </h2>
            <span class="text-sm px-3 py-1 rounded-full bg-indigo-100 text-indigo-800 font-medium">
                {{ Auth::user()->name }} ({{ strtoupper(str_replace('_', ' ', Auth::user()->role)) }})
            </span>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if(session('success'))
                <div class="p-4 rounded-md bg-green-100 border border-green-300 text-green-800 text-sm font-medium">
                    {{ session('success') }}
                </div>
            @endif

            @if(session('error'))
                <div class="p-4 rounded-md bg-red-100 border border-red-300 text-red-800 text-sm font-medium">
                    {{ session('error') }}
                </div>
            @endif

            @if($errors->any())
                <div class="p-4 rounded-md bg-red-100 border border-red-300 text-red-800 text-sm">
                    <ul class="list-disc list-inside">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Form Pengajuan (Khusus Mahasiswa) -->
            @if(Auth::user()->role === 'mahasiswa')
                <div class="bg-white p-6 rounded-lg shadow-sm border border-indigo-200">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Ajukan Peminjaman Ruangan Baru</h3>
                    <form method="POST" action="{{ route('bookings.store') }}" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @csrf

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Nama Kegiatan / Perihal</label>
                            <input type="text" name="nama_kegiatan" value="{{ old('nama_kegiatan') }}" required
                                placeholder="Contoh: Rapat Kerja HMTIF"
                                class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Organisasi / Unit / Mata Kuliah</label>
                            <input type="text" name="organisasi_kegiatan" value="{{ old('organisasi_kegiatan', Auth::user()->organisasi_unit) }}" required
                                placeholder="Contoh: HMTIF / Tugas Kuliah"
                                class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Tanggal Peminjaman</label>
                            <input type="date" name="tanggal_pinjam" value="{{ old('tanggal_pinjam', now()->toDateString()) }}" required
                                class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Kontak WhatsApp Aktif</label>
                            <input type="text" name="kontak_peminjam" value="{{ old('kontak_peminjam', Auth::user()->no_hp) }}" required
                                placeholder="08xxxxxxxxxx"
                                class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Jam Mulai</label>
                            <input type="time" name="jam_mulai" value="{{ old('jam_mulai') }}" required
                                class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Jam Selesai</label>
                            <input type="time" name="jam_selesai" value="{{ old('jam_selesai') }}" required
                                class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        </div>

                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Pilih Ruangan (Bisa centang lebih dari satu kalau butuh ruangan digabung)
                            </label>
                            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-2">
                                @foreach($rooms as $room)
                                    <label class="flex items-center space-x-2 p-2 border rounded-md hover:bg-gray-50 cursor-pointer text-sm">
                                        <input type="checkbox" name="room_ids[]" value="{{ $room->id }}"
                                            {{ is_array(old('room_ids')) && in_array($room->id, old('room_ids')) ? 'checked' : '' }}
                                            class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                                        <span>{{ $room->nama_ruangan }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <div class="md:col-span-2 flex justify-end">
                            <button type="submit"
                                class="px-5 py-2.5 bg-indigo-600 text-white text-sm font-medium rounded-md hover:bg-indigo-700">
                                Kirim Pengajuan Peminjaman
                            </button>
                        </div>
                    </form>
                </div>
            @endif

            <!-- Daftar Pengajuan & Approval -->
            <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">
                    {{ Auth::user()->role === 'mahasiswa' ? 'Riwayat Pengajuan Saya' : 'Daftar Pengajuan Peminjaman Masuk' }}
                </h3>

                @if($bookings->isEmpty())
                    <p class="text-sm text-gray-500">Belum ada data pengajuan peminjaman.</p>
                @else
                    <div class="space-y-3">
                        @foreach($bookings as $item)
                            <div class="p-4 rounded-md border border-gray-200 bg-gray-50">
                                <div class="flex justify-between items-start gap-2">
                                    <div>
                                        <span class="font-semibold text-gray-900">{{ $item->nama_kegiatan }}</span>
                                        <span class="text-xs text-gray-500 ml-2">({{ \Carbon\Carbon::parse($item->tanggal_pinjam)->translatedFormat('d M Y') }})</span>
                                    </div>
                                    <span class="text-xs px-2 py-0.5 rounded uppercase font-semibold
                                        {{ $item->status === 'approved' ? 'bg-green-100 text-green-800' : ($item->status === 'rejected' ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800') }}">
                                        {{ $item->status }}
                                    </span>
                                </div>
                                <p class="text-sm text-indigo-700 font-medium mt-1">
                                    Ruang: {{ $item->rooms->pluck('nama_ruangan')->join(', ') }}
                                </p>
                                <p class="text-xs text-gray-600 mt-1">
                                    Waktu: {{ substr($item->jam_mulai, 0, 5) }} - {{ substr($item->jam_selesai, 0, 5) }}
                                    @if(Auth::user()->role === 'pihak_kampus')
                                        | Peminjam: {{ $item->peminjam->name }} ({{ $item->organisasi_kegiatan }}) | WA: {{ $item->kontak_peminjam }}
                                    @endif
                                </p>
                                @if($item->catatan_admin)
                                    <p class="text-xs text-gray-500 mt-1">Catatan Kampus: {{ $item->catatan_admin }}</p>
                                @endif

                                @if(Auth::user()->role === 'pihak_kampus' && $item->status === 'pending')
                                    <form method="POST" action="{{ route('bookings.updateStatus', $item->id) }}" class="mt-3 pt-3 border-t border-gray-200 space-y-2">
                                        @csrf
                                        @method('PATCH')
                                        <input type="text" name="catatan_admin" placeholder="Catatan admin (opsional)"
                                            class="w-full text-xs rounded-md border-gray-300 shadow-sm">
                                        <div class="flex gap-2">
                                            <button type="submit" name="status" value="approved"
                                                class="px-3 py-1 bg-green-600 text-white text-xs font-medium rounded hover:bg-green-700">
                                                Setujui (Approve)
                                            </button>
                                            <button type="submit" name="status" value="rejected"
                                                class="px-3 py-1 bg-red-600 text-white text-xs font-medium rounded hover:bg-red-700">
                                                Tolak (Reject)
                                            </button>
                                        </div>
                                    </form>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>