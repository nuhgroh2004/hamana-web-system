<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\EmployeeAlasanResign;
use App\Models\EmployeeProfile;
use App\Models\HamanaDocument;
use App\Models\PermohonanRequest;
use App\Models\Saran;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class HrisInitialPageDataTest extends TestCase
{
    use DatabaseTransactions;

    public function test_my_requests_and_user_specific_form_context_are_included_in_page_html(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'name' => 'Initial Page Owner',
        ]);
        $otherUser = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $request = PermohonanRequest::create([
            'user_id' => $user->id,
            'form_type' => PermohonanRequest::TYPE_CUTI,
            'status' => PermohonanRequest::STATUS_DRAFT,
            'tanggal_pengajuan' => now()->toDateString(),
            'form_data' => ['keperluan' => 'prefilled form content'],
        ]);
        PermohonanRequest::create([
            'user_id' => $otherUser->id,
            'form_type' => PermohonanRequest::TYPE_CUTI,
            'status' => PermohonanRequest::STATUS_DRAFT,
            'tanggal_pengajuan' => now()->toDateString(),
            'form_data' => ['keperluan' => 'other user private content'],
        ]);
        $user->signature()->create(['signature_data' => 'data:image/png;base64,owner-signature']);

        $this->actingAs($user)
            ->get('/modul/permohonan-saya')
            ->assertOk()
            ->assertSee('"keperluan":"prefilled form content"', false)
            ->assertDontSee('other user private content');

        $this->actingAs($user)
            ->get('/modul/izin-cuti-atau-sakit?edit='.$request->id)
            ->assertOk()
            ->assertSee('"nama":"Initial Page Owner"', false)
            ->assertSee('owner-signature')
            ->assertSee('"keperluan":"prefilled form content"', false);
    }

    public function test_resign_and_non_renewal_forms_preload_profile_fields(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $employee = Employee::create([
            'user_id' => $user->id,
            'nik' => 'RES.00.00.01',
            'nama' => 'Profil Form',
            'jabatan' => 'Staff',
            'divisi' => 'Divisi Uji',
        ]);
        EmployeeProfile::create([
            'employee_id' => $employee->id,
            'departemen' => 'Departemen Uji',
            'tanggal_gabung' => '2022-03-04',
            'tanggal_keluar' => '2025-03-04',
            'no_hp_1' => '081234567890',
            'email' => 'profil@hamana.co.id',
        ]);

        foreach ([PermohonanRequest::TYPE_RESIGN, PermohonanRequest::TYPE_KONTRAK] as $type) {
            $this->actingAs($user)
                ->get('/modul/'.$type)
                ->assertOk()
                ->assertSee('"departemen":"Departemen Uji"', false)
                ->assertSee('"divisi":"Divisi Uji"', false)
                ->assertSee('"tanggal_masuk":"2022-03-04"', false)
                ->assertSee('"tanggal_keluar":"2025-03-04"', false)
                ->assertSee('"no_hp":"081234567890"', false)
                ->assertSee('"email":"profil@hamana.co.id"', false);
        }
    }

    public function test_resign_form_alasan_options_come_from_master_table(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_ADMIN]);
        EmployeeAlasanResign::create(['nama' => 'Alasan Uji Dinamis']);

        foreach ([PermohonanRequest::TYPE_RESIGN, PermohonanRequest::TYPE_KONTRAK] as $type) {
            $this->actingAs($user)
                ->get('/modul/'.$type)
                ->assertOk()
                ->assertSee('value="Alasan Uji Dinamis"', false)
                ->assertSee('>Alasan Uji Dinamis</option>', false);
        }
    }

    public function test_incoming_request_filters_are_applied_to_preloaded_page_data(): void
    {
        $approver = User::factory()->create([
            'permissions' => ['dashboard', 'permohonan-masuk'],
        ]);
        $matchingApplicant = User::factory()->create(['name' => 'Zeta Applicant']);
        $otherApplicant = User::factory()->create(['name' => 'Alpha Applicant']);
        $matching = PermohonanRequest::create([
            'user_id' => $matchingApplicant->id,
            'approver_id' => $approver->id,
            'form_type' => PermohonanRequest::TYPE_KELUAR,
            'status' => PermohonanRequest::STATUS_MENUNGGU,
            'tanggal_pengajuan' => now()->toDateString(),
            'form_data' => [],
        ]);
        PermohonanRequest::create([
            'user_id' => $otherApplicant->id,
            'approver_id' => $approver->id,
            'form_type' => PermohonanRequest::TYPE_KELUAR,
            'status' => PermohonanRequest::STATUS_DITOLAK,
            'tanggal_pengajuan' => now()->toDateString(),
            'form_data' => [],
        ]);

        $this->actingAs($approver)
            ->get('/modul/permohonan-masuk?status=menunggu&q=Zeta')
            ->assertOk()
            ->assertSee('"id":"'.$matching->id.'"', false)
            ->assertDontSee('Alpha Applicant')
            ->assertSee('"total":1', false);
    }

    public function test_document_and_suggestion_lists_are_preloaded_for_their_pages(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_ADMIN]);
        HamanaDocument::create([
            'judul' => 'Initial handbook',
            'keterangan' => 'server rendered',
            'path' => 'hamana-documents/handbook.pdf',
            'nama_file' => 'handbook.pdf',
            'mime_type' => 'application/pdf',
            'ukuran' => 100,
            'user_id' => $user->id,
        ]);
        Saran::create([
            'user_id' => $user->id,
            'isi' => 'Initial suggestion row',
            'lampiran' => [],
        ]);
        Saran::create([
            'user_id' => User::factory()->create(['role' => User::ROLE_ADMIN])->id,
            'isi' => 'Other user suggestion row',
            'lampiran' => [],
        ]);

        $this->actingAs($user)
            ->get('/modul/buku-hamana')
            ->assertOk()
            ->assertSee('"judul":"Initial handbook"', false);

        $this->actingAs($user)
            ->get('/modul/saran')
            ->assertOk()
            ->assertSee('"saran":"Initial suggestion row"', false)
            ->assertDontSee('Other user suggestion row');
    }

    public function test_absensi_page_preloads_the_requested_month(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_ADMIN]);
        Http::fake(fn () => Http::response([
            'period' => ['month' => '2025-02', 'timezone' => 'Asia/Jakarta'],
            'data' => [],
        ]));
        config([
            'services.rekap_absensi.url' => 'https://rekap.test/api/attendance/monthly',
            'services.rekap_absensi.key' => 'test-key',
        ]);

        $this->actingAs($user)
            ->get('/modul/absensi?bulan=2025-02')
            ->assertOk()
            ->assertSee('"periode":"2025-02"', false);

        Http::assertSent(fn ($request) => $request['month'] === '2025-02');
    }

    public function test_input_cuti_page_embeds_employee_list_and_settings(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $employee = Employee::create([
            'nik' => 'INIT.00.00.01',
            'nama' => 'Initial Leave Employee',
            'jabatan' => 'Operator',
            'divisi' => 'Produksi',
        ]);
        EmployeeProfile::create([
            'employee_id' => $employee->id,
            'departemen' => 'Produksi',
        ]);

        $this->actingAs($user)
            ->get('/modul/input-cuti-dan-sakit')
            ->assertOk()
            ->assertSee('"nama":"INITIAL LEAVE EMPLOYEE"', false)
            ->assertSee('"leaveSettings":', false);
    }
}
