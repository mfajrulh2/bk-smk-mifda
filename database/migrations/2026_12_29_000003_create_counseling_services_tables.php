<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('counseling_services')) {
            Schema::create('counseling_services', function (Blueprint $table) {
                $table->id();
                $table->enum('service_type', ['klasikal', 'individu', 'kelompok']);
                $table->date('service_date');
                $table->foreignId('class_id')->nullable()->constrained('classes')->nullOnDelete();
                $table->string('field', 50)->nullable(); // Pribadi, Sosial, Belajar, Karier
                $table->string('topic');
                $table->text('description')->nullable();
                $table->text('result')->nullable();
                $table->text('notes')->nullable();
                $table->enum('status', ['terjadwal', 'selesai', 'tindak_lanjut'])->default('selesai');
                $table->foreignId('counselor_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['service_type', 'service_date']);
            });
        }

        if (!Schema::hasTable('counseling_service_students')) {
            Schema::create('counseling_service_students', function (Blueprint $table) {
                $table->id();
                $table->foreignId('counseling_service_id')->constrained('counseling_services')->cascadeOnDelete();
                $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['counseling_service_id', 'student_id'], 'cs_student_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('counseling_service_students');
        Schema::dropIfExists('counseling_services');
    }
};
