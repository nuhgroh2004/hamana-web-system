<?php

namespace App\Http\Controllers\BukuHamana;

use App\Http\Controllers\Controller;
use App\Models\HamanaDocument;
use App\Services\BukuHamana\WatermarkService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class HamanaDocumentController extends Controller
{
    /**
     * Daftar dokumen buku hamana.
     */
    public function index(): JsonResponse
    {
        return response()->json(['data' => HamanaDocument::query()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (HamanaDocument $document) => $this->item($document))]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validasi($request);

        $document = HamanaDocument::query()->create([
            'judul' => $data['judul'],
            'keterangan' => $this->teks($data['keterangan'] ?? null),
            'nama_file' => $request->file('file')->getClientOriginalName(),
            'path' => $this->simpan($request),
            'mime_type' => $request->file('file')->getMimeType() ?: 'application/octet-stream',
            'ukuran' => $request->file('file')->getSize(),
            'user_id' => $request->user()?->id,
        ]);

        return response()->json(['data' => $this->item($document)], 201);
    }

    public function update(Request $request, HamanaDocument $document): JsonResponse
    {
        $data = $this->validasi($request, false);

        $document->judul = $data['judul'];
        $document->keterangan = $this->teks($data['keterangan'] ?? null);

        if ($request->hasFile('file')) {
            Storage::disk('local')->delete($document->path);
            $document->path = $this->simpan($request);
            $document->nama_file = $request->file('file')->getClientOriginalName();
            $document->mime_type = $request->file('file')->getMimeType() ?: 'application/octet-stream';
            $document->ukuran = $request->file('file')->getSize();
        }

        $document->save();

        return response()->json(['data' => $this->item($document)]);
    }

    public function destroy(HamanaDocument $document): JsonResponse
    {
        Storage::disk('local')->delete($document->path);
        $document->delete();

        return response()->json(['ok' => true]);
    }

    /**
     * Buka dokumen dengan watermark milik pengguna yang sedang login.
     */
    public function file(Request $request, HamanaDocument $document, WatermarkService $watermark): Response
    {
        $disk = Storage::disk('local');
        abort_unless($disk->exists($document->path), 404);

        $path = $disk->path($document->path);
        $user = $request->user();

        try {
            $isi = $watermark->make($path, $document->mime_type, $user->name, $user->nik);
        } catch (Throwable $e) {
            // PDF terenkripsi/format lama tidak bisa ditempel watermark; tetap tampilkan file aslinya.
            report($e);

            return response()->file($path, ['Content-Type' => $document->mime_type]);
        }

        return response($isi, 200, [
            'Content-Type' => $document->mime_type,
            'Content-Disposition' => 'inline; filename="'.addslashes($document->nama_file).'"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validasi(Request $request, bool $wajibFile = true): array
    {
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:120'],
            'keterangan' => ['nullable', 'string', 'max:500'],
            'file' => [$wajibFile ? 'required' : 'nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);

        if ($request->hasFile('file') && str_starts_with((string) $request->file('file')->getMimeType(), 'image/')) {
            $info = @getimagesize($request->file('file')->getRealPath());

            if ($info && $info[0] * $info[1] > 40_000_000) {
                throw ValidationException::withMessages([
                    'file' => 'Resolusi gambar terlalu besar. Maksimal 40 megapiksel.',
                ]);
            }
        }

        return $data;
    }

    private function simpan(Request $request): string
    {
        $file = $request->file('file');
        $ext = $file->getClientOriginalExtension() ?: $file->extension() ?: 'bin';

        return $file->storeAs('hamana-documents', Str::uuid()->toString().'.'.mb_strtolower($ext), 'local');
    }

    private function teks(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    /**
     * @return array<string, mixed>
     */
    private function item(HamanaDocument $document): array
    {
        return [
            'id' => $document->id,
            'judul' => $document->judul,
            'ket' => $document->keterangan,
            'file' => [
                'name' => $document->nama_file,
                'size' => $document->ukuran,
                'type' => $document->mime_type,
            ],
            'dibuat' => ($document->created_at ?? now())->toDateString(),
        ];
    }
}
