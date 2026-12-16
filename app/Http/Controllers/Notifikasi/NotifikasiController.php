<?php

namespace App\Http\Controllers\Notifikasi;

use App\Http\Controllers\Controller;
use App\Services\Notifikasi\GetNotifikasiService;
use App\Services\Notifikasi\TandaiNotifikasiDibacaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotifikasiController extends Controller
{
    public function __construct(
        private GetNotifikasiService $getNotifikasi,
        private TandaiNotifikasiDibacaService $tandaiDibaca,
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
}
