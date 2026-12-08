<ul class="space-y-2">
    @foreach ($rekap['panel'] as $role => $anggota)
        <li>
            {{ ucfirst($role) }} · {{ $anggota['dosen'] ?? 'Belum ditetapkan' }}
            @if ($anggota['lengkap'])
                · {{ number_format($anggota['nilai'], 2) }} · {{ ucfirst($anggota['keputusan']) }}
                @if (filled($anggota['catatan']))
                    <p>Catatan revisi: {{ $anggota['catatan'] }}</p>
                @endif
            @else
                · Belum mengisi
            @endif
        </li>
    @endforeach
</ul>
