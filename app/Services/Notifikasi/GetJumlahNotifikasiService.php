<?php

namespace App\Services\Notifikasi;

use App\Models\User;

class GetJumlahNotifikasiService
{
    /**
     * Jumlah notifikasi yang belum dibaca, untuk badge di navbar.
     */
    public function handle(User $user): int
    {
        return $user->notifications()->whereNull('read_at')->count();
    }
}
