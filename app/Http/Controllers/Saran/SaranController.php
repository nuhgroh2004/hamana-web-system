<?php

namespace App\Http\Controllers\Saran;

use App\Http\Controllers\Controller;
use App\Models\Saran;
use App\Services\Saran\GetSaranService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SaranController extends Controller
{
    public function __construct(private readonly GetSaranService $getSaran) {}

    public function saya(Request $request): JsonResponse
    {
        return response()->json(['data' => ($this->getSaran)($request->user())]);
    }

    public function masuk(): JsonResponse
    {
        return response()->json(['data' => ($this->getSaran)()]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'saran' => ['required', 'string', 'max:2000'],
            'lampiran' => ['nullable', 'array', 'max:5'],
            'lampiran.*' => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $saran = $request->user()->sarans()->create([
            'isi' => trim($data['saran']),
            'lampiran' => collect($request->file('lampiran') ?? [])
                ->map(fn ($file) => [
                    'path' => $file->store('saran-lampiran', 'public'),
                    'name' => $file->getClientOriginalName(),
                    'size' => $file->getSize(),
                    'mime' => $file->getClientMimeType(),
                ])
                ->all(),
        ]);

        return response()->json(['data' => $this->getSaran->item($saran)], 201);
    }
}
