<?php

namespace App\Console\Commands;

use App\Services\PengingatKgbService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class KirimPengingatKgbCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'kgb:kirim-pengingat {--date= : Tanggal simulasi dalam format YYYY-MM-DD}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Menjalankan proses pengingat KGB berkala untuk pegawai yang mendekati target TMT';

    /**
     * Execute the console command.
     */
    public function handle(PengingatKgbService $service): int
    {
        $dateOption = $this->option('date');
        $simulatedDate = null;

        if ($dateOption) {
            try {
                $simulatedDate = Carbon::createFromFormat('Y-m-d', $dateOption);
            } catch (\Exception $e) {
                $this->error("Format tanggal tidak valid. Gunakan format YYYY-MM-DD.");
                return Command::FAILURE;
            }
        }

        $tanggalAcuan = $simulatedDate ?? Carbon::today();
        $this->info("Menjalankan pengingat KGB dengan tanggal acuan: " . $tanggalAcuan->toDateString());

        $hasil = $service->prosesPengingat($simulatedDate);

        $this->table(
            ['Metrik', 'Jumlah'],
            [
                ['Total Pegawai Diproses', $hasil['diproses']],
                ['Pengingat Dikirim', $hasil['dikirim']],
                ['Dilewati (Sudah Diingatkan/Pengajuan Aktif/Belum Waktunya)', $hasil['dilewati']],
                ['Dasar TMT Kosong', $hasil['tmt_kosong']],
            ]
        );

        if (!empty($hasil['detail'])) {
            $this->info("Detail notifikasi yang dikirim:");
            $this->table(['NIP', 'Target TMT', 'Jadwal Pengingat'], $hasil['detail']);
        }

        return Command::SUCCESS;
    }
}
