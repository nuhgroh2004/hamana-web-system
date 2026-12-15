<?php

namespace App\Livewire;

use App\Services\DataAdmin\GetDivisiService;
use App\Services\DataAdmin\ResolveDepartementService;
use Livewire\Component;

class DivisiPage extends Component
{
    public int $departementId = 0;

    public string $departementNama = '';

    public function mount(): void
    {
        $departement = app(ResolveDepartementService::class)
            ->handle((int) request()->query('departement'));

        $this->departementId = $departement->id;
        $this->departementNama = $departement->nama;
    }

    public function render()
    {
        $search = (string) request()->query('search', '');

        return view('hris.data-admin-data-divisi.index', [
            'initialData' => app(GetDivisiService::class)->handle([
                'departement_id' => $this->departementId,
                'search' => $search,
            ]) + [
                'query' => ['search' => $search],
                'departement' => [
                    'id' => $this->departementId,
                    'nama' => $this->departementNama,
                ],
            ],
        ])->layout('components.layouts.app', [
            'title' => 'Data Divisi',
            'active' => 'data-admin-departement',
        ]);
    }
}
