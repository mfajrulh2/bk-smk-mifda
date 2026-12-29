<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentViolation;
use App\Models\User;
use App\Models\ViolationType;
use Tests\TestCase;

class SchoolManagementTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');
        $this->seed();
    }

    public function test_login_page_is_accessible(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertSee('E-DISIPLIN SEKOLAH');
    }

    public function test_admin_can_login_and_access_dashboard(): void
    {
        $admin = User::where('role', 'admin')->first();

        $response = $this->post('/login', [
            'login' => $admin->username,
            'password' => 'admin123',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($admin);

        $dashResponse = $this->actingAs($admin)->get('/dashboard');
        $dashResponse->assertStatus(200);
        $dashResponse->assertSee('Dashboard Ringkasan Sekolah');
    }

    public function test_attendance_can_be_saved(): void
    {
        $guru = User::where('role', 'guru')->first();
        $class = SchoolClass::first();
        $student = Student::where('class_id', $class->id)->first();

        $response = $this->actingAs($guru)->post(route('attendance.save'), [
            'class_id' => $class->id,
            'month' => 11,
            'year' => 2026,
            'effective_days' => 22,
            'recap' => [
                $student->id => [
                    'sakit' => 2,
                    'izin' => 1,
                    'alpa' => 0,
                    'notes' => 'Sakit demam',
                ]
            ]
        ]);

        $response->assertSessionHas('success');
        $this->assertDatabaseHas('monthly_attendances', [
            'student_id' => $student->id,
            'class_id' => $class->id,
            'month' => 11,
            'year' => 2026,
            'effective_days' => 22,
            'hadir' => 19, // 22 - (2 + 1 + 0)
            'sakit' => 2,
            'izin' => 1,
            'alpa' => 0,
        ]);
    }

    public function test_violation_create_page_has_class_filter_and_students(): void
    {
        $guru = User::where('role', 'guru')->first();

        $response = $this->actingAs($guru)->get(route('violations.create'));
        $response->assertStatus(200);
        $response->assertSee('Filter Berdasarkan Kelas');
        $response->assertSee('Cari Nama / NISN Murid');
    }

    public function test_violation_can_be_recorded(): void
    {
        $guru = User::where('role', 'guru')->first();
        $student = Student::first();
        $violationType = ViolationType::first();

        $response = $this->actingAs($guru)->post(route('violations.store'), [
            'student_id' => $student->id,
            'violation_type_id' => $violationType->id,
            'violation_date' => date('Y-m-d'),
            'violation_time' => '07:30',
            'notes' => 'Catatan pengujian pelanggaran',
        ]);

        $response->assertSessionHas('success');
        $this->assertDatabaseHas('student_violations', [
            'student_id' => $student->id,
            'violation_type_id' => $violationType->id,
            'notes' => 'Catatan pengujian pelanggaran',
        ]);
    }

    public function test_daily_attendance_page_and_save_and_sync(): void
    {
        $guru = User::where('role', 'guru')->first();
        $class = SchoolClass::first();
        $students = Student::where('class_id', $class->id)->where('status', 'aktif')->take(2)->get();
        $this->assertCount(2, $students);

        $date = '2026-12-15';

        // 1. Halaman input harian dapat diakses
        $pageResponse = $this->actingAs($guru)->get(route('attendance.daily', [
            'class_id' => $class->id,
            'date' => $date,
        ]));
        $pageResponse->assertStatus(200);
        $pageResponse->assertSee('Input Presensi Harian');
        $pageResponse->assertSee($students[0]->name);
        $pageResponse->assertSee('Selasa, 15 Desember 2026');
        $pageResponse->assertDontSee('Terlambat (T)');

        // 2. Pastikan status 'terlambat' ditolak validasi
        $invalidResponse = $this->actingAs($guru)->post(route('attendance.daily.save'), [
            'class_id' => $class->id,
            'date' => $date,
            'attendance' => [
                $students[0]->id => ['status' => 'terlambat', 'notes' => 'Telat'],
            ],
        ]);
        $invalidResponse->assertSessionHasErrors('attendance.' . $students[0]->id . '.status');

        // 3. Simpan presensi harian (H, S, I, A)
        $saveResponse = $this->actingAs($guru)->post(route('attendance.daily.save'), [
            'class_id' => $class->id,
            'date' => $date,
            'attendance' => [
                $students[0]->id => ['status' => 'hadir', 'notes' => null],
                $students[1]->id => ['status' => 'sakit', 'notes' => 'Demam tinggi'],
            ],
        ]);
        $saveResponse->assertSessionHas('success');

        $record0 = AttendanceRecord::where('student_id', $students[0]->id)->whereDate('date', $date)->first();
        $record1 = AttendanceRecord::where('student_id', $students[1]->id)->whereDate('date', $date)->first();
        $this->assertNotNull($record0);
        $this->assertEquals('hadir', $record0->status);
        $this->assertNotNull($record1);
        $this->assertEquals('sakit', $record1->status);
        $this->assertEquals('Demam tinggi', $record1->notes);

        // 4. Perbarui status di tanggal yang sama (tidak duplikat)
        $this->actingAs($guru)->post(route('attendance.daily.save'), [
            'class_id' => $class->id,
            'date' => $date,
            'attendance' => [
                $students[0]->id => ['status' => 'hadir', 'notes' => 'Hadir tepat waktu'],
                $students[1]->id => ['status' => 'izin', 'notes' => 'Urusan keluarga'],
            ],
        ])->assertSessionHas('success');

        $this->assertEquals(1, AttendanceRecord::where('student_id', $students[0]->id)->whereDate('date', $date)->count());
        $this->assertEquals('hadir', AttendanceRecord::where('student_id', $students[0]->id)->whereDate('date', $date)->first()->status);
        $this->assertEquals('izin', AttendanceRecord::where('student_id', $students[1]->id)->whereDate('date', $date)->first()->status);

        // 5. Halaman matriks rekap harian dapat diakses
        $recapResponse = $this->actingAs($guru)->get(route('attendance.daily.recap', [
            'class_id' => $class->id,
            'month' => 12,
            'year' => 2026,
        ]));
        $recapResponse->assertStatus(200);
        $recapResponse->assertSee('Matriks Presensi Harian');
        $recapResponse->assertSee('Desember 2026');
        $recapResponse->assertDontSee('Terlambat');

        // 6. Sinkronisasi ke rekap bulanan
        $syncResponse = $this->actingAs($guru)->post(route('attendance.daily.sync'), [
            'class_id' => $class->id,
            'month' => 12,
            'year' => 2026,
        ]);
        $syncResponse->assertSessionHas('success');
        $this->assertDatabaseHas('monthly_attendances', [
            'student_id' => $students[0]->id,
            'class_id' => $class->id,
            'month' => 12,
            'year' => 2026,
            'hadir' => 1,
            'sakit' => 0,
            'izin' => 0,
            'alpa' => 0,
        ]);
        $this->assertDatabaseHas('monthly_attendances', [
            'student_id' => $students[1]->id,
            'class_id' => $class->id,
            'month' => 12,
            'year' => 2026,
            'hadir' => 0,
            'izin' => 1,
        ]);

        // 6. Export Excel/CSV harian
        $exportResponse = $this->actingAs($guru)->get(route('attendance.daily.export', [
            'class_id' => $class->id,
            'month' => 12,
            'year' => 2026,
        ]));
        $exportResponse->assertStatus(200);
        $exportResponse->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    public function test_public_nisn_portal_search(): void
    {
        $student = Student::first();

        $response = $this->get(route('portal.search', ['nisn' => $student->nisn]));
        $response->assertStatus(200);
        $response->assertSee($student->name);
        $response->assertSee($student->nisn);
    }
}
