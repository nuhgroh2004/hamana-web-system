<?php

namespace App\Livewire;

use App\Services\Employee\ResolveEmployeeService;
use Livewire\Component;

class Dashboard extends Component
{
    public function render()
    {
        $user = auth()->user();
        $employee = app(ResolveEmployeeService::class)->handle($user);
        $profile = $employee->profile;

        $photoUrl = null;

        if ($profile?->foto_path) {
            $photoUrl = route('api.profil.foto', $employee)
                .'?v='.($profile->updated_at?->timestamp ?? time());
        }

        $kontrak = null;

        if ($profile?->tanggal_gabung && $profile?->tanggal_keluar) {
            $sekarang = now()->startOfDay();
            $keluar = $profile->tanggal_keluar->copy()->startOfDay();

            if ($sekarang->gt($keluar)) {
                $sisaKontrak = '0 bulan 0 hari';
            } else {
                $diff = $sekarang->diff($keluar);
                $sisaKontrak = (($diff->y * 12) + $diff->m).' bulan '.$diff->d.' hari';
            }

            $kontrak = [
                'tanggal_bergabung' => $profile->tanggal_gabung->format('d/m/Y'),
                'tanggal_keluar' => $profile->tanggal_keluar->format('d/m/Y'),
                'durasi_pkwt' => $employee->durasi_pkwt ? $employee->durasi_pkwt.' bulan' : '-',
                'sisa_kontrak' => $sisaKontrak,
            ];
        }

        return view('hris.dashboard.index', [
            'user' => $user,
            'photoUrl' => $photoUrl,
            'position' => $employee->divisi ?: ($employee->jabatan ?: $user->position),
            'kontrak' => $kontrak,
        ])->layout('components.layouts.app', [
            'title' => 'Dashboard',
            'active' => 'Dashboard',
            'main' => 'dash-on',
        ]);
    }
}
