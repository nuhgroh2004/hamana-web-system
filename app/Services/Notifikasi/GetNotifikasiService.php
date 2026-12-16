<?php

namespace App\Services\Notifikasi;

use App\Models\User;

class GetNotifikasiService
{
    /**
     * Daftar notifikasi terbaru beserta jumlah yang belum dibaca.
     *
     * @return array{jumlah: int, daftar: list<array{id: string, pesan: string, url: string, waktu: string, dibaca: bool}>}
     */
    public function handle(User $user, int $limit = 8): array
    {
        $daftar = $user->notifications()
            ->latest()
            ->limit($limit)
            ->get()
            ->map(fn ($notifikasi) => [
                'id' => $notifikasi->id,
                'pesan' => (string) ($notifikasi->data['pesan'] ?? ''),
                'url' => (string) ($notifikasi->data['url'] ?? '#'),
                'waktu' => $notifikasi->created_at?->format('d/m/Y H:i') ?? '',
                'dibaca' => $notifikasi->read_at !== null,
            ])
            ->values()
            ->all();

        return [
            'jumlah' => $user->notifications()->whereNull('read_at')->count(),
            'daftar' => $daftar,
        ];
    }
}
