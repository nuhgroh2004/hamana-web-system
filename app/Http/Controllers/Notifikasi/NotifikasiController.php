<?php

namespace App\Http\Controllers\Notifikasi;

use App\Http\Controllers\Controller;
use App\Services\Notifikasi\CreatePushSubscriptionService;
use App\Services\Notifikasi\DeletePushSubscriptionService;
use App\Services\Notifikasi\GetNotifikasiService;
use App\Services\Notifikasi\TandaiNotifikasiDibacaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotifikasiController extends Controller
{
    public function __construct(
        private GetNotifikasiService $getNotifikasi,
        private TandaiNotifikasiDibacaService $tandaiDibaca,
        private CreatePushSubscriptionService $createPushSubscription,
        private DeletePushSubscriptionService $deletePushSubscription,
    ) {}

    public function index(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
        ] + $this->getNotifikasi->handle($request->user()));
    }

    public function read(Request $request): JsonResponse
    {
        $this->tandaiDibaca->handle($request->user());

        return response()->json(['success' => true]);
    }

    public function subscribe(Request $request): JsonResponse
    {
        $data = $request->validate([
            'endpoint' => ['required', 'string', 'max:1024', 'url:https'],
            'keys' => ['required', 'array'],
            'keys.p256dh' => ['required', 'string', 'max:255'],
            'keys.auth' => ['required', 'string', 'max:255'],
            'contentEncoding' => ['nullable', 'in:aes128gcm,aesgcm'],
        ]);

        $this->createPushSubscription->handle($request->user(), $data);

        return response()->json(['success' => true]);
    }

    public function unsubscribe(Request $request): JsonResponse
    {
        $data = $request->validate([
            'endpoint' => ['required', 'string', 'max:1024', 'url:https'],
        ]);

        $this->deletePushSubscription->handle($request->user(), $data['endpoint']);

        return response()->json(['success' => true]);
    }
}
