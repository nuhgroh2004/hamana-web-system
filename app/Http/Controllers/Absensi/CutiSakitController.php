<?php

namespace App\Http\Controllers\Absensi;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\LeaveGrant;
use App\Models\LeaveRecord;
use App\Services\Cuti\LeaveQuotaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class CutiSakitController extends Controller
{
    /**
     * Jenis cuti/sakit yang bisa diinput (sama dengan pilihan di halaman).
     */
    private const JENIS = [
        'Cuti Tahunan',
        'Cuti Setengah Hari',
        'Cuti Alasan Penting',
        'Cuti Haid',
        'Cuti Haid Setengah Hari',
        'Cuti Melahirkan',
        'Sakit',
        'Sakit Setengah Hari',
        'Sakit Dengan Surat Dokter',
        'Sakit Setengah Hari Dokter',
    ];

    private const SETENGAH = [
        'Cuti Setengah Hari',
        'Cuti Haid Setengah Hari',
        'Sakit Setengah Hari',
        'Sakit Setengah Hari Dokter',
    ];

    private const HAID = ['Cuti Haid', 'Cuti Haid Setengah Hari'];

    public function __construct(private readonly LeaveQuotaService $quota) {}

    /**
     * Daftar karyawan beserta riwayat cuti/sakit dan jatah cutinya.
     */
    public function index(): JsonResponse
    {
        $setting = $this->quota->setting();

        $pegawai = Employee::query()
            ->forDataPegawai()
            ->whereNotNull('nik')
            ->with([
                'profile:id,employee_id,departemen,tanggal_gabung',
                'leaveRecords' => fn ($query) => $query->orderByDesc('tanggal_mulai')->orderByDesc('id'),
                'leaveGrants',
            ])
            ->orderBy('nama')
            ->get(['id', 'nik', 'nama', 'jabatan', 'posisi'])
            ->map(fn (Employee $employee) => [
                'id' => $employee->id,
                'nik' => $employee->nik,
                'nama' => $employee->nama,
                'departemen' => $employee->profile?->departemen ?? '',
                'jabatan' => $employee->jabatan ?? '',
                'posisi' => $employee->posisi ?? '',
                'gabung' => $employee->profile?->tanggal_gabung?->toDateString(),
                'jatah' => $this->quota->ringkas($employee, $setting),
                'rec' => $employee->leaveRecords
                    ->map(fn (LeaveRecord $record) => $this->item($record))
                    ->values(),
            ]);

        return response()->json(['data' => $pegawai]);
    }

    /**
     * Simpan satu riwayat cuti/sakit untuk seorang karyawan.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'jenis' => ['required', 'in:'.implode(',', self::JENIS)],
            'tanggal_mulai' => ['required', 'date_format:Y-m-d'],
            'tanggal_selesai' => ['required', 'date_format:Y-m-d', 'after_or_equal:tanggal_mulai'],
            'jam_mulai' => ['nullable', 'date_format:H:i'],
            'jam_selesai' => ['nullable', 'date_format:H:i', 'after:jam_mulai'],
        ]);

        $setengah = in_array($data['jenis'], self::SETENGAH, true);
        $satuHari = $data['tanggal_mulai'] === $data['tanggal_selesai'];

        if ($setengah && (! $request->filled('jam_mulai') || ! $request->filled('jam_selesai'))) {
            throw ValidationException::withMessages([
                'jam_mulai' => 'Isi jam mulai dan jam selesai untuk cuti/sakit setengah hari.',
            ]);
        }

        if (($setengah || in_array($data['jenis'], self::HAID, true)) && ! $satuHari) {
            throw ValidationException::withMessages([
                'tanggal_selesai' => 'Jenis ini hanya berlaku untuk satu tanggal.',
            ]);
        }

        $record = LeaveRecord::query()->create([
            'employee_id' => $data['employee_id'],
            'jenis' => $data['jenis'],
            'tanggal_mulai' => $data['tanggal_mulai'],
            'tanggal_selesai' => $data['tanggal_selesai'],
            'hari' => $this->hari($data),
            'jam_mulai' => $setengah ? $data['jam_mulai'] : null,
            'jam_selesai' => $setengah ? $data['jam_selesai'] : null,
            'user_id' => $request->user()?->id,
        ]);

        return response()->json([
            'data' => $this->item($record),
            'jatah' => $this->jatah($record->employee_id),
        ], 201);
    }

    /**
     * Hapus satu riwayat cuti/sakit.
     */
    public function destroy(LeaveRecord $leaveRecord): JsonResponse
    {
        $employeeId = $leaveRecord->employee_id;
        $leaveRecord->delete();

        return response()->json(['ok' => true, 'jatah' => $this->jatah($employeeId)]);
    }

    /**
     * Aturan perhitungan jatah cuti.
     */
    public function pengaturan(): JsonResponse
    {
        $setting = $this->quota->setting();

        return response()->json(['data' => [
            'wait_months' => $setting->wait_months,
            'first_quota' => $setting->first_quota,
            'first_valid_months' => $setting->first_valid_months,
            'year_quota' => $setting->year_quota,
            'year_valid_months' => $setting->year_valid_months,
            'year_extension_months' => $setting->year_extension_months,
            'effective_date' => $setting->effective_date?->toDateString(),
        ]]);
    }

    /**
     * Simpan aturan perhitungan jatah cuti.
     */
    public function simpanPengaturan(Request $request): JsonResponse
    {
        $data = $request->validate([
            'wait_months' => ['required', 'integer', 'min:0', 'max:120'],
            'first_quota' => ['required', 'numeric', 'min:0', 'max:365'],
            'first_valid_months' => ['required', 'integer', 'min:1', 'max:120'],
            'year_quota' => ['required', 'numeric', 'min:0', 'max:365'],
            'year_valid_months' => ['required', 'integer', 'min:1', 'max:120'],
            'year_extension_months' => ['required', 'integer', 'min:0', 'max:120'],
            'effective_date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $this->quota->setting()->update($data);

        return $this->pengaturan();
    }

    /**
     * Tambah atau kurangi jatah cuti manual untuk karyawan terpilih.
     */
    public function tambahJatah(Request $request): JsonResponse
    {
        $data = $request->validate([
            'employee_ids' => ['required', 'array', 'min:1'],
            'employee_ids.*' => ['integer', 'exists:employees,id'],
            'op' => ['required', 'in:tambah,kurang'],
            'jumlah' => ['required', 'numeric', 'min:0.5', 'max:365'],
            'bulan' => ['required', 'integer', 'min:1', 'max:120'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $tanggal = Carbon::today();
        $jumlah = $data['op'] === 'kurang' ? -abs((float) $data['jumlah']) : abs((float) $data['jumlah']);

        foreach ($data['employee_ids'] as $id) {
            LeaveGrant::query()->create([
                'employee_id' => $id,
                'tanggal' => $tanggal->toDateString(),
                'jumlah' => $jumlah,
                'berlaku_sampai' => $tanggal->copy()->addMonthsNoOverflow($data['bulan'])->toDateString(),
                'catatan' => ($data['catatan'] ?? null) ?: ($jumlah < 0 ? 'Pengurangan cuti' : 'Jatah manual'),
                'user_id' => $request->user()?->id,
            ]);
        }

        return response()->json(['ok' => true, 'jumlah' => count($data['employee_ids'])]);
    }

    /**
     * @return array<string, mixed>
     */
    private function jatah(int $employeeId): array
    {
        $employee = Employee::query()
            ->with(['profile:id,employee_id,tanggal_gabung', 'leaveRecords', 'leaveGrants'])
            ->find($employeeId);

        return $employee
            ? $this->quota->ringkas($employee, $this->quota->setting())
            : ['ada' => false, 'total' => 0, 'used' => 0, 'over' => 0, 'rows' => []];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function hari(array $data): float
    {
        if (in_array($data['jenis'], self::SETENGAH, true)) {
            return 0.5;
        }

        $mulai = Carbon::parse($data['tanggal_mulai']);
        $selesai = Carbon::parse($data['tanggal_selesai']);

        if ($data['jenis'] !== 'Cuti Tahunan') {
            return (float) ($mulai->diffInDays($selesai) + 1);
        }

        // Cuti tahunan menghitung hari kerja, sama seperti tampilan di halaman.
        $hari = 0;

        for ($d = $mulai->copy(); $d->lte($selesai); $d->addDay()) {
            if ($d->isWeekday()) {
                $hari++;
            }
        }

        return (float) $hari;
    }

    /**
     * @return array<string, mixed>
     */
    private function item(LeaveRecord $record): array
    {
        return [
            'id' => $record->id,
            't' => $record->jenis,
            'd1' => $record->tanggal_mulai->toDateString(),
            'd2' => $record->tanggal_selesai->toDateString(),
            'days' => (float) $record->hari,
            'jam' => $record->jam_mulai && $record->jam_selesai
                ? substr($record->jam_mulai, 0, 5).'–'.substr($record->jam_selesai, 0, 5)
                : '',
        ];
    }
}
