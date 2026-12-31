<?php

namespace App\Http\Controllers;

use App\Models\CounselingService;
use App\Models\ParentSummons;
use App\Models\SanctionThreshold;
use App\Models\SchoolClass;
use App\Models\SchoolSetting;
use App\Models\Student;
use App\Models\User;
use App\Models\ViolationCategory;
use App\Models\ViolationType;
use App\Services\XlsxExporter;
use App\Services\XlsxReader;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Storage;

class MasterDataController extends Controller
{
    // ==================== STUDENTS ====================
    public function students(Request $request)
    {
        $query = Student::with(['class', 'violations', 'pointRestorations']);

        if ($request->filled('class_id')) {
            $query->where('class_id', $request->class_id);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('nisn', 'like', "%{$search}%")
                  ->orWhere('nis', 'like', "%{$search}%")
                  ->orWhere('address', 'like', "%{$search}%");
            });
        }

        $students = $query->orderBy('name')->paginate(20)->withQueryString();
        $classes = SchoolClass::all();

        return view('master.students.index', compact('students', 'classes'));
    }

    public function studentCreate()
    {
        $classes = SchoolClass::all();
        return view('master.students.create', compact('classes'));
    }

    public function studentStore(Request $request)
    {
        $request->validate([
            'nisn' => 'required|string|unique:students,nisn|max:20',
            'nis' => 'nullable|string|unique:students,nis|max:20',
            'name' => 'required|string|max:255',
            'gender' => 'required|in:L,P',
            'class_id' => 'required|exists:classes,id',
            'phone' => 'nullable|string|max:20',
            'parent_name' => 'nullable|string|max:255',
            'parent_phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'create_user_account' => 'nullable|boolean',
        ]);

        $userId = null;
        if ($request->boolean('create_user_account')) {
            $user = User::create([
                'name' => $request->name . ' (Siswa/Ortu)',
                'username' => $request->nisn,
                'email' => $request->nisn . '@siswa.sekolah.sch.id',
                'password' => Hash::make($request->nisn), // default password = NISN
                'role' => 'siswa_ortu',
                'phone' => $request->parent_phone,
                'identifier_number' => $request->nisn,
            ]);
            $userId = $user->id;
        }

        $student = Student::create([
            'nisn' => $request->nisn,
            'nis' => $request->nis,
            'name' => $request->name,
            'gender' => $request->gender,
            'class_id' => $request->class_id,
            'phone' => $request->phone,
            'parent_name' => $request->parent_name,
            'parent_phone' => $request->parent_phone,
            'address' => $request->address,
            'user_id' => $userId,
            'status' => 'aktif',
        ]);

        return redirect()->route('master.students')->with('success', 'Data siswa berhasil ditambahkan.');
    }

    public function studentShow($id)
    {
        $student = Student::with(['class', 'violations.violationType.category', 'violations.reporter', 'pointRestorations', 'summons', 'attendanceRecords'])
            ->findOrFail($id);

        $counselingHistory = CounselingService::with(['schoolClass', 'counselor'])
            ->where(function ($q) use ($student) {
                $q->whereHas('students', fn ($sq) => $sq->where('students.id', $student->id))
                    ->orWhere(function ($cq) use ($student) {
                        $cq->where('service_type', 'klasikal')
                            ->where('class_id', $student->class_id);
                    });
            })
            ->latest('service_date')
            ->latest('id')
            ->get();

        return view('master.students.show', compact('student', 'counselingHistory'));
    }

    public function studentEdit($id)
    {
        $student = Student::findOrFail($id);
        $classes = SchoolClass::all();
        return view('master.students.edit', compact('student', 'classes'));
    }

    public function studentUpdate(Request $request, $id)
    {
        $student = Student::findOrFail($id);

        $request->validate([
            'nisn' => 'required|string|max:20|unique:students,nisn,' . $student->id,
            'nis' => 'nullable|string|max:20|unique:students,nis,' . $student->id,
            'name' => 'required|string|max:255',
            'gender' => 'required|in:L,P',
            'class_id' => 'required|exists:classes,id',
            'phone' => 'nullable|string|max:20',
            'parent_name' => 'nullable|string|max:255',
            'parent_phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'status' => 'required|in:aktif,lulus,mutasi,drop_out',
        ]);

        $student->update($request->all());

        return redirect()->route('master.students.show', $student->id)->with('success', 'Data siswa berhasil diperbarui.');
    }

    public function studentDestroy($id)
    {
        $student = Student::findOrFail($id);
        $student->delete();
        return redirect()->route('master.students')->with('success', 'Data siswa berhasil dihapus.');
    }

    public function studentImportTemplate(Request $request)
    {
        if ($request->query('format') === 'csv') {
            $headers = [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="template_import_siswa.csv"',
            ];

            $callback = function () {
                $handle = fopen('php://output', 'w');
                fputs($handle, "\xEF\xBB\xBF");
                fputcsv($handle, ['NISN', 'NIS', 'Nama Siswa', 'Jenis Kelamin (L/P)', 'Nama Kelas', 'Nama Orang Tua', 'No WA Ortu', 'Alamat'], ',', '"', '');
                fputcsv($handle, ["'0081234590", "'698953470001", 'Contoh Siswa Baru', 'L', 'X RPL 1', 'Nama Bapak/Ibu', "'081234567890", 'Jl. Merdeka No. 10'], ',', '"', '');
                fputcsv($handle, ["'0081234591", "'698953470002", 'Contoh Siswi Baru', 'P', 'X TKJ 1', 'Nama Bapak/Ibu', "'081234567891", 'Jl. Sudirman No. 20'], ',', '"', '');
                fclose($handle);
            };

            return response()->stream($callback, 200, $headers);
        }

        return XlsxExporter::download(
            'template_import_siswa.xlsx',
            'Template Siswa',
            ['TEMPLATE IMPOR DATA SISWA (Format Teks untuk NISN, NIS, dan No WA)'],
            ['NISN', 'NIS', 'Nama Siswa', 'Jenis Kelamin (L/P)', 'Nama Kelas', 'Nama Orang Tua', 'No WA Ortu', 'Alamat'],
            [
                ['0081234590', '698953470001', 'Contoh Siswa Baru', 'L', 'X RPL 1', 'Nama Bapak/Ibu', '081234567890', 'Jl. Merdeka No. 10, Ngroto'],
                ['0081234591', '698953470002', 'Contoh Siswi Baru', 'P', 'X TKJ 1', 'Nama Bapak/Ibu', '081234567891', 'Jl. Sudirman No. 20, Gubug'],
            ],
            [15, 18, 28, 18, 14, 22, 16, 36],
            'Tips: Simpan sebagai .xlsx agar NIS panjang tidak berubah menjadi 6.98E+11, dan angka 0 di depan NISN/No WA tidak hilang.'
        );
    }

    public function studentImportProcess(Request $request)
    {
        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt,xlsx|max:5120',
        ], [
            'csv_file.mimes' => 'Format file harus berupa Excel (.xlsx) atau CSV (.csv).',
        ]);

        $file = $request->file('csv_file');
        $extension = strtolower($file->getClientOriginalExtension());

        try {
            $rows = $extension === 'xlsx'
                ? XlsxReader::readRows($file->getRealPath())
                : $this->readCsvRows($file->getRealPath());
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal membaca file impor: ' . $e->getMessage());
        }

        if (empty($rows)) {
            return back()->with('error', 'File impor kosong atau tidak memiliki data siswa.');
        }

        // Skip header row (and optional title row from template .xlsx)
        $headerIndex = null;
        foreach ($rows as $idx => $r) {
            $firstCell = strtoupper(trim((string) ($r[0] ?? '')));
            if ($firstCell === 'NISN') {
                $headerIndex = $idx;
                break;
            }
        }
        $dataRows = $headerIndex !== null
            ? array_slice($rows, $headerIndex + 1)
            : array_slice($rows, 1);

        $imported = 0;
        $updated = 0;
        $warnings = [];
        $scientificDetected = false;

        foreach ($dataRows as $idx => $row) {
            $lineNumber = ($headerIndex !== null ? $headerIndex + 2 : 2) + $idx;

            $nisn = $this->cleanImportIdentifier($row[0] ?? null);
            $nis = $this->cleanImportIdentifier($row[1] ?? null);
            $name = isset($row[2]) ? trim((string) $row[2]) : '';

            // Skip blank rows
            if ($nisn === null && $name === '') {
                continue;
            }

            if ($nisn === null || $name === '') {
                $warnings[] = "Baris {$lineNumber}: NISN atau Nama Siswa kosong (dilewati).";
                continue;
            }

            if (preg_match('/^\d+(\.\d+)?[eE]\+\d+$/', $nisn)) {
                $scientificDetected = true;
                $warnings[] = "Baris {$lineNumber} ({$name}): NISN terpotong notasi ilmiah ({$nisn}).";
                continue;
            }

            if ($nis !== null && ($nis === '-' || $nis === '')) {
                $nis = null;
            }

            // Detect scientific notation in NIS caused by Excel CSV export (e.g. 6.98953E+11)
            if ($nis !== null && preg_match('/^\d+(\.\d+)?[eE]\+\d+$/', $nis)) {
                $scientificDetected = true;
                $warnings[] = "Baris {$lineNumber} ({$name}): NIS '{$nis}' terpotong notasi ilmiah Excel sehingga dikosongkan sementara.";
                $nis = null;
            }

            $genderRaw = strtoupper(trim((string) ($row[3] ?? 'L')));
            $gender = str_starts_with($genderRaw, 'P') ? 'P' : 'L';
            $className = trim((string) ($row[4] ?? '')) ?: 'X UMUM';
            $parentName = isset($row[5]) ? (trim((string) $row[5]) ?: null) : null;
            $parentPhone = $this->cleanImportIdentifier($row[6] ?? null);
            $address = isset($row[7]) ? (trim((string) $row[7]) ?: null) : null;

            $level = 'X';
            if (preg_match('/^(XII|XI|X)\b/i', $className, $m)) {
                $level = strtoupper($m[1]);
            }

            $class = SchoolClass::firstOrCreate(
                ['name' => $className],
                ['level' => $level, 'major' => 'Umum']
            );

            $student = Student::where('nisn', $nisn)->first();

            // Prevent UNIQUE constraint crash when NIS belongs to another student
            if ($nis !== null) {
                $nisOwner = Student::where('nis', $nis)
                    ->when($student, fn ($q) => $q->where('id', '!=', $student->id))
                    ->first();
                if ($nisOwner) {
                    $warnings[] = "Baris {$lineNumber} ({$name}): NIS '{$nis}' sudah dipakai oleh {$nisOwner->name} sehingga NIS tidak disimpan.";
                    $nis = null;
                }
            }

            if ($student) {
                $student->update([
                    'nis' => $nis ?: $student->nis,
                    'name' => $name,
                    'gender' => $gender,
                    'class_id' => $class->id,
                    'parent_name' => $parentName,
                    'parent_phone' => $parentPhone,
                    'address' => $address,
                ]);
                $updated++;
            } else {
                Student::create([
                    'nisn' => $nisn,
                    'nis' => $nis,
                    'name' => $name,
                    'gender' => $gender,
                    'class_id' => $class->id,
                    'parent_name' => $parentName,
                    'parent_phone' => $parentPhone,
                    'address' => $address,
                    'status' => 'aktif',
                ]);
                $imported++;
            }
        }

        $message = "Proses impor selesai! {$imported} siswa baru ditambahkan, {$updated} siswa diperbarui.";

        if (!empty($warnings)) {
            $preview = implode(' ', array_slice($warnings, 0, 5));
            if (count($warnings) > 5) {
                $preview .= ' (+' . (count($warnings) - 5) . ' catatan lainnya)';
            }
            if ($scientificDetected) {
                $preview .= ' Tips: Unggah file berformat Excel (.xlsx) asli — jangan CSV yang disimpan ulang Excel — agar NIS panjang tidak berubah menjadi 6.98953E+11.';
            }

            return back()
                ->with('success', $message)
                ->with('error', 'Catatan impor (' . count($warnings) . ' baris): ' . $preview);
        }

        return back()->with('success', $message);
    }

    /**
     * @return array<int, array<int, string>>
     */
    protected function readCsvRows(string $filePath): array
    {
        $handle = fopen($filePath, 'r');
        if ($handle === false) {
            throw new \RuntimeException('Tidak dapat membuka file CSV.');
        }

        try {
            // Strip UTF-8 BOM if present
            $bom = fread($handle, 3);
            if ($bom !== "\xEF\xBB\xBF") {
                rewind($handle);
            }

            $firstLine = fgets($handle);
            if ($firstLine === false) {
                return [];
            }

            // Auto-detect delimiter (Excel Indonesia commonly exports ';')
            $commaCount = substr_count($firstLine, ',');
            $semiCount = substr_count($firstLine, ';');
            $tabCount = substr_count($firstLine, "\t");

            $delimiter = ',';
            if ($semiCount > $commaCount && $semiCount >= $tabCount) {
                $delimiter = ';';
            } elseif ($tabCount > $commaCount && $tabCount > $semiCount) {
                $delimiter = "\t";
            }

            rewind($handle);
            $bom = fread($handle, 3);
            if ($bom !== "\xEF\xBB\xBF") {
                rewind($handle);
            }

            $rows = [];
            while (($row = fgetcsv($handle, 0, $delimiter, '"', '')) !== false) {
                $rows[] = array_map(fn ($v) => (string) ($v ?? ''), $row);
            }

            return $rows;
        } finally {
            fclose($handle);
        }
    }

    protected function cleanImportIdentifier(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $clean = trim((string) $value);
        // Strip leading apostrophe added by Excel to keep leading zeroes
        $clean = ltrim($clean, "'`");
        $clean = trim($clean);

        return $clean === '' ? null : $clean;
    }

    // ==================== CLASSES ====================
    public function classes()
    {
        $classes = SchoolClass::with('homeroomTeacher')->withCount('students')->get();
        $teachers = User::whereIn('role', ['guru', 'admin'])->get();
        return view('master.classes.index', compact('classes', 'teachers'));
    }

    public function classStore(Request $request)
    {
        $request->validate([
            'name' => 'required|string|unique:classes,name|max:50',
            'level' => 'required|string|max:10',
            'major' => 'nullable|string|max:100',
            'homeroom_teacher_id' => 'nullable|exists:users,id',
            'academic_year' => 'nullable|string|max:20',
        ]);

        SchoolClass::create($request->all());

        return back()->with('success', 'Kelas baru berhasil ditambahkan.');
    }

    public function classUpdate(Request $request, $id)
    {
        $class = SchoolClass::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:50|unique:classes,name,' . $class->id,
            'level' => 'required|string|max:10',
            'major' => 'nullable|string|max:100',
            'homeroom_teacher_id' => 'nullable|exists:users,id',
        ]);

        $class->update($request->all());

        return back()->with('success', 'Data kelas berhasil diperbarui.');
    }

    public function classDestroy($id)
    {
        $class = SchoolClass::findOrFail($id);
        $class->delete();
        return back()->with('success', 'Kelas berhasil dihapus.');
    }

    // ==================== VIOLATION TYPES ====================
    public function violationTypes()
    {
        $categories = ViolationCategory::with('violationTypes')->get();
        return view('master.violations.index', compact('categories'));
    }

    public function violationTypeStore(Request $request)
    {
        $request->validate([
            'category_id' => 'required|exists:violation_categories,id',
            'name' => 'required|string|max:255',
            'points' => 'required|integer|min:1',
            'default_sanction' => 'nullable|string|max:255',
        ]);

        ViolationType::create($request->all());

        return back()->with('success', 'Jenis pelanggaran baru berhasil ditambahkan.');
    }

    public function violationTypeUpdate(Request $request, $id)
    {
        $type = ViolationType::findOrFail($id);

        $request->validate([
            'category_id' => 'nullable|exists:violation_categories,id',
            'name' => 'required|string|max:255',
            'points' => 'required|integer|min:1',
            'default_sanction' => 'nullable|string|max:255',
        ]);

        $type->update($request->only(['category_id', 'name', 'points', 'default_sanction']));

        return back()->with('success', 'Jenis pelanggaran berhasil diperbarui.');
    }

    public function violationTypeDestroy($id)
    {
        $type = ViolationType::findOrFail($id);
        $type->delete();
        return back()->with('success', 'Jenis pelanggaran berhasil dihapus.');
    }

    // ==================== SANCTION THRESHOLDS ====================
    public function sanctionThresholds()
    {
        $thresholds = SanctionThreshold::orderBy('min_points')->get();
        return view('master.thresholds.index', compact('thresholds'));
    }

    public function sanctionThresholdUpdate(Request $request, $id)
    {
        $threshold = SanctionThreshold::findOrFail($id);
        $threshold->update([
            'min_points' => $request->min_points,
            'action_name' => $request->action_name,
            'description' => $request->description,
            'requires_summons' => $request->boolean('requires_summons'),
        ]);

        return back()->with('success', 'Aturan sanksi berhasil diperbarui.');
    }

    // ==================== USERS ====================
    public function users()
    {
        $users = User::orderBy('name')->paginate(15);
        return view('master.users.index', compact('users'));
    }

    public function userStore(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|unique:users,username|max:50',
            'email' => 'required|email|unique:users,email|max:255',
            'password' => 'required|string|min:6',
            'role' => 'required|in:admin,guru,bk,siswa_ortu',
            'phone' => 'nullable|string|max:20',
            'identifier_number' => 'nullable|string|max:50',
        ]);

        User::create([
            'name' => $request->name,
            'username' => $request->username,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => $request->role,
            'phone' => $request->phone,
            'identifier_number' => $request->identifier_number,
        ]);

        return back()->with('success', 'Pengguna baru berhasil ditambahkan.');
    }

    public function userUpdate(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . $user->id,
            'role' => 'required|in:admin,guru,bk,siswa_ortu',
            'phone' => 'nullable|string|max:20',
            'identifier_number' => 'nullable|string|max:50',
            'password' => 'nullable|string|min:6',
        ]);

        $user->name = $request->name;
        $user->email = $request->email;
        $user->role = $request->role;
        $user->phone = $request->phone;
        $user->identifier_number = $request->identifier_number;

        if ($request->filled('password')) {
            $user->password = Hash::make($request->password);
        }

        $user->save();

        return back()->with('success', 'Data pengguna berhasil diperbarui.');
    }

    // ==================== SETTINGS ====================
    public function settings()
    {
        $settings = SchoolSetting::getSettings();
        return view('master.settings.index', compact('settings'));
    }

    public function settingsUpdate(Request $request)
    {
        $settings = SchoolSetting::getSettings();

        $request->validate([
            'foundation_name' => 'nullable|string|max:255',
            'institution_subtitle' => 'nullable|string|max:255',
            'school_name' => 'required|string|max:255',
            'school_code' => 'nullable|string|max:100',
            'school_address' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:100',
            'school_phone' => 'nullable|string|max:50',
            'school_email' => 'nullable|email|max:255',
            'school_website' => 'nullable|string|max:255',
            'principal_name' => 'nullable|string|max:255',
            'principal_nip' => 'nullable|string|max:50',
            'counseling_head_name' => 'nullable|string|max:255',
            'counseling_head_nip' => 'nullable|string|max:50',
            'active_academic_year' => 'required|string|max:20',
            'active_semester' => 'required|in:Ganjil,Genap',
            'wa_gateway_token' => 'nullable|string|max:255',
            'wa_gateway_endpoint' => 'nullable|string|max:255',
            'school_logo' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048',
            'remove_logo' => 'nullable|boolean',
        ]);

        $data = $request->except(['school_logo', 'remove_logo']);

        if ($request->boolean('remove_logo') && $settings->logo_path) {
            if (Storage::disk('public')->exists($settings->logo_path)) {
                Storage::disk('public')->delete($settings->logo_path);
            }
            $data['logo_path'] = null;
        }

        if ($request->hasFile('school_logo')) {
            if ($settings->logo_path && Storage::disk('public')->exists($settings->logo_path)) {
                Storage::disk('public')->delete($settings->logo_path);
            }
            $data['logo_path'] = $request->file('school_logo')->store('logos', 'public');
        }

        $settings->update($data);

        return back()->with('success', 'Pengaturan sekolah, kop surat, logo, dan WhatsApp gateway berhasil diperbarui.');
    }
}
