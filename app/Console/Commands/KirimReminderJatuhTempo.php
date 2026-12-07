<?php

namespace App\Console\Commands;

use App\Mail\ReminderJatuhTempoMail;
use App\Models\PinjamDetail;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class KirimReminderJatuhTempo extends Command
{
    protected $signature = 'perpustakaan:reminder-jatuh-tempo';

    protected $description = 'Kirim email pengingat jatuh tempo H-1 kepada anggota perpustakaan';

    public function handle(): int
    {
        $besok = now()->addDay()->format('Y-m-d');

        $pinjamanBesok = PinjamDetail::query()
            ->where('status', 'Pinjam')
            ->whereDate('tgl_kembali', $besok)
            ->with(['pinjam.anggota', 'buku'])
            ->get();

        if ($pinjamanBesok->isEmpty()) {
            $this->info("Tidak ada pinjaman buku yang jatuh tempo besok ({$besok}).");

            return self::SUCCESS;
        }

        $sentCount = 0;

        foreach ($pinjamanBesok as $detail) {
            $anggota = $detail->pinjam->anggota;

            if ($anggota && $anggota->email) {
                try {
                    Mail::to($anggota->email)->send(new ReminderJatuhTempoMail($detail));
                    $this->line("Pengingat terkirim ke: {$anggota->nama} ({$anggota->email}) — Buku: {$detail->buku->judul_buku}");
                    $sentCount++;
                } catch (\Throwable $e) {
                    $this->error("Gagal mengirim email ke {$anggota->email}: " . $e->getMessage());
                }
            }
        }

        $this->info("Selesai: {$sentCount} email pengingat berhasil dikirim.");

        return self::SUCCESS;
    }
}
