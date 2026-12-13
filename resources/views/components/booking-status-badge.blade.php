@props(['status'])

@php
    $styles = [
        'pending' => 'bg-amber-100 text-amber-800 border-amber-200',
        'revisi' => 'bg-orange-100 text-orange-800 border-orange-200',
        'approved' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
        'rejected' => 'bg-red-100 text-red-800 border-red-200',
        'force_cancelled' => 'bg-red-600 text-white border-red-700',
        'expired' => 'bg-slate-200 text-slate-700 border-slate-300',
    ];

    $labels = [
        'pending' => 'Menunggu Verifikasi',
        'revisi' => 'Perlu Revisi',
        'approved' => 'Disetujui',
        'rejected' => 'Ditolak',
        'force_cancelled' => 'Dibatalkan Kampus',
        'expired' => 'Hangus (Expired)',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-semibold uppercase border ' . ($styles[$status] ?? 'bg-slate-100 text-slate-700 border-slate-200')]) }}>
    {{ $labels[$status] ?? strtoupper($status) }}
</span>
