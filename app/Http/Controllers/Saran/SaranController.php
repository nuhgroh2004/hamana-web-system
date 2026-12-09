<?php

namespace App\Http\Controllers\Saran;

use App\Http\Controllers\Controller;
use App\Models\Saran;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SaranController extends Controller
{
    public function saya(Request $request): JsonResponse
    {
        $rows = $request->user()->sarans()->with('user.employee')->latest()->get();

        return response()->json(['data' => $rows->map(fn (Saran $s) => $this->format($s))->all()]);
    }

    public function masuk(): JsonResponse
    {
        $rows = Saran::with('user.employee')->latest()->get();

        return response()->json(['data' => $rows->map(fn (Saran $s) => $this->format($s))->all()]);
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

        return response()->json(['data' => $this->format($saran)], 201);
    }

    private function format(Saran $saran): array
    {
        $user = $saran->user;
        $employee = $user?->employee;

        return [
            'id' => $saran->id,
            'nik' => $employee?->nik ?: ($user?->nik ?: '-'),
            'nama' => $employee?->nama ?: ($user?->name ?: '-'),
            'saran' => $saran->isi,
            'files' => collect($saran->lampiran ?? [])
                ->map(fn (array $file) => [
                    't' => str_starts_with((string) ($file['mime'] ?? ''), 'image/') ? 'img' : 'pdf',
                    'n' => $file['name'],
                    's' => $file['size'],
                    'u' => '/storage/'.ltrim($file['path'], '/'),
                ])
                ->all(),
            'tgl' => $saran->created_at->format('d M Y, H:i'),
        ];
    }
}
