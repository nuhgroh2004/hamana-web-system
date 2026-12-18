<?php

namespace App\Services\Permohonan;

use App\Models\User;

class GetUserContextService
{
    public function __invoke(User $user): array
    {
        $emp = $user->employee;
        $profile = $emp?->profile;

        return [
            'id' => $user->id,
            'nama' => $emp?->nama ?: $user->name,
            'nik' => $emp?->nik ?: ($user->nik ?: '-'),
            'jabatan' => $emp?->jabatan ?: ($user->position ?: '-'),
            'bagian' => $emp?->divisi ?: ($user->position ?: '-'),
            'dept' => $emp?->divisi ?: ($user->position ?: '-'),
            'npk' => $emp?->nik ?: '-',
            'departemen' => $profile?->departemen ?: '',
            'divisi' => $emp?->divisi ?: '',
            'tanggal_masuk' => $profile?->tanggal_gabung?->format('Y-m-d') ?: '',
            'tanggal_keluar' => $profile?->tanggal_keluar?->format('Y-m-d') ?: '',
            'no_hp' => $profile?->no_hp_1 ?: '',
            'email' => $profile?->email ?: '',
        ];
    }
}
