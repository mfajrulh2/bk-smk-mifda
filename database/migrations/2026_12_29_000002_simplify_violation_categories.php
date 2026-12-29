<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $kewajibanId = DB::table('violation_categories')->where('name', 'Pelanggaran Kewajiban')->value('id');
        if (!$kewajibanId) {
            $kewajibanId = DB::table('violation_categories')->insertGetId([
                'name' => 'Pelanggaran Kewajiban',
                'description' => 'Pelanggaran karena tidak melaksanakan kewajiban sebagai siswa (kehadiran, seragam, atribut, kerapian).',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $laranganId = DB::table('violation_categories')->where('name', 'Pelanggaran Larangan')->value('id');
        if (!$laranganId) {
            $laranganId = DB::table('violation_categories')->insertGetId([
                'name' => 'Pelanggaran Larangan',
                'description' => 'Pelanggaran karena melakukan perbuatan yang dilarang tata tertib sekolah.',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Re-map existing violation types safely without losing student_violations references
        $types = DB::table('violation_types')
            ->whereNotIn('category_id', [$kewajibanId, $laranganId])
            ->get();

        $kewajibanKeywords = [
            'terlambat',
            'membolos',
            'tidak masuk',
            'alpa',
            'seragam',
            'dasi',
            'sabuk',
            'topi',
            'sepatu',
            'kaos kaki',
            'rambut',
            'upacara',
            'atribut',
            'piket',
            'tugas',
            'hadir',
        ];

        foreach ($types as $type) {
            $nameLower = mb_strtolower($type->name);
            $isKewajiban = false;
            foreach ($kewajibanKeywords as $kw) {
                if (str_contains($nameLower, $kw)) {
                    $isKewajiban = true;
                    break;
                }
            }

            DB::table('violation_types')
                ->where('id', $type->id)
                ->update([
                    'category_id' => $isKewajiban ? $kewajibanId : $laranganId,
                    'updated_at' => now(),
                ]);
        }

        // Remove old unused categories
        DB::table('violation_categories')
            ->whereNotIn('id', [$kewajibanId, $laranganId])
            ->delete();
    }

    public function down(): void
    {
        // Data consolidation is intentionally irreversible
    }
};
