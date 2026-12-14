<ul class="grid grid-cols-1 md:grid-cols-2 gap-3">
    @foreach ($rekap['panel'] as $role => $anggota)
        <li class="border border-gray-200 rounded-xl p-4 bg-gray-50/60 space-y-1.5">
            <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                <span class="font-bold text-gray-900">
                    {{ ucfirst($role) }} &middot; {{ $anggota['dosen'] ?? 'Belum ditetapkan' }}
                </span>

                @if ($anggota['lengkap'])
                    <span class="font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 rounded-full">
                        {{ number_format($anggota['nilai'], 2, ',', '.') }} &middot; {{ ucfirst($anggota['keputusan']) }}
                    </span>
                @else
                    <span class="font-medium text-gray-500 bg-white border border-gray-200 px-2.5 py-0.5 rounded-full">
                        Belum mengisi
                    </span>
                @endif
            </div>

            @if ($anggota['lengkap'] && filled($anggota['catatan']))
                <p class="text-xs text-gray-600 pt-1">Catatan revisi: {{ $anggota['catatan'] }}</p>
            @endif
        </li>
    @endforeach
</ul>