<?php

namespace App\Http\Controllers\Permohonan;

use App\Http\Controllers\Controller;
use App\Livewire\ModulePage;
use App\Services\Hris\InitialHrisPageDataService;
use App\Support\Modules;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PermohonanPageController extends Controller
{
    /**
     * Modul permohonan dirender langsung oleh controller (tanpa Livewire) agar
     * setiap pindah halaman memuat ulang penuh dan terasa lebih ringan.
     */
    public function __invoke(
        string $module,
        Request $request,
        InitialHrisPageDataService $initialData,
    ): View|Response
    {
        $data = Modules::find($module);
        abort_unless($data, 404);

        // Modul lain tetap memakai komponen halaman Livewire.
        if (! in_array($module, Modules::plainPages(), true)) {
            return app(ModulePage::class)();
        }

        $view = $data['view_path'] ?? 'hris.'.($data['view'] ?? $module).'.index';
        abort_unless(view()->exists($view), 404);

        return view('hris.plain-page', [
            'title' => $data['label'],
            'active' => $module,
            'content' => $view,
            'initialData' => $initialData->forModule($module, $request),
        ]);
    }
}
