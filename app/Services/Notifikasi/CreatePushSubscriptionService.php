<?php

namespace App\Services\Notifikasi;

use App\Models\User;
use NotificationChannels\WebPush\PushSubscription;

class CreatePushSubscriptionService
{
    /**
     * Simpan atau perbarui langganan push browser untuk satu endpoint.
     *
     * @param  array{endpoint: string, keys: array{p256dh: string, auth: string}, contentEncoding?: string|null}  $data
     */
    public function handle(User $user, array $data): PushSubscription
    {
        $encoding = $data['contentEncoding'] ?? 'aes128gcm';
        if (! in_array($encoding, ['aes128gcm', 'aesgcm'], true)) {
            $encoding = 'aes128gcm';
        }

        return $user->updatePushSubscription(
            $data['endpoint'],
            $data['keys']['p256dh'],
            $data['keys']['auth'],
            $encoding,
        );
    }
}
