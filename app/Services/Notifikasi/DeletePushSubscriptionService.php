<?php

namespace App\Services\Notifikasi;

use App\Models\User;

class DeletePushSubscriptionService
{
    public function handle(User $user, string $endpoint): void
    {
        $user->deletePushSubscription($endpoint);
    }
}
