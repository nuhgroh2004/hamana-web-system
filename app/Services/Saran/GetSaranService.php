<?php

namespace App\Services\Saran;

use App\Models\Saran;
use App\Models\User;
use Illuminate\Support\Collection;

class GetSaranService
{
    public function __invoke(?User $user = null): Collection
    {
        $query = Saran::with('user.employee')->latest();

        if ($user) {
            $query->where('user_id', $user->id);
        }

        return $query->get()->map(fn (Saran $saran) => $this->item($saran));
    }

    public function item(Saran $saran): array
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
