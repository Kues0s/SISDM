<?php

namespace App\Services;

use App\Models\Pengajuan;
use App\Models\User;
use App\Services\AuditLogService;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanService
{
    /**
     * Ambil data pengajuan KGB dengan status disetujui_verifikator.
     */
    public function getLaporanKgbDisetujui(array $filters): Collection
    {
        $query = Pengajuan::where('STATUS_PENGAJUAN', 'disetujui_verifikator')
            ->with([
                'pegawai.unitKerja',
                'pegawai.jabatan',
                'pegawai.pangkatGolongan',
                'periodePengajuan',
                'detailKgb',
                'approvalLog' => fn ($q) => $q->where('KEPUTUSAN', 'disetujui')
                    ->orderBy('WAKTU', 'desc'),
                'approvalLog.user.pegawai',
            ]);

        if (!empty($filters['id_periode'])) {
            $query->where('ID_PERIODE', $filters['id_periode']);
        }

        if (!empty($filters['id_unit'])) {
            $query->whereHas('pegawai', fn ($q) => $q->where('ID_UNIT', $filters['id_unit']));
        }

        if (!empty($filters['tgl_mulai']) && !empty($filters['tgl_selesai'])) {
            $query->whereBetween('TANGGAL_PENGAJUAN', [
                $filters['tgl_mulai'],
                $filters['tgl_selesai'],
            ]);
        } elseif (!empty($filters['tgl_mulai'])) {
            $query->where('TANGGAL_PENGAJUAN', '>=', $filters['tgl_mulai']);
        } elseif (!empty($filters['tgl_selesai'])) {
            $query->where('TANGGAL_PENGAJUAN', '<=', $filters['tgl_selesai']);
        }

        if (!empty($filters['tmt_diajukan'])) {
            $tmt = $filters['tmt_diajukan'];
            $query->whereHas('detailKgb', fn ($q) => $q->where('TMT_KGB_DIAJUKAN', $tmt));
        }

        return $query->get();
    }

    /**
     * Export laporan KGB disetujui ke file Excel (.xlsx).
     */
    public function exportExcel(User $user, array $filters): StreamedResponse
    {
        $data = $this->getLaporanKgbDisetujui($filters);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('KGB Disetujui');

        // ── Baris 1: Judul ────────────────────────────────────────────────────
        $sheet->mergeCells('A1:O1');
        $sheet->setCellValue('A1', 'DAFTAR KGB YANG DISETUJUI - BNNP KALIMANTAN SELATAN');
        $sheet->getStyle('A1')->applyFromArray([
            'font'      => ['bold' => true, 'size' => 14],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
            ],
        ]);

        // ── Baris 2: Info filter & waktu export ───────────────────────────────
        $sheet->setCellValue(
            'A2',
            'Diekspor oleh: ' . ($user->pegawai->NAMA_PEGAWAI ?? $user->USERNAME)
        );
        $sheet->setCellValue(
            'B2',
            'Waktu: ' . Carbon::now('Asia/Makassar')->format('d/m/Y H:i') . ' WITA'
        );
        $sheet->setCellValue('C2', 'Total data: ' . count($data));

        // ── Baris 3: Separator (kosong) ───────────────────────────────────────
        // (tidak ada action, baris 3 dibiarkan kosong)

        // ── Baris 4: Header kolom ─────────────────────────────────────────────
        $headers = [
            'A' => 'No',
            'B' => 'ID Pengajuan',
            'C' => 'NIP',
            'D' => 'Nama Pegawai',
            'E' => 'Unit Kerja',
            'F' => 'Jabatan',
            'G' => 'Pangkat/Gol. Ruang',
            'H' => 'Periode',
            'I' => 'Tanggal Pengajuan',
            'J' => 'TMT KGB Terakhir',
            'K' => 'TMT KGB Diajukan',
            'L' => 'Gaji Pokok Lama (Rp)',
            'M' => 'Status',
            'N' => 'Waktu Persetujuan',
            'O' => 'Nama Verifikator',
        ];

        foreach ($headers as $col => $label) {
            $sheet->setCellValue("{$col}4", $label);
        }

        $sheet->getStyle('A4:O4')->applyFromArray([
            'font' => ['bold' => true],
        ]);

        // ── Baris 5+: Data ────────────────────────────────────────────────────
        $row = 5;
        $no  = 1;

        foreach ($data as $p) {
            $approvalLog = $p->approvalLog->first();

            $nip = $p->pegawai->NIP ?? '';

            $sheet->setCellValue("A{$row}", $no);
            $sheet->setCellValue("B{$row}", (int) $p->ID_PENGAJUAN);
            $sheet->setCellValueExplicit("C{$row}", $nip, DataType::TYPE_STRING);
            $sheet->setCellValue("D{$row}", $this->sanitize($p->pegawai->NAMA_PEGAWAI ?? ''));
            $sheet->setCellValue("E{$row}", $this->sanitize($p->pegawai->unitKerja->NAMA_UNIT ?? ''));
            $sheet->setCellValue("F{$row}", $this->sanitize($p->pegawai->jabatan->NAMA_JABATAN ?? ''));
            $sheet->setCellValue(
                "G{$row}",
                $this->sanitize(
                    trim(
                        ($p->pegawai->pangkatGolongan->NAMA_PANGKAT ?? '') .
                        ' ' .
                        ($p->pegawai->pangkatGolongan->GOLONGAN_RUANG ?? '')
                    )
                )
            );
            $sheet->setCellValue("H{$row}", $this->sanitize($p->periodePengajuan->NAMA_PERIODE ?? ''));

            $sheet->setCellValueExplicit(
                "I{$row}",
                $p->TANGGAL_PENGAJUAN?->format('d/m/Y') ?? '',
                DataType::TYPE_STRING
            );
            $sheet->setCellValueExplicit(
                "J{$row}",
                $p->detailKgb?->TMT_KGB_TERAKHIR?->format('d/m/Y') ?? '',
                DataType::TYPE_STRING
            );
            $sheet->setCellValueExplicit(
                "K{$row}",
                $p->detailKgb?->TMT_KGB_DIAJUKAN?->format('d/m/Y') ?? '',
                DataType::TYPE_STRING
            );

            $sheet->setCellValue("L{$row}", (int) ($p->detailKgb?->GAJI_POKOK_LAMA ?? 0));

            $sheet->setCellValue("M{$row}", 'Disetujui Verifikator');

            $sheet->setCellValueExplicit(
                "N{$row}",
                $approvalLog?->WAKTU?->format('d/m/Y H:i') ?? '',
                DataType::TYPE_STRING
            );

            $sheet->setCellValue(
                "O{$row}",
                $this->sanitize(
                    $approvalLog?->user?->pegawai?->NAMA_PEGAWAI
                        ?? $approvalLog?->user?->USERNAME
                        ?? '-'
                )
            );

            $row++;
            $no++;
        }

        // ── Auto-size kolom A-O ───────────────────────────────────────────────
        foreach (range('A', 'O') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // ── Audit log ─────────────────────────────────────────────────────────
        AuditLogService::log($user->USER_ID, 'Ekspor laporan KGB disetujui', 'Laporan', null);

        // ── StreamedResponse ──────────────────────────────────────────────────
        $filename = 'KGB_Disetujui_' . Carbon::now('Asia/Makassar')->format('Ymd_His') . '.xlsx';

        return response()->stream(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, 200, [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control'       => 'max-age=0',
        ]);
    }

    /**
     * Cegah CSV/spreadsheet injection dengan menambah apostrof di depan
     * jika nilai dimulai dengan karakter berbahaya (=, +, -, @).
     */
    private function sanitize(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@'], true)) {
            return "'" . $value;
        }

        return $value;
    }
}
