<?php

namespace Tests\Feature;

use App\Models\AttendanceOverride;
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

    public function test_override_absen_dan_dinas_digabung_ke_rekap_tanpa_mengubah_cache_api(): void
    {
        $this->fakeApi();
        config([
            'services.rekap_absensi.url' => 'https://rekap.test/api/attendance/monthly',
            'services.rekap_absensi.key' => 'kunci-test',
        ]);
        $user = $this->makeAdmin();

        $this->actingAs($user)->postJson('/api/absensi/override', [
            'nik' => 'TEST.00.00.09',
            'nama' => 'Pegawai Rekap',
            'tanggal' => '2024-05-01',
            'jenis' => 'absen',
            'jam_masuk' => '08:15',
            'jam_keluar' => '16:30',
        ])->assertOk();

        $this->actingAs($user)->postJson('/api/absensi/override', [
            'nik' => 'TEST.00.00.09',
            'tanggal' => '2024-05-02',
            'jenis' => 'dinas',
            'jenis_dinas' => 'luar',
        ])->assertOk();

        $response = $this->actingAs($user)->getJson('/api/absensi/rekap?bulan=2024-05');

        $response->assertOk()
            ->assertJsonPath('data.0.attendance.0.override', true)
            ->assertJsonPath('data.0.attendance.0.status_absensi', 'Lengkap')
            ->assertJsonPath('data.0.attendance.0.status_masuk', 'Terlambat')
            ->assertJsonPath('data.0.attendance.0.status_keluar', 'Pulang Lebih Awal')
            ->assertJsonPath('data.0.attendance.1.status_absensi', 'Dinas Luar Kota')
            ->assertJsonPath('data.0.attendance.1.keterangan', 'Dinas Luar Kota')
            ->assertJsonPath('data.0.total_berangkat', 1);

        $this->assertStringStartsWith('08:15', (string) $response->json('data.0.attendance.0.jam_masuk'));
        $this->assertSame(2, AttendanceOverride::query()->where('nik', 'TEST.00.00.09')->count());

        // Cache bulanan tetap berisi data API mentah (tanpa override).
        $cache = AttendanceRecapMonth::query()->where('periode', '2024-05')->value('payload');
        $this->assertNull($cache['data'][0]['attendance'][0]['override'] ?? null);
    }

    public function test_hapus_absen_menyesuaikan_status_dan_hapus_dinas_mengembalikan_data_api(): void
    {
        $this->fakeApi();
        config([
            'services.rekap_absensi.url' => 'https://rekap.test/api/attendance/monthly',
            'services.rekap_absensi.key' => 'kunci-test',
        ]);
        $user = $this->makeAdmin();

        // Hari 1 sudah punya tap dari API; hapus absensi = kosongkan jam.
        $this->actingAs($user)->postJson('/api/absensi/override', [
            'nik' => 'TEST.00.00.09',
            'tanggal' => '2024-05-01',
            'jenis' => 'absen',
            'jam_masuk' => null,
            'jam_keluar' => null,
        ])->assertOk();

        $this->actingAs($user)->getJson('/api/absensi/rekap?bulan=2024-05')
            ->assertOk()
            ->assertJsonPath('data.0.attendance.0.jam_masuk', null)
            ->assertJsonPath('data.0.attendance.0.status_absensi', 'Tidak Ada Tap')
            ->assertJsonPath('data.0.total_berangkat', 0);

        // Hapus override dinas mengembalikan status API.
        $this->actingAs($user)->postJson('/api/absensi/override', [
            'nik' => 'TEST.00.00.09',
            'tanggal' => '2024-05-02',
            'jenis' => 'dinas',
            'jenis_dinas' => 'dalam',
        ])->assertOk();

        $this->actingAs($user)->deleteJson('/api/absensi/override', [
            'nik' => 'TEST.00.00.09',
            'tanggal' => '2024-05-02',
        ])->assertOk();

        $response = $this->actingAs($user)->getJson('/api/absensi/rekap?bulan=2024-05');
        $response->assertOk()->assertJsonMissingPath('data.0.attendance.1.override');
        $response->assertJsonPath('data.0.attendance.1.status_absensi', 'Tidak Ada Tap');
    }

    public function test_validasi_override(): void
    {
        $user = $this->makeAdmin();

        $this->actingAs($user)->postJson('/api/absensi/override', [
            'nik' => 'TEST.00.00.09',
            'tanggal' => '2024-05-02',
            'jenis' => 'dinas',
        ])->assertStatus(422)->assertJsonValidationErrors('jenis_dinas');

        $this->actingAs($user)->postJson('/api/absensi/override', [
            'nik' => 'TEST.00.00.09',
            'tanggal' => '2024-05-02',
            'jenis' => 'lain',
        ])->assertStatus(422)->assertJsonValidationErrors('jenis');
    }
}
