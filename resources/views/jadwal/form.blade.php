@extends('layouts.app')
@section('title', 'Form Jadwal — LARAS')
@section('content')
<main class="mx-auto max-w-2xl p-6">
    <h1 class="text-2xl font-semibold">{{ $jadwal->exists ? 'Ubah jadwal' : 'Buat jadwal' }}</h1>
    @if ($errors->any())
        <ul role="alert" class="my-4 text-red-700">
            @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    @endif
    <form class="mt-6 grid gap-4" method="POST" action="{{ $jadwal->exists ? route('admin.update.jadwal', $jadwal) : route(auth()->user()->role === 'admin' ? 'admin.store.jadwal' : 'mahasiswa.create.pengajuan.jadwal') }}">
        @csrf
        @if ($jadwal->exists) @method('PUT') @endif
        <label>Pengajuan
            <select name="id_pengajuan" required>
                @foreach ($pengajuans as $item)
                    <option value="{{ $item->id }}" @selected(old('id_pengajuan', $jadwal->id_pengajuan) == $item->id)>{{ $item->judul_penelitian }} · {{ ucfirst($item->jenis_pengajuan) }}</option>
                @endforeach
            </select>
        </label>
        <label>Tanggal <input type="date" name="tanggal_jadwal" required value="{{ old('tanggal_jadwal', $jadwal->tanggal_jadwal) }}"></label>
        @foreach (['waktu_mulai' => 'Jam mulai', 'waktu_selesai' => 'Jam selesai'] as $field => $label)
            <label>{{ $label }} <input type="time" required name="{{ $field }}" value="{{ old($field, substr($jadwal->$field ?? '', 0, 5)) }}"></label>
        @endforeach
        <label>Kode ruang <input name="lokasi_jadwal" list="ruangans" required maxlength="255" value="{{ old('lokasi_jadwal', $jadwal->lokasi_jadwal) }}"></label>
        <datalist id="ruangans">
            @foreach ($ruangans as $room)<option value="{{ $room->kode_ruangan }}"></option>@endforeach
        </datalist>
        <label>Dosen penanggung jawab
            <select name="id_dosen" required>
                @foreach ($dosens as $dosen)
                    <option value="{{ $dosen->id }}" @selected(old('id_dosen', $jadwal->id_dosen) == $dosen->id)>{{ $dosen->nama_dosen }}</option>
                @endforeach
            </select>
        </label>
        <input type="hidden" name="pembimbing_hadir" value="0">
        <label><input type="checkbox" name="pembimbing_hadir" value="1" @checked(old('pembimbing_hadir', $jadwal->pembimbing_hadir))> Pembimbing hadir (wajib untuk seminar proposal)</label>
        <button class="btn-primary" type="submit">Simpan jadwal</button>
    </form>
</main>
@endsection
