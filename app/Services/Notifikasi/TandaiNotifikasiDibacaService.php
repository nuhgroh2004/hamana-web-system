<?php

namespace App\Services\Notifikasi;

use App\Models\User;

class TandaiNotifikasiDibacaService
{
    public function handle(User $user): void
    {
        $user->notifications()->whereNull('read_at')->update(['read_at' => now()]);
    }
}
