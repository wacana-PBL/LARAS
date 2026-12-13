<?php

namespace App\Mail;

use App\Models\BeritaAcara;
use App\Models\Pengajuan;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

class BeritaAcaraTerbitMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Pengajuan $pengajuan,
        public BeritaAcara $berita,
        public string $jenis,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Berita Acara '.$this->jenis.' - '.$this->pengajuan->mahasiswa?->nama_mahasiswa,
        );
    }

    public function content(): Content
    {
        $jadwal = $this->pengajuan->jadwal;

        return new Content(
            view: 'mail.berita-acara-terbit',
            with: [
                'nama' => $this->pengajuan->mahasiswa?->nama_mahasiswa ?? 'Mahasiswa',
                'nim' => $this->pengajuan->mahasiswa?->nim ?? '-',
                'jenis' => $this->jenis,
                'nomor' => $this->berita->nomor,
                'judul' => $this->pengajuan->judul_penelitian,
                'tanggal' => $jadwal?->tanggal_jadwal?->locale('id')->translatedFormat('l, j F Y'),
                'nilai' => $this->berita->nilai_akhir,
                'keputusan' => $this->berita->keputusan,
                'tautan' => route('mahasiswa.dashboard'),
            ],
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        $disk = Storage::disk('local');

        if (! $this->berita->file_path || ! $disk->exists($this->berita->file_path)) {
            return [];
        }

        return [
            Attachment::fromPath($disk->path($this->berita->file_path))
                ->as($this->berita->nomor.'.pdf')
                ->withMime('application/pdf'),
        ];
    }
}
