<?php

namespace App\Http\Controllers\Absensi;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\LeaveRecord;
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

    /**
     * Daftar karyawan beserta riwayat cuti/sakitnya.
     */
    public function index(): JsonResponse
    {
        $pegawai = Employee::query()
            ->forDataPegawai()
            ->whereNotNull('nik')
            ->with([
                'profile:id,employee_id,departemen',
                'leaveRecords' => fn ($query) => $query->orderByDesc('tanggal_mulai')->orderByDesc('id'),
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

        return response()->json(['data' => $this->item($record)], 201);
    }

    /**
     * Hapus satu riwayat cuti/sakit.
     */
    public function destroy(LeaveRecord $leaveRecord): JsonResponse
    {
        $leaveRecord->delete();

        return response()->json(['ok' => true]);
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
