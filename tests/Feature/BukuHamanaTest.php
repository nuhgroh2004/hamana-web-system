<?php

namespace Tests\Feature;

use App\Models\HamanaDocument;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BukuHamanaTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    private function admin(string $nama = 'Admin Hamana', string $nik = '9999.01.01.01'): User
    {
        return User::factory()->create([
            'name' => $nama,
            'nik' => $nik,
            'role' => User::ROLE_ADMIN,
        ]);
    }

    public function test_unggah_daftar_ubah_dan_hapus_dokumen(): void
    {
        $user = $this->admin();

        $this->actingAs($user)->post('/api/input-buku-hamana', [
            'judul' => 'Buku Panduan',
            'keterangan' => 'Edisi 2026',
            'file' => UploadedFile::fake()->image('cover.png', 640, 480),
        ])->assertCreated()
            ->assertJsonPath('data.judul', 'Buku Panduan')
            ->assertJsonPath('data.ket', 'Edisi 2026')
            ->assertJsonPath('data.file.name', 'cover.png')
            ->assertJsonPath('data.file.type', 'image/png');

        $document = HamanaDocument::query()->latest('id')->firstOrFail();

        Storage::disk('local')->assertExists($document->path);

        $this->actingAs($user)->getJson('/api/input-buku-hamana')
            ->assertOk()
            ->assertJsonPath('data.0.judul', 'Buku Panduan');

        $this->actingAs($user)->post('/api/input-buku-hamana/'.$document->id, [
            'judul' => 'Buku Panduan Revisi',
            'keterangan' => '',
        ])->assertOk()->assertJsonPath('data.judul', 'Buku Panduan Revisi');

        $document->refresh();
        $this->assertSame('cover.png', $document->nama_file);

        $this->actingAs($user)->delete('/api/input-buku-hamana/'.$document->id)->assertOk();

        $this->assertDatabaseMissing('hamana_documents', ['id' => $document->id]);
        Storage::disk('local')->assertMissing($document->path);
    }

    public function test_file_gambar_dibuka_dengan_watermark_pengguna(): void
    {
        $user = $this->admin('Nurhidayati', '168242.179.206.044');

        $this->actingAs($user)->post('/api/input-buku-hamana', [
            'judul' => 'Foto Kegiatan',
            'file' => UploadedFile::fake()->image('kegiatan.png', 500, 400),
        ])->assertCreated();

        $document = HamanaDocument::query()->latest('id')->firstOrFail();
        $asli = Storage::disk('local')->get($document->path);

        $response = $this->actingAs($user)->get('/api/input-buku-hamana/'.$document->id.'/file');

        $response->assertOk();
        $this->assertSame('image/png', $response->headers->get('Content-Type'));
        $this->assertStringStartsWith('inline', (string) $response->headers->get('Content-Disposition'));
        $this->assertNotSame($asli, $response->getContent());

        $gambar = imagecreatefromstring($response->getContent());

        $this->assertSame(500, imagesx($gambar));
        $this->assertSame(400, imagesy($gambar));

        // Watermark berbeda untuk pengguna lain.
        $lain = $this->admin('Pegawai Lain', '1111.02.02.02');

        $this->assertNotSame(
            $response->getContent(),
            $this->actingAs($lain)->get('/api/input-buku-hamana/'.$document->id.'/file')->getContent(),
        );
    }

    public function test_file_pdf_dibuka_dengan_watermark(): void
    {
        $user = $this->admin();

        $pdf = Pdf::loadHTML('<h1>Kancil dan Kura-Kura</h1><p>Cerita fabel.</p>')->output();

        $this->actingAs($user)->post('/api/input-buku-hamana', [
            'judul' => 'Cerita Fabel',
            'file' => UploadedFile::fake()->createWithContent('fabel.pdf', $pdf),
        ])->assertCreated();

        $document = HamanaDocument::query()->latest('id')->firstOrFail();

        $response = $this->actingAs($user)->get('/api/input-buku-hamana/'.$document->id.'/file');

        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $response->getContent());
        $this->assertNotSame(Storage::disk('local')->get($document->path), $response->getContent());
        $this->assertStringContainsString('/ca 0.18', $response->getContent());
    }

    public function test_hanya_pengguna_berhak_yang_bisa_mengunggah(): void
    {
        $karyawan = User::factory()->create(['role' => User::ROLE_KARYAWAN]);

        $this->actingAs($karyawan)->getJson('/api/buku-hamana')->assertOk();

        $this->actingAs($karyawan)->post('/api/input-buku-hamana', [
            'judul' => 'Tidak Boleh',
            'file' => UploadedFile::fake()->image('x.png', 100, 100),
        ])->assertForbidden();
    }

    public function test_format_file_dan_judul_divalidasi(): void
    {
        $user = $this->admin();

        $this->actingAs($user)->post('/api/input-buku-hamana', [
            'judul' => '',
            'file' => UploadedFile::fake()->create('dokumen.docx', 20),
        ], ['Accept' => 'application/json'])->assertStatus(422)
            ->assertJsonValidationErrors(['judul', 'file']);
    }
}
