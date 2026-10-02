<?php

namespace App\Services;

use App\Models\LogAktivitas;
use Carbon\Carbon;

class AuditLogService
{
    /**
     * Catat aktivitas ke tabel LOG_AKTIVITAS.
     * WAKTU diisi backend menggunakan zona waktu Asia/Makassar.
     * AKTIVITAS dibatasi maksimal 255 karakter dan tidak boleh menyimpan sandi/token.
     */
    public static function log(
        ?int $userId,
        string $aktivitas,
        ?string $entityType = null,
        ?int $entityId = null
    ): LogAktivitas {
        $cleanAktivitas = mb_substr(trim($aktivitas), 0, 255);

        return LogAktivitas::create([
            'USER_ID'     => $userId,
            'AKTIVITAS'   => $cleanAktivitas,
            'ENTITY_TYPE' => $entityType ? mb_substr($entityType, 0, 50) : null,
            'ENTITY_ID'   => $entityId,
            'WAKTU'       => Carbon::now('Asia/Makassar'),
        ]);
    }
}
