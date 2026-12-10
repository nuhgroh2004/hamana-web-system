<?php

namespace Tests\Feature;

use App\Models\AttendanceRecapMonth;
use App\Models\Employee;
use App\Models\EmployeeProfile;
use App\Models\Holiday;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class HariLiburApiTest extends TestCase
{
    use DatabaseTransactions;

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_ADMIN]);
    }

    public function test_kelola_hari_libur_manual(): void
    {
        $admin = $this->admin();

        $created = $this->actingAs($admin)->postJson('/api/hari-libur', [
            'nama' => 'Hari Buruh',
            'tanggal' => '2030-05-01',
        ])->assertCreated()->json('data');

        $this->assertDatabaseHas('holidays', ['tanggal' => '2030-05-01', 'nama' => 'Hari Buruh']);

        $baris = collect($this->actingAs($admin)->getJson('/api/hari-libur')->json('data'))
            ->firstWhere('id', $created['id']);

        $this->assertSame('2030-05-01', $baris['tanggal']);
        $this->assertSame('Hari Buruh', $baris['nama']);

        $this->actingAs($admin)->putJson('/api/hari-libur/'.$created['id'], [
            'nama' => 'Hari Buruh Nasional',
            'tanggal' => '2030-05-01',
        ])->assertOk()->assertJsonPath('data.nama', 'Hari Buruh Nasional');

        // Tanggal ganda ditolak.
        $this->actingAs($admin)->postJson('/api/hari-libur', [
            'nama' => 'Libur Ganda',
            'tanggal' => '2030-05-01',
        ])->assertStatus(422)->assertJsonValidationErrors('tanggal');

        $this->actingAs($admin)->deleteJson('/api/hari-libur/'.$created['id'])->assertNoContent();
        $this->assertDatabaseMissing('holidays', ['id' => $created['id']]);
    }

    public function test_sinkron_api_menambah_dan_memperbarui_tanpa_duplikat(): void
    {
        Holiday::create(['tanggal' => '2030-01-01', 'nama' => 'Nama Lama']);

        Http::fake([
            'libur.test/data/2030.json' => Http::response([
                ['date' => '2030-01-01', 'description' => 'Tahun Baru'],
                ['date' => '2030-01-02', 'description' => 'Libur Kedua'],
            ]),
        ]);
        config(['services.hari_libur.url' => 'https://libur.test/data/{tahun}.json']);

        $this->actingAs($this->admin())
            ->postJson('/api/hari-libur/sinkron', ['tahun' => 2030])
            ->assertOk()
            ->assertJsonPath('hasil.ditambah', 1)
            ->assertJsonPath('hasil.diperbarui', 1);

        $this->assertDatabaseHas('holidays', ['tanggal' => '2030-01-01', 'nama' => 'Tahun Baru']);
        $this->assertDatabaseHas('holidays', ['tanggal' => '2030-01-02', 'nama' => 'Libur Kedua']);
        $this->assertSame(2, Holiday::query()->where('tanggal', 'like', '2030-%')->count());

        $this->actingAs($this->admin())
            ->postJson('/api/hari-libur/sinkron', ['tahun' => 2030])
            ->assertOk()
            ->assertJsonPath('hasil.ditambah', 0)
            ->assertJsonPath('hasil.diperbarui', 2);
    }

    public function test_hari_libur_masuk_ke_status_dan_keterangan_absensi(): void
    {
        $admin = $this->admin();
        $employee = Employee::create([
            'nik' => 'TEST.20.00.01',
            'nama' => 'Pegawai Libur',
            'jabatan' => 'Operator',
        ]);
        EmployeeProfile::create(['employee_id' => $employee->id, 'departemen' => 'Produksi']);

        Holiday::updateOrCreate(['tanggal' => '2026-05-01'], ['nama' => 'Hari Buruh']);
        Holiday::updateOrCreate(['tanggal' => '2026-05-03'], ['nama' => 'Libur Lokal']);

        Http::fake(function () {
            return Http::response([
                'success' => true,
                'period' => ['month' => '2026-05', 'timezone' => 'Asia/Jakarta'],
                'data' => [[
                    'nik' => 'TEST.20.00.01',
                    'nama' => 'Pegawai Libur',
                    'attendance' => [
                        [
                            'tanggal' => '2026-05-01',
                            'jam_masuk' => '07:15:00',
                            'status_masuk' => 'Tepat Waktu',
                            'jam_keluar' => '17:05:00',
                            'status_keluar' => 'Tepat Waktu',
                            'status_absensi' => 'Lengkap',
                        ],
                        [
                            'tanggal' => '2026-05-02',
                            'jam_masuk' => null,
                            'jam_keluar' => null,
                            'status_absensi' => 'Tidak Ada Tap',
                        ],
                        [
                            'tanggal' => '2026-05-03',
                            'jam_masuk' => null,
                            'jam_keluar' => null,
                            'status_absensi' => 'Tidak Ada Tap',
                        ],
                        [
                            'tanggal' => '2026-05-04',
                            'jam_masuk' => null,
                            'jam_keluar' => null,
                            'status_absensi' => 'Hari Libur',
                        ],
                    ],
                ]],
            ]);
        });
        config([
            'services.rekap_absensi.url' => 'https://rekap.test/api/attendance/monthly',
            'services.rekap_absensi.key' => 'kunci-test',
        ]);

        $response = $this->actingAs($admin)->getJson('/api/absensi/rekap?bulan=2026-05');

        $response->assertOk()
            ->assertJsonPath('data.0.attendance.0.libur_nama', 'Hari Buruh')
            ->assertJsonPath('data.0.attendance.0.status_absensi', 'Lengkap')
            ->assertJsonPath('data.0.attendance.0.keterangan', 'Hari Buruh')
            ->assertJsonPath('data.0.attendance.1.status_absensi', 'Tidak Ada Tap')
            ->assertJsonPath('data.0.attendance.2.status_absensi', 'Hari Libur')
            ->assertJsonPath('data.0.attendance.2.keterangan', 'Libur Lokal')
            ->assertJsonPath('libur.0.tanggal', '2026-05-01')
            ->assertJsonPath('libur.0.nama', 'Hari Buruh')
            ->assertJsonPath('libur.1.tanggal', '2026-05-03')
            ->assertJsonPath('libur.1.nama', 'Libur Lokal')
            ->assertJsonPath('libur.2.tanggal', '2026-05-04')
            ->assertJsonPath('libur.2.nama', 'Hari Libur');

        // Cache API tetap mentah, penanda libur hanya ada di respons.
        $cache = AttendanceRecapMonth::query()->where('periode', '2026-05')->value('payload');
        $this->assertArrayNotHasKey('libur_nama', $cache['data'][0]['attendance'][0]);
    }

    public function test_halaman_menyertakan_data_awal_tanpa_menunggu_api(): void
    {
        $admin = $this->admin();

        Holiday::create(['nama' => 'Libur Awal', 'tanggal' => '2030-08-17']);

        $this->actingAs($admin)
            ->get('/modul/master-data-hari-libur')
            ->assertOk()
            ->assertSee('id="hari-libur-awal"', false)
            ->assertSee('Libur Awal');
    }

    public function test_karyawan_tanpa_akses_tidak_bisa_membuka_hari_libur(): void
    {
        $karyawan = User::factory()->create(['role' => User::ROLE_KARYAWAN]);

        $this->actingAs($karyawan)->getJson('/api/hari-libur')->assertForbidden();
        $this->actingAs($karyawan)->postJson('/api/hari-libur', [
            'nama' => 'Libur',
            'tanggal' => '2030-01-01',
        ])->assertForbidden();
    }
}
