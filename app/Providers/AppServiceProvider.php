<?php

namespace App\Providers;

use Illuminate\Database\SqlServerConnection;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use PDO;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Sage 300 lewat PDO ODBC (pdo_sqlsrv tidak tersedia di server ini).
        // Koneksi hanya dibuat saat dipakai, dan hanya untuk SELECT.
        DB::extend('sage', function (array $config) {
            $server = $config['host'];

            // Named instance (mis. HOST\SQLEXPRESS) sudah membawa port sendiri.
            if (! empty($config['port']) && ! str_contains($server, '\\')) {
                $server .= ','.$config['port'];
            }

            $pdo = new PDO(
                'odbc:Driver={'.$config['odbc_driver'].'};Server='.$server.';Database='.$config['database'],
                $config['username'],
                $config['password'],
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_OBJ,
                    PDO::ATTR_TIMEOUT => 10,
                ],
            );

            return new SqlServerConnection($pdo, $config['database'], $config['prefix'] ?? '', $config);
        });

        Blade::anonymousComponentPath(resource_path('views/master-komponen'), 'master-komponen');

        // Navigasi SPA Livewire (wire:navigate) menyalin ulang seluruh elemen
        // <head> yang bukan stylesheet/script, termasuk <link rel="preload">
        // dari Vite. Setelah halaman pertama, preload tersebut ditambahkan
        // saat aset sudah terpakai sehingga Chrome memunculkan peringatan
        // "preloaded using link preload but not used". Preload di sini
        // redundan karena tag stylesheet/script sudah dimuat langsung,
        // jadi matikan agar konsol tetap bersih.
        Vite::usePreloadTagAttributes(false);
    }
}
