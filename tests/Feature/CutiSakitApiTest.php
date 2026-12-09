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

    public function test_jatah_dihitung_dari_tanggal_masuk_dan_riwayat_cuti(): void
    {
        $this->travelTo('2026-12-09');

        [$user, $employee] = $this->makeAdmin();
        $employee->profile->update(['tanggal_gabung' => '2024-06-01']);

        $this->actingAs($user)->postJson('/api/cuti-sakit', [
            'employee_id' => $employee->id,
            'jenis' => 'Cuti Tahunan',
            'tanggal_mulai' => '2026-12-07',
            'tanggal_selesai' => '2026-12-08',
        ])->assertCreated();

        $row = collect($this->actingAs($user)->getJson('/api/cuti-sakit')->json('data'))
            ->firstWhere('nik', 'TEST.00.00.11');

        // Jatah pertama 2025-06-01 sudah kadaluarsa 2026-12-01.
        // Yang aktif: jatah awal tahun 2026 (8 hari, sampai 2027-07-01).
        $this->assertSame('2024-06-01', $row['gabung']);
        $this->assertTrue($row['jatah']['ada']);
        $this->assertEquals(8, $row['jatah']['total']);
        $this->assertEquals(2, $row['jatah']['used']);
        $this->assertEquals(0, $row['jatah']['over']);
        $this->assertSame(2026, $row['jatah']['rows'][0]['periode']);
        $this->assertSame('2027-07-01', $row['jatah']['rows'][0]['exp']);
        $this->assertEquals(2, $row['jatah']['rows'][0]['used']);
        $this->assertEquals(8, $row['jatah']['rows'][0]['amt']);
    }

    public function test_jatah_kosong_sebelum_masa_tunggu_selesai(): void
    {
        $this->travelTo('2026-12-09');

        [$user, $employee] = $this->makeAdmin();
        $employee->profile->update(['tanggal_gabung' => '2026-01-01']);

        $row = collect($this->actingAs($user)->getJson('/api/cuti-sakit')->json('data'))
            ->firstWhere('nik', 'TEST.00.00.11');

        // Jatah pertama baru turun 2027-01-01 (masa tunggu 12 bulan).
        $this->assertFalse($row['jatah']['ada']);
        $this->assertSame([], $row['jatah']['rows']);
    }

    public function test_pengaturan_aturan_cuti_dan_tanggal_mulai_berlaku(): void
    {
        $this->travelTo('2026-12-09');

        [$user, $employee] = $this->makeAdmin();
        $employee->profile->update(['tanggal_gabung' => '2024-06-01']);

        $this->actingAs($user)->getJson('/api/cuti-sakit/pengaturan')
            ->assertOk()
            ->assertJsonPath('data.wait_months', 12)
            ->assertJsonPath('data.first_quota', 10)
            ->assertJsonPath('data.first_valid_months', 18)
            ->assertJsonPath('data.year_quota', 8)
            ->assertJsonPath('data.year_valid_months', 12)
            ->assertJsonPath('data.year_extension_months', 6)
            ->assertJsonPath('data.effective_date', null);

        $this->actingAs($user)->putJson('/api/cuti-sakit/pengaturan', [
            'wait_months' => 6,
            'first_quota' => 12,
            'first_valid_months' => 24,
            'year_quota' => 10,
            'year_valid_months' => 12,
            'year_extension_months' => 3,
            'effective_date' => '2027-01-01',
        ])->assertOk()->assertJsonPath('data.year_quota', 10);

        // Aturan hanya untuk jatah sejak 2027-01-01, jadi jatah lama tidak dihitung.
        $row = collect($this->actingAs($user)->getJson('/api/cuti-sakit')->json('data'))
            ->firstWhere('nik', 'TEST.00.00.11');
        $this->assertFalse($row['jatah']['ada']);

        $this->actingAs($user)->putJson('/api/cuti-sakit/pengaturan', [
            'wait_months' => -1,
            'first_quota' => 10,
            'first_valid_months' => 18,
            'year_quota' => 8,
            'year_valid_months' => 12,
            'year_extension_months' => 6,
        ])->assertStatus(422)->assertJsonValidationErrors('wait_months');
    }

    public function test_tambah_dan_kurang_jatah_manual(): void
    {
        $this->travelTo('2026-12-09');

        [$user, $employee] = $this->makeAdmin();

        $this->actingAs($user)->postJson('/api/cuti-sakit/jatah', [
            'employee_ids' => [$employee->id],
            'op' => 'tambah',
            'jumlah' => 2,
            'bulan' => 6,
            'catatan' => 'Bonus kinerja',
        ])->assertOk()->assertJsonPath('jumlah', 1);

        $this->assertDatabaseHas('leave_grants', [
            'employee_id' => $employee->id,
            'tanggal' => '2026-12-09',
            'jumlah' => 2,
            'berlaku_sampai' => '2027-06-09',
            'catatan' => 'Bonus kinerja',
        ]);

        $this->actingAs($user)->postJson('/api/cuti-sakit/jatah', [
            'employee_ids' => [$employee->id],
            'op' => 'kurang',
            'jumlah' => 0.5,
            'bulan' => 6,
        ])->assertOk();

        $row = collect($this->actingAs($user)->getJson('/api/cuti-sakit')->json('data'))
            ->firstWhere('nik', 'TEST.00.00.11');

        $this->assertTrue($row['jatah']['ada']);
        $this->assertEquals(1.5, $row['jatah']['total']);
        $this->assertEquals(0, $row['jatah']['used']);

        $this->actingAs($user)->postJson('/api/cuti-sakit/jatah', [
            'employee_ids' => [],
            'op' => 'tambah',
            'jumlah' => 1,
            'bulan' => 6,
        ])->assertStatus(422)->assertJsonValidationErrors('employee_ids');
    }
}
