<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="font-bold text-xl text-red-900 leading-tight">
                    Notifikasi Aktivitas — JEMANGPUS
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Pantau seluruh pembaruan status pengajuan, permintaan revisi, dan verifikasi peminjaman ruangan.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if($unreadCount > 0)
                    <form method="POST" action="{{ route('notifications.readAll') }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit"
                            class="inline-flex items-center px-4 py-2 bg-red-800 hover:bg-red-900 text-white text-xs sm:text-sm font-medium rounded-lg shadow-sm transition">
                            Tandai semua sudah dibaca
                        </button>
                    </form>
                @endif

                <a href="{{ route('dashboard') }}"
                    class="inline-flex items-center px-3.5 py-2 border border-slate-300 rounded-lg text-xs sm:text-sm font-medium text-slate-700 bg-white hover:bg-slate-50 transition">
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

            <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="px-6 py-4 bg-slate-50/80 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <svg class="w-5 h-5 text-red-800" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                        </svg>
                        <h3 class="text-base font-semibold text-red-900">
                            Semua Notifikasi ({{ $notifications->count() }})
                        </h3>
                        @if($unreadCount > 0)
                            <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-red-800 text-white">
                                {{ $unreadCount }} belum dibaca
                            </span>
                        @else
                            <span class="px-2.5 py-0.5 text-xs font-medium rounded-full bg-slate-200 text-slate-600">
                                Semua terbaca
                            </span>
                        @endif
                    </div>

                    @if($unreadCount > 0)
                        <form method="POST" action="{{ route('notifications.readAll') }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit"
                                class="text-xs font-semibold text-red-800 hover:text-red-950 underline underline-offset-2">
                                Tandai semua sudah dibaca
                            </button>
                        </form>
                    @endif
                </div>

                <div class="p-4 sm:p-6">
                    @if($notifications->isEmpty())
                        <div class="py-10 text-center">
                            <p class="text-sm text-slate-500">Belum ada notifikasi untuk akun Anda.</p>
                        </div>
                    @else
                        <div class="space-y-3">
                            @foreach($notifications as $notif)
                                @php
                                    $typeColor = match ($notif->type) {
                                        'approved' => 'bg-emerald-100 text-emerald-800',
                                        'revisi' => 'bg-orange-100 text-orange-800',
                                        'rejected' => 'bg-red-100 text-red-800',
                                        'expired' => 'bg-slate-200 text-slate-700',
                                        default => 'bg-blue-100 text-blue-800',
                                    };
                                @endphp
                                <div class="p-4 rounded-xl border transition {{ $notif->is_read ? 'bg-white border-slate-200 opacity-85' : 'bg-red-50/50 border-red-200' }}">
                                    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                                        <div class="space-y-1.5">
                                            <div class="flex flex-wrap items-center gap-2">
                                                @if(!$notif->is_read)
                                                    <span class="w-2 h-2 rounded-full bg-red-700 inline-block"></span>
                                                @endif
                                                <span class="text-xs font-semibold px-2 py-0.5 rounded {{ $typeColor }}">
                                                    {{ strtoupper(str_replace('_', ' ', $notif->type)) }}
                                                </span>
                                                <span class="font-semibold text-sm text-slate-900">{{ $notif->title }}</span>
                                                <span class="text-xs text-slate-400">
                                                    {{ $notif->created_at->translatedFormat('d M Y, H:i') }} WIB ({{ $notif->created_at->diffForHumans() }})
                                                </span>
                                            </div>
                                            <p class="text-sm text-slate-700">{{ $notif->message }}</p>
                                        </div>

                                        @if(!$notif->is_read)
                                            <form method="POST" action="{{ route('notifications.read', $notif->id) }}" class="shrink-0">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit"
                                                    class="px-3.5 py-1.5 text-xs font-medium rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-100 transition">
                                                    Tandai dibaca
                                                </button>
                                            </form>
                                        @else
                                            <span class="shrink-0 text-xs text-slate-400 font-medium">Sudah dibaca</span>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
