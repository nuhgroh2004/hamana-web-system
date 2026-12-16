<?php

namespace App\Services\Notifikasi;

use App\Models\PermohonanRequest;
use App\Notifications\PermohonanNotification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use NotificationChannels\WebPush\WebPushChannel;

class SendPermohonanNotificationService
{
    /**
     * Kirim notifikasi permohonan baru ke approver atau hasil keputusan ke pemohon.
     *
     * @param  string  $kejadian  baru|disetujui|ditolak
     */
    public function handle(PermohonanRequest $permohonan, string $kejadian): void
    {
        $judul = PermohonanRequest::getFormTitle($permohonan->form_type);
        $approver = $permohonan->approver?->name ?? 'atasan';

        [$penerima, $pesan, $url] = match ($kejadian) {
            'baru' => [
                $permohonan->approver,
                ($permohonan->user?->name ?? 'Karyawan').' mengajukan "'.$judul.'" untuk disetujui.',
                route('module', 'permohonan-masuk', false),
            ],
            'disetujui' => [
                $permohonan->user,
                '"'.$judul.'" Anda telah disetujui oleh '.$approver.'.',
                route('module', 'permohonan-saya', false),
            ],
            'ditolak' => [
                $permohonan->user,
                '"'.$judul.'" Anda telah ditolak oleh '.$approver.'.',
                route('module', 'permohonan-saya', false),
            ],
            default => [null, '', ''],
        };

        if (! $penerima) {
            return;
        }

        $notifikasi = new PermohonanNotification($pesan, $url);

        // Kanal dipisah: kegagalan push tidak boleh membatalkan notifikasi lonceng.
        foreach ([['database'], [WebPushChannel::class]] as $kanal) {
            try {
                Notification::sendNow($penerima, $notifikasi, $kanal);
            } catch (\Throwable $e) {
                Log::error('Notifikasi gagal dikirim.', [
                    'kanal' => $kanal[0],
                    'kejadian' => $kejadian,
                    'pesan' => $e->getMessage(),
                ]);
            }
        }
    }
}
