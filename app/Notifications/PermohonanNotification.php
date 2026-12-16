<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

class PermohonanNotification extends Notification
{
    public function __construct(
        private string $pesan,
        private string $url,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', WebPushChannel::class];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'pesan' => $this->pesan,
            'url' => $this->url,
        ];
    }

    public function toWebPush(object $notifiable): WebPushMessage
    {
        return (new WebPushMessage)
            ->title('Hamana')
            ->body($this->pesan)
            ->icon('/assets/logo-hamana-works.png')
            ->badge('/assets/logo-hamana-works.png')
            ->data(['url' => $this->url]);
    }
}
