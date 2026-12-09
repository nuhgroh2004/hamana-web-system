<?php

namespace Tests\Feature;

use App\Models\AttendanceRecapMonth;
use App\Models\Employee;
use App\Models\EmployeeProfile;
use App\Models\LeaveRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CutiSakitApiTest extends TestCase
{
    use DatabaseTransactions;

    private function makeAdmin(string $nik = 'TEST.00.00.11', string $nama = 'Pegawai Cuti'): array
    {
        $user = User::factory()->create(['role' => 'admin']);
        $employee = Employee::create([
            'nik' => $nik,
            'nama' => $nama,
            'jabatan' => 'Operator',
            'posisi' => 'Operator Produksi',
        ]);
        EmployeeProfile::create([
            'employee_id' => $employee->id,
            'departemen' => 'Produksi',
        ]);

        return [$user, $employee];
    }

    private function fakeApi(string $bulan): void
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

        Http::fake(fn (Request $request) => Http::response([
            'success' => true,
            'period' => ['month' => $request['month'], 'timezone' => 'Asia/Jakarta'],
            'data' => [[
                'nik' => 'TEST.00.00.11',
                'nama' => 'Pegawai Cuti',
                'attendance' => [
                    $hari($bulan.'-01', '07:15:00', '17:05:00', 'Lengkap'),
                    $hari($bulan.'-02', null, null, 'Tidak Ada Tap'),
                    $hari($bulan.'-03', null, null, 'Hari Libur'),
                ],
            ]],
        ]));

        config([
            'services.rekap_absensi.url' => 'https://rekap.test/api/attendance/monthly',
            'services.rekap_absensi.key' => 'kunci-test',
        ]);
    }

    public function test_daftar_karyawan_dan_riwayat_cuti_tersimpan_di_server(): void
    {
        [$user, $employee] = $this->makeAdmin();

        $list = $this->actingAs($user)->getJson('/api/cuti-sakit')->assertOk();
        $row = collect($list->json('data'))->firstWhere('nik', 'TEST.00.00.11');

        $this->assertNotNull($row);
        $this->assertSame('Produksi', $row['departemen']);
        $this->assertSame([], $row['rec']);

        $this->actingAs($user)->postJson('/api/cuti-sakit', [
            'employee_id' => $employee->id,
            'jenis' => 'Cuti Tahunan',
            'tanggal_mulai' => '2024-05-06',
            'tanggal_selesai' => '2024-05-08',
        ])->assertCreated()
            ->assertJsonPath('data.t', 'Cuti Tahunan')
            ->assertJsonPath('data.days', 3);

        $this->assertDatabaseHas('leave_records', [
            'employee_id' => $employee->id,
            'jenis' => 'Cuti Tahunan',
            'tanggal_mulai' => '2024-05-06',
        ]);

        $list = $this->actingAs($user)->getJson('/api/cuti-sakit')->assertOk();
        $row = collect($list->json('data'))->firstWhere('nik', 'TEST.00.00.11');

        $this->assertCount(1, $row['rec']);
        $this->assertSame('2024-05-06', $row['rec'][0]['d1']);
        $this->assertSame(3, $row['rec'][0]['days']);

        $this->actingAs($user)->deleteJson('/api/cuti-sakit/'.$row['rec'][0]['id'])->assertOk();

        $this->assertSame(0, LeaveRecord::query()->where('employee_id', $employee->id)->count());
    }

    public function test_validasi_setengah_hari_dan_satu_tanggal(): void
    {
        [$user, $employee] = $this->makeAdmin();

        $this->actingAs($user)->postJson('/api/cuti-sakit', [
            'employee_id' => $employee->id,
            'jenis' => 'Sakit Setengah Hari',
            'tanggal_mulai' => '2024-05-06',
            'tanggal_selesai' => '2024-05-06',
        ])->assertStatus(422)->assertJsonValidationErrors('jam_mulai');

        $this->actingAs($user)->postJson('/api/cuti-sakit', [
            'employee_id' => $employee->id,
            'jenis' => 'Cuti Haid',
            'tanggal_mulai' => '2024-05-06',
            'tanggal_selesai' => '2024-05-07',
        ])->assertStatus(422)->assertJsonValidationErrors('tanggal_selesai');
    }

    public function test_riwayat_cuti_mengisi_status_dan_keterangan_rekap_absensi(): void
    {
        [$user, $employee] = $this->makeAdmin();
        $this->fakeApi('2024-05');

        $this->actingAs($user)->postJson('/api/cuti-sakit', [
            'employee_id' => $employee->id,
            'jenis' => 'Cuti Tahunan',
            'tanggal_mulai' => '2024-05-01',
            'tanggal_selesai' => '2024-05-03',
        ])->assertCreated();

        $response = $this->actingAs($user)->getJson('/api/absensi/rekap?bulan=2024-05');

        $response->assertOk()
            // Hari yang sudah tap: status tetap, hanya keterangan yang diisi cuti.
            ->assertJsonPath('data.0.attendance.0.cuti', true)
            ->assertJsonPath('data.0.attendance.0.status_absensi', 'Lengkap')
            ->assertJsonPath('data.0.attendance.0.keterangan', 'Cuti Tahunan')
            ->assertJsonPath('data.0.attendance.0.jam_masuk', '07:15:00')
            // Hari tanpa tap: status ikut jenis cuti.
            ->assertJsonPath('data.0.attendance.1.cuti', true)
            ->assertJsonPath('data.0.attendance.1.status_absensi', 'Cuti Tahunan')
            ->assertJsonPath('data.0.attendance.1.keterangan', 'Cuti Tahunan')
            // Hari libur tidak ditimpa.
            ->assertJsonPath('data.0.attendance.2.status_absensi', 'Hari Libur')
            ->assertJsonMissingPath('data.0.attendance.2.keterangan')
            ->assertJsonPath('data.0.total_berangkat', 1);

        // Cache API mentah tidak ikut diubah.
        $cache = AttendanceRecapMonth::query()->where('periode', '2024-05')->value('payload');
        $this->assertNull($cache['data'][0]['attendance'][1]['cuti'] ?? null);
    }

    public function test_karyawan_di_luar_api_tetap_muncul_dengan_status_cuti(): void
    {
        [$user] = $this->makeAdmin();
        $this->fakeApi('2024-05');

        $luar = Employee::create([
            'nik' => 'TEST.00.00.12',
            'nama' => 'Pegawai Luar Api',
        ]);

        $this->actingAs($user)->postJson('/api/cuti-sakit', [
            'employee_id' => $luar->id,
            'jenis' => 'Sakit',
            'tanggal_mulai' => '2024-05-06',
            'tanggal_selesai' => '2024-05-07',
        ])->assertCreated();

        $response = $this->actingAs($user)->getJson('/api/absensi/rekap?bulan=2024-05');

        $row = collect($response->json('data'))->firstWhere('nik', 'TEST.00.00.12');

        $this->assertNotNull($row);
        $this->assertSame('Sakit', $row['attendance'][0]['status_absensi']);
        $this->assertSame('Sakit', $row['attendance'][0]['keterangan']);
        $this->assertSame('2024-05-06', $row['attendance'][0]['tanggal']);
        $this->assertCount(2, $row['attendance']);
    }
}
