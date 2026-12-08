@props(['rooms'])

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
                    <th class="px-4 py-2.5 text-left font-medium text-slate-600">Status</th>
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
                        <td class="px-4 py-2.5">
                            <span class="text-xs px-2 py-0.5 rounded font-medium {{ $room->status_ruangan === 'tersedia' ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800' }}">
                                {{ ucfirst($room->status_ruangan) }}
                            </span>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
