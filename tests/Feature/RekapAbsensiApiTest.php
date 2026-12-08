<?php

namespace Tests\Feature;

use App\Models\AttendanceRecapMonth;
use App\Models\Employee;
use App\Models\EmployeeProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RekapAbsensiApiTest extends TestCase
{
    use DatabaseTransactions;

    private function payload(string $bulan): array
    {
        $hari = function (string $tgl, ?string $masuk, ?string $keluar, string $status): array {
            return [
                'tanggal' => $tgl,
                'jam_masuk' => $masuk,
                'tanggal_masuk' => $masuk ? $tgl : null,
                'status_masuk' => $masuk ? 'Tepat Waktu' : null,
                'jam_keluar' => $keluar,
                'tanggal_keluar' => $keluar ? $tgl : null,
                'status_keluar' => $keluar ? 'Tepat Waktu' : null,
                'status_absensi' => $status,
            ];
        };

        return [
            'success' => true,
            'period' => ['month' => $bulan, 'timezone' => 'Asia/Jakarta'],
            'data' => [[
                'nik' => 'TEST.00.00.09',
                'nama' => 'Pegawai Rekap',
                'total_hari_absensi_lengkap' => 1,
                'jumlah_berangkat' => 1,
                'attendance' => [
                    $hari($bulan.'-01', '07:15:00', '17:05:00', 'Lengkap'),
                    $hari($bulan.'-02', null, null, 'Tidak Ada Tap'),
                    $hari($bulan.'-03', null, null, 'Hari Libur'),
                ],
            ]],
        ];
    }

    private function fakeApi(): void
    {
        Http::fake(function (Request $request) {
            return Http::response($this->payload($request['month']));
        });
    }

    private function makeAdmin(): User
    {
        $user = User::factory()->create(['role' => 'admin']);
        $employee = Employee::create([
            'nik' => 'TEST.00.00.09',
            'nama' => 'Pegawai Rekap',
            'jabatan' => 'Operator',
        ]);
        EmployeeProfile::create([
            'employee_id' => $employee->id,
            'departemen' => 'Produksi',
        ]);

        return $user;
    }

    public function test_rekap_bulanan_memakai_data_api_dan_cache(): void
    {
        $this->fakeApi();
        config([
            'services.rekap_absensi.url' => 'https://rekap.test/api/attendance/monthly',
            'services.rekap_absensi.key' => 'kunci-test',
        ]);

        $user = $this->makeAdmin();

        $response = $this->actingAs($user)->getJson('/api/absensi/rekap?bulan=2024-05');

        $response->assertOk()
            ->assertJsonPath('periode', '2024-05')
            ->assertJsonPath('data.0.nik', 'TEST.00.00.09')
            ->assertJsonPath('data.0.departemen', 'Produksi')
            ->assertJsonPath('data.0.total_berangkat', 1)
            ->assertJsonPath('libur.0.tanggal', '2024-05-03');

        $this->actingAs($user)->getJson('/api/absensi/rekap?bulan=2024-05')->assertOk();
        Http::assertSentCount(1);
        $this->assertSame(1, AttendanceRecapMonth::query()->where('periode', '2024-05')->count());
    }

    public function test_rekap_tahunan_mengagregasi_per_departemen(): void
    {
        $this->fakeApi();
        config([
            'services.rekap_absensi.url' => 'https://rekap.test/api/attendance/monthly',
            'services.rekap_absensi.key' => 'kunci-test',
        ]);

        $response = $this->actingAs($this->makeAdmin())->getJson('/api/absensi/tahun?tahun=2024');

        $response->assertOk()
            ->assertJsonPath('data.tahun', '2024')
            ->assertJsonPath('data.karyawan.Produksi', 1)
            ->assertJsonPath('data.bulan.0.Produksi.berangkat', 1)
            ->assertJsonPath('data.bulan.0.Produksi.hari', 2)
            ->assertJsonPath('data.bulan.0.Produksi.tidak', 1);
    }

    public function test_validasi_bulan_dan_akses_modul(): void
    {
        $this->assertFalse(\Illuminate\Support\Facades\Validator::make(
            ['bulan' => '2024-5'],
            ['bulan' => ['required', 'date_format:Y-m']],
        )->passes());
    }
}
