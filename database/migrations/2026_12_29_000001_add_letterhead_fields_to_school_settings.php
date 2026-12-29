<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('school_settings', function (Blueprint $table) {
            if (!Schema::hasColumn('school_settings', 'foundation_name')) {
                $table->string('foundation_name')->nullable()->default('YAYASAN MIFTAHUL HUDA GROBOGAN')->after('id');
            }
            if (!Schema::hasColumn('school_settings', 'institution_subtitle')) {
                $table->string('institution_subtitle')->nullable()->default('SEKOLAH MENENGAH KEJURUAN BERBASIS PONDOK PESANTREN')->after('foundation_name');
            }
            if (!Schema::hasColumn('school_settings', 'school_website')) {
                $table->string('school_website')->nullable()->after('school_email');
            }
            if (!Schema::hasColumn('school_settings', 'city')) {
                $table->string('city')->nullable()->default('Grobogan')->after('school_address');
            }
        });
    }

    public function down(): void
    {
        Schema::table('school_settings', function (Blueprint $table) {
            $drops = [];
            foreach (['foundation_name', 'institution_subtitle', 'school_website', 'city'] as $col) {
                if (Schema::hasColumn('school_settings', $col)) {
                    $drops[] = $col;
                }
            }
            if (!empty($drops)) {
                $table->dropColumn($drops);
            }
        });
    }
};
