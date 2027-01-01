<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\CounselingService;
use App\Models\Holiday;
use App\Models\ParentSummons;
use App\Models\SchoolClass;
use App\Models\SchoolSetting;
use App\Models\Student;
use App\Models\StudentViolation;
use App\Models\User;
use App\Models\ViolationCategory;
use App\Models\ViolationType;
use App\Services\DatabaseBackupService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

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
        $response->assertDontSee('Akun Demo Pengujian');
        $response->assertDontSee('admin123');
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
        $response->assertSee('Cari Jenis Pelanggaran');
        $response->assertSee('Kategori (Otomatis)');
        $response->assertSee('Pelanggaran Kewajiban');
        $response->assertSee('Pelanggaran Larangan');
        $response->assertDontSee('Waktu / Jam Kejadian');
        $response->assertDontSee('name="violation_time"', false);

        // Pastikan hanya ada 2 kategori utama
        $this->assertEquals(2, ViolationCategory::count());
        $this->assertDatabaseHas('violation_categories', ['name' => 'Pelanggaran Kewajiban']);
        $this->assertDatabaseHas('violation_categories', ['name' => 'Pelanggaran Larangan']);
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
            'notes' => 'Catatan pengujian pelanggaran',
        ]);

        $response->assertSessionHas('success');
        $this->assertDatabaseHas('student_violations', [
            'student_id' => $student->id,
            'violation_type_id' => $violationType->id,
            'notes' => 'Catatan pengujian pelanggaran',
        ]);

        $violation = StudentViolation::where('notes', 'Catatan pengujian pelanggaran')->first();
        $showRes = $this->actingAs($guru)->get(route('violations.show', $violation->id));
        $showRes->assertStatus(200);
        $showRes->assertDontSee('WIB)');

        $indexRes = $this->actingAs($guru)->get(route('violations.index'));
        $indexRes->assertStatus(200);
        $indexRes->assertDontSee('WIB');
    }

    public function test_settings_can_update_letterhead_and_logo_and_render_on_print(): void
    {
        Storage::fake('public');
        $admin = User::where('role', 'admin')->first();
        $class = SchoolClass::first();
        $logo = UploadedFile::fake()->image('logo-sekolah.png', 200, 200);

        $response = $this->actingAs($admin)->put(route('master.settings.update'), [
            'foundation_name' => 'YAYASAN MIFTAHUL HUDA GROBOGAN',
            'institution_subtitle' => 'SEKOLAH MENENGAH KEJURUAN BERBASIS PONDOK PESANTREN',
            'school_name' => 'SMK MIFTAHUL HUDA NGROTO',
            'school_code' => '20300001',
            'school_address' => 'Jl. Ngroto No. 1, Grobogan',
            'city' => 'Grobogan',
            'school_phone' => '0292-123456',
            'school_email' => 'info@smkmifda.sch.id',
            'school_website' => 'www.smkmifda.sch.id',
            'active_academic_year' => '2026/2027',
            'active_semester' => 'Ganjil',
            'school_logo' => $logo,
        ]);

        $response->assertSessionHas('success');
        $settings = SchoolSetting::getSettings()->fresh();
        $this->assertEquals('YAYASAN MIFTAHUL HUDA GROBOGAN', $settings->foundation_name);
        $this->assertEquals('SMK MIFTAHUL HUDA NGROTO', $settings->school_name);
        $this->assertEquals('Grobogan', $settings->city);
        $this->assertNotNull($settings->logo_path);
        Storage::disk('public')->assertExists($settings->logo_path);

        // Pastikan logo dapat diakses lewat route /media/... tanpa bergantung symlink public/storage
        $mediaRes = $this->get('/media/' . ltrim($settings->logo_path, '/'));
        $mediaRes->assertStatus(200);
        $mediaRes->assertHeader('content-type', 'image/png');

        // Path traversal / folder luar tidak boleh diakses
        $this->get('/media/../.env')->assertStatus(404);
        $this->get('/media/other/secret.png')->assertStatus(404);

        // Cek cetak rekap presensi
        $printAttendance = $this->actingAs($admin)->get(route('attendance.print', [
            'class_id' => $class->id,
            'month' => 12,
            'year' => 2026,
        ]));
        $printAttendance->assertStatus(200);
        $printAttendance->assertSee('YAYASAN MIFTAHUL HUDA GROBOGAN');
        $printAttendance->assertSee('SEKOLAH MENENGAH KEJURUAN BERBASIS PONDOK PESANTREN');
        $printAttendance->assertSee('SMK MIFTAHUL HUDA NGROTO');
        $printAttendance->assertSee($settings->logo_path);

        // Cek cetak surat panggilan ortu
        $summons = ParentSummons::first();
        if ($summons) {
            $printSummons = $this->actingAs($admin)->get(route('summons.print', $summons->id));
            $printSummons->assertStatus(200);
            $printSummons->assertSee('YAYASAN MIFTAHUL HUDA GROBOGAN');
            $printSummons->assertSee('SMK MIFTAHUL HUDA NGROTO');
            $printSummons->assertSee('www.smkmifda.sch.id');
            $printSummons->assertSee($settings->logo_path);
        }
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

        // 6. Export Excel (.xlsx) harian
        $exportResponse = $this->actingAs($guru)->get(route('attendance.daily.export', [
            'class_id' => $class->id,
            'month' => 12,
            'year' => 2026,
        ]));
        $exportResponse->assertStatus(200);
        $exportResponse->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertStringContainsString('.xlsx', (string) $exportResponse->headers->get('content-disposition'));

        // Validasi arsip OOXML valid & tidak memuat 'Terlambat'
        $xlsxPath = $exportResponse->getFile()->getPathname();
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($xlsxPath) === true);
        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        $this->assertIsString($sheetXml);
        $this->assertStringContainsString('REKAPITULASI PRESENSI HARIAN', $sheetXml);
        $this->assertStringNotContainsString('Terlambat', $sheetXml);

        // 7. Export Excel (.xlsx) rekap bulanan
        $monthlyExport = $this->actingAs($guru)->get(route('attendance.export', [
            'class_id' => $class->id,
            'month' => 12,
            'year' => 2026,
        ]));
        $monthlyExport->assertStatus(200);
        $monthlyExport->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertStringContainsString('.xlsx', (string) $monthlyExport->headers->get('content-disposition'));

        // 8. Export Excel (.xlsx) laporan pelanggaran (tanpa kolom Waktu)
        $violationExport = $this->actingAs($guru)->get(route('violations.export'));
        $violationExport->assertStatus(200);
        $violationExport->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $vZip = new ZipArchive();
        $this->assertTrue($vZip->open($violationExport->getFile()->getPathname()) === true);
        $vXml = $vZip->getFromName('xl/worksheets/sheet1.xml');
        $vZip->close();
        $this->assertStringContainsString('REKAP DATA PELANGGARAN', $vXml);
        $this->assertStringNotContainsString('<t xml:space="preserve">Waktu</t>', $vXml);
    }

    public function test_student_address_is_visible_and_searchable(): void
    {
        $admin = User::where('role', 'admin')->first();
        $student = Student::first();
        $student->update(['address' => 'Dusun Ngroto RT 02 RW 03, Grobogan']);

        $indexRes = $this->actingAs($admin)->get(route('master.students', ['search' => 'Ngroto']));
        $indexRes->assertStatus(200);
        $indexRes->assertSee('Alamat');
        $indexRes->assertSee('Dusun Ngroto RT 02 RW 03, Grobogan');
        $indexRes->assertSee($student->name);

        $showRes = $this->actingAs($admin)->get(route('master.students.show', $student->id));
        $showRes->assertStatus(200);
        $showRes->assertSee('Dusun Ngroto RT 02 RW 03, Grobogan');
        $showRes->assertSee('Layanan BK');
    }

    public function test_counseling_services_klasikal_individu_kelompok_and_export(): void
    {
        $bk = User::where('role', 'bk')->first();
        $class = SchoolClass::first();
        $students = Student::where('class_id', $class->id)->where('status', 'aktif')->take(3)->get();
        $this->assertCount(3, $students);

        // 1. Halaman index menampilkan 3 jenis layanan
        $indexRes = $this->actingAs($bk)->get(route('counseling.index'));
        $indexRes->assertStatus(200);
        $indexRes->assertSee('Layanan Klasikal');
        $indexRes->assertSee('Layanan Individu');
        $indexRes->assertSee('Layanan Kelompok');

        // 2. Layanan Klasikal (1 kelas / rombel)
        $klasikalRes = $this->actingAs($bk)->post(route('counseling.store'), [
            'service_type' => 'klasikal',
            'service_date' => '2026-12-20',
            'class_id' => $class->id,
            'field' => 'Belajar',
            'topic' => 'Strategi Belajar Efektif',
            'description' => 'Bimbingan klasikal untuk persiapan ujian.',
            'result' => 'Siswa memahami teknik manajemen waktu belajar.',
            'status' => 'selesai',
        ]);
        $klasikalRes->assertSessionHas('success');
        $klasikal = CounselingService::where('topic', 'Strategi Belajar Efektif')->first();
        $this->assertNotNull($klasikal);
        $this->assertEquals('klasikal', $klasikal->service_type);
        $this->assertEquals($class->id, $klasikal->class_id);

        // 3. Layanan Individu (1 murid)
        $individuRes = $this->actingAs($bk)->post(route('counseling.store'), [
            'service_type' => 'individu',
            'service_date' => '2026-12-21',
            'student_id' => $students[0]->id,
            'field' => 'Pribadi',
            'topic' => 'Konseling Motivasi Sekolah',
            'result' => 'Siswa berkomitmen hadir tepat waktu.',
            'status' => 'tindak_lanjut',
        ]);
        $individuRes->assertSessionHas('success');
        $individu = CounselingService::where('topic', 'Konseling Motivasi Sekolah')->first();
        $this->assertNotNull($individu);
        $this->assertEquals(1, $individu->students()->count());
        $this->assertEquals($students[0]->id, $individu->students->first()->id);

        // 4. Layanan Kelompok harus minimal 2 murid
        $invalidGrp = $this->actingAs($bk)->post(route('counseling.store'), [
            'service_type' => 'kelompok',
            'service_date' => '2026-12-22',
            'student_ids' => [$students[0]->id],
            'field' => 'Sosial',
            'topic' => 'Mediasi Pertemanan',
            'status' => 'selesai',
        ]);
        $invalidGrp->assertSessionHasErrors('student_ids');

        // 5. Layanan Kelompok (beberapa murid) berhasil
        $kelompokRes = $this->actingAs($bk)->post(route('counseling.store'), [
            'service_type' => 'kelompok',
            'service_date' => '2026-12-22',
            'student_ids' => [$students[0]->id, $students[1]->id, $students[2]->id],
            'field' => 'Sosial',
            'topic' => 'Kerjasama & Etika Pergaulan',
            'result' => 'Kelompok sepakat saling menghargai.',
            'status' => 'selesai',
        ]);
        $kelompokRes->assertSessionHas('success');
        $kelompok = CounselingService::where('topic', 'Kerjasama & Etika Pergaulan')->first();
        $this->assertNotNull($kelompok);
        $this->assertEquals(3, $kelompok->students()->count());

        // 6. Halaman detail & dossier murid memuat layanan BK
        $showKelompok = $this->actingAs($bk)->get(route('counseling.show', $kelompok->id));
        $showKelompok->assertStatus(200);
        $showKelompok->assertSee('Kerjasama &amp; Etika Pergaulan', false);
        $showKelompok->assertSee($students[0]->name);
        $showKelompok->assertSee($students[2]->name);

        $admin = User::where('role', 'admin')->first();
        $dossier = $this->actingAs($admin)->get(route('master.students.show', $students[0]->id));
        $dossier->assertStatus(200);
        $dossier->assertSee('Strategi Belajar Efektif');
        $dossier->assertSee('Konseling Motivasi Sekolah');
        $dossier->assertSee('Kerjasama &amp; Etika Pergaulan', false);

        // 7. Export Excel (.xlsx) layanan BK
        $exportRes = $this->actingAs($bk)->get(route('counseling.export'));
        $exportRes->assertStatus(200);
        $exportRes->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($exportRes->getFile()->getPathname()) === true);
        $xml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        $this->assertStringContainsString('LAYANAN BIMBINGAN KONSELING', $xml);
        $this->assertStringContainsString('Strategi Belajar Efektif', $xml);

        // 8. Hapus layanan BK
        $this->actingAs($bk)->delete(route('counseling.destroy', $kelompok->id))
            ->assertRedirect(route('counseling.index'));
        $this->assertDatabaseMissing('counseling_services', ['id' => $kelompok->id]);
    }

    public function test_student_import_handles_xlsx_and_duplicate_or_scientific_nis(): void
    {
        $admin = User::where('role', 'admin')->first();

        // 1. Download template .xlsx
        $tplXlsx = $this->actingAs($admin)->get(route('master.students.template'));
        $tplXlsx->assertStatus(200);
        $tplXlsx->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $xlsxPath = $tplXlsx->getFile()->getPathname();

        // 2. Import kembali file template .xlsx (NIS 12 digit & nol di depan NISN/WA utuh)
        $xlsxContent = file_get_contents($xlsxPath);
        $xlsxUpload = UploadedFile::fake()->createWithContent('template_import_siswa.xlsx', $xlsxContent);
        $resXlsx = $this->actingAs($admin)->post(route('master.students.import'), [
            'csv_file' => $xlsxUpload,
        ]);
        $resXlsx->assertSessionHas('success');
        $this->assertDatabaseHas('students', [
            'nisn' => '0081234590',
            'nis' => '698953470001',
            'name' => 'Contoh Siswa Baru',
        ]);

        // 3. Import CSV dengan pemisah titik koma (;), notasi ilmiah (6.98953E+11), dan duplikat NIS
        $csv = implode("\n", [
            "\xEF\xBB\xBFNISN;NIS;Nama Siswa;Jenis Kelamin (L/P);Nama Kelas;Nama Orang Tua;No WA Ortu;Alamat",
            "0116833521;6.98953E+11;Siswa Satu;L;X RPL 1;Bapak Satu;081200000001;\"Desa A, RT 1 RW 2\"",
            "0116833522;6.98953E+11;Siswa Dua;P;X RPL 1;Bapak Dua;081200000002;\"Desa B, RT 3 RW 4\"",
            "0116833523;698953470001;Siswa Tiga;L;XI TKJ 2;Samijan;081285744627;Desa Warukaranganyar",
        ]);
        $csvUpload = UploadedFile::fake()->createWithContent('siswa.csv', $csv);
        $resCsv = $this->actingAs($admin)->post(route('master.students.import'), [
            'csv_file' => $csvUpload,
        ]);
        $resCsv->assertSessionHas('success');
        $resCsv->assertSessionHas('error'); // Ada catatan peringatan notasi ilmiah / duplikat NIS

        $this->assertDatabaseHas('students', [
            'nisn' => '0116833521',
            'nis' => null,
            'name' => 'Siswa Satu',
        ]);
        $this->assertDatabaseHas('students', [
            'nisn' => '0116833522',
            'nis' => null,
            'name' => 'Siswa Dua',
        ]);
        $this->assertDatabaseHas('students', [
            'nisn' => '0116833523',
            'nis' => null, // Bentrok dengan 698953470001 milik Contoh Siswa Baru
            'name' => 'Siswa Tiga',
        ]);
        $this->assertDatabaseHas('classes', [
            'name' => 'XI TKJ 2',
            'level' => 'XI',
        ]);
    }

    public function test_holidays_crud_and_attendance_integration(): void
    {
        $admin = User::where('role', 'admin')->first();
        $guru = User::where('role', 'guru')->first();
        $class = SchoolClass::first();

        // 1. Tambah 1 hari libur nasional
        $this->actingAs($admin)->post(route('master.holidays.store'), [
            'date' => '2026-12-25',
            'name' => 'Hari Raya Natal',
            'type' => 'nasional',
            'description' => 'Libur nasional',
        ])->assertSessionHas('success');

        // 2. Tambah rentang hari libur semester (3 hari)
        $this->actingAs($admin)->post(route('master.holidays.store'), [
            'date' => '2026-12-28',
            'end_date' => '2026-12-30',
            'name' => 'Libur Semester Ganjil',
            'type' => 'semester',
        ])->assertSessionHas('success');

        $this->assertEquals(4, Holiday::whereYear('date', 2026)->count());

        // 3. Halaman Master Hari Libur menampilkan daftar
        $indexRes = $this->actingAs($admin)->get(route('master.holidays', ['year' => 2026]));
        $indexRes->assertStatus(200);
        $indexRes->assertSee('Hari Raya Natal');
        $indexRes->assertSee('Libur Semester Ganjil');

        // 4. Guru (non-admin) tidak bisa mengakses Master Hari Libur
        $this->actingAs($guru)->get(route('master.holidays'))->assertStatus(403);

        // 5. Terintegrasi di Input Presensi Harian (banner libur)
        $dailyRes = $this->actingAs($guru)->get(route('attendance.daily', [
            'class_id' => $class->id,
            'date' => '2026-12-25',
        ]));
        $dailyRes->assertStatus(200);
        $dailyRes->assertSee('Hari Libur: Hari Raya Natal');

        // 6. Terintegrasi di Matriks Rekap Harian (legenda L & tooltip libur)
        $recapRes = $this->actingAs($guru)->get(route('attendance.daily.recap', [
            'class_id' => $class->id,
            'month' => 12,
            'year' => 2026,
        ]));
        $recapRes->assertStatus(200);
        $recapRes->assertSee('LIBUR: Hari Raya Natal');

        // 7. Terintegrasi di Ekspor Excel Harian
        $exportRes = $this->actingAs($guru)->get(route('attendance.daily.export', [
            'class_id' => $class->id,
            'month' => 12,
            'year' => 2026,
        ]));
        $exportRes->assertStatus(200);
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($exportRes->getFile()->getPathname()) === true);
        $xml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        $this->assertStringContainsString('Hari Raya Natal', $xml);

        // 8. Edit & hapus hari libur
        $holiday = Holiday::whereDate('date', '2026-12-25')->first();
        $this->actingAs($admin)->put(route('master.holidays.update', $holiday->id), [
            'date' => '2026-12-25',
            'name' => 'Libur Natal 2026',
            'type' => 'nasional',
        ])->assertSessionHas('success');
        $this->assertDatabaseHas('holidays', ['id' => $holiday->id, 'name' => 'Libur Natal 2026']);

        $this->actingAs($admin)->delete(route('master.holidays.destroy', $holiday->id))
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('holidays', ['id' => $holiday->id]);

        // Cleanup rentang agar tidak mempengaruhi test lain
        Holiday::whereYear('date', 2026)->delete();
    }

    public function test_database_backup_download_and_restore(): void
    {
        $admin = User::where('role', 'admin')->first();
        $guru = User::where('role', 'guru')->first();
        $service = app(DatabaseBackupService::class);
        $beforeFiles = array_column($service->listBackups(), 'filename');

        try {
            // 1. Non-admin tidak boleh mengakses Backup & Restore
            $this->actingAs($guru)->get(route('master.backup'))->assertStatus(403);

            // 2. Halaman index dapat diakses admin
            $indexRes = $this->actingAs($admin)->get(route('master.backup'));
            $indexRes->assertStatus(200);
            $indexRes->assertSee('Backup &amp; Unduh Database', false);
            $indexRes->assertSee('Restore Data dari File Backup');

            // 3. Buat & unduh backup JSON
            $jsonRes = $this->actingAs($admin)->post(route('master.backup.create'), [
                'format' => 'json',
                'action' => 'download',
            ]);
            $jsonRes->assertStatus(200);
            $jsonPath = $jsonRes->getFile()->getPathname();
            $jsonContent = file_get_contents($jsonPath);
            $decoded = json_decode($jsonContent, true);
            $this->assertIsArray($decoded);
            $this->assertEquals('bk-smk-mifda', $decoded['meta']['app']);
            $this->assertNotEmpty($decoded['tables']['students']);

            // 4. Buat & unduh backup SQL (harus memuat explicit column names)
            $sqlRes = $this->actingAs($admin)->post(route('master.backup.create'), [
                'format' => 'sql',
                'action' => 'download',
            ]);
            $sqlRes->assertStatus(200);
            $sqlContent = file_get_contents($sqlRes->getFile()->getPathname());
            $this->assertStringContainsString('SET FOREIGN_KEY_CHECKS=0;', $sqlContent);
            $this->assertStringContainsString('INSERT INTO `students` (', $sqlContent);

            // 5. Reject file backup JSON tidak valid
            $badUpload = UploadedFile::fake()->createWithContent('bad.json', '{"meta":{"app":"other"},"tables":{}}');
            $this->actingAs($admin)->post(route('master.backup.restore'), [
                'backup_file' => $badUpload,
                'confirm_restore' => '1',
            ])->assertSessionHas('error');

            // 6. Modifikasi data sementara lalu restore dari JSON
            $firstStudent = Student::first();
            $originalName = $firstStudent->name;
            $firstStudent->update(['name' => 'NAMA SEMENTARA TEST RESTORE']);
            $this->assertDatabaseHas('students', ['id' => $firstStudent->id, 'name' => 'NAMA SEMENTARA TEST RESTORE']);

            $goodUpload = UploadedFile::fake()->createWithContent('backup.json', $jsonContent);
            $restoreRes = $this->actingAs($admin)->post(route('master.backup.restore'), [
                'backup_file' => $goodUpload,
                'confirm_restore' => '1',
            ]);
            $restoreRes->assertRedirect(route('master.backup'));
            $restoreRes->assertSessionHas('success');

            $this->assertDatabaseHas('students', ['id' => $firstStudent->id, 'name' => $originalName]);
        } finally {
            // Hapus semua file backup sementara yang dibuat oleh test
            foreach ($service->listBackups() as $b) {
                if (!in_array($b['filename'], $beforeFiles, true)) {
                    $service->deleteBackup($b['filename']);
                }
            }
        }
    }

    public function test_public_nisn_portal_search(): void
    {
        $student = Student::first();

        $response = $this->get(route('portal.search', ['nisn' => $student->nisn]));
        $response->assertStatus(200);
        $response->assertSee('PORTAL INFORMASI WALI MURID');
        $response->assertSee('Portal Informasi Wali Murid');
        $response->assertSee($student->name);
        $response->assertSee($student->nisn);
    }
}
