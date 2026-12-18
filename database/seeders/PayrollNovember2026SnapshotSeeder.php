<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PayrollNovember2026SnapshotSeeder extends Seeder
{
    /**
     * Seed snapshot laporan payroll November 2026.
     */
    public function run(): void
    {
        $snapshot = json_decode(
            file_get_contents(__DIR__.'/data/payroll-november-2026-snapshot.json'),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );
        $run = $snapshot['run'];
        $items = $snapshot['items'];

        DB::transaction(function () use ($run, $items) {
            if ($run['generated_by'] !== null && ! DB::table('users')->where('id', $run['generated_by'])->exists()) {
                $run['generated_by'] = DB::table('users')->value('id');
            }

            $existing = DB::table('payroll_runs')
                ->where('bulan', $run['bulan'])
                ->where('tahun', $run['tahun'])
                ->first();

            if ($existing) {
                $runId = $existing->id;
                DB::table('payroll_runs')->where('id', $runId)->update($run);
                DB::table('payroll_run_items')->where('payroll_run_id', $runId)->delete();
            } else {
                $runId = DB::table('payroll_runs')->insertGetId($run);
            }

            $employeeIds = DB::table('employees')->pluck('id', 'nik');
            $rows = array_map(function (array $item) use ($runId, $employeeIds) {
                $item['payroll_run_id'] = $runId;
                $item['employee_id'] = $employeeIds[$item['nik']] ?? null;

                return $item;
            }, $items);

            foreach (array_chunk($rows, 100) as $chunk) {
                DB::table('payroll_run_items')->insert($chunk);
            }
        });
    }
}
