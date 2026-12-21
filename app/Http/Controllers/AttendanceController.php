<?php

namespace App\Http\Controllers;

use App\Models\AttendanceRecord;
use App\Models\MonthlyAttendance;
use App\Models\SchoolClass;
use App\Models\SchoolSetting;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AttendanceController extends Controller
{
    public function index(Request $request)
    {
        $month = (int) $request->input('month', Carbon::now()->month);
        $year = (int) $request->input('year', Carbon::now()->year);

        $classes = SchoolClass::withCount('students')->get();

        $statsPerClass = [];
        foreach ($classes as $c) {
            $records = MonthlyAttendance::where('class_id', $c->id)
                ->where('month', $month)
                ->where('year', $year)
                ->get();

            $totalRecorded = $records->count();
            $effectiveDays = $records->first()?->effective_days ?? 22;
            $totalHadir = (int) $records->sum('hadir');
            $totalSakit = (int) $records->sum('sakit');
            $totalIzin = (int) $records->sum('izin');
            $totalAlpa = (int) $records->sum('alpa');

            $totalPossibleDays = $totalRecorded * $effectiveDays;
            $percentage = $totalPossibleDays > 0 ? round(($totalHadir / $totalPossibleDays) * 100, 1) : 0;

            $statsPerClass[$c->id] = [
                'recorded' => $totalRecorded > 0,
                'total_students' => $c->students_count,
                'total_recorded' => $totalRecorded,
                'effective_days' => $effectiveDays,
                'hadir' => $totalHadir,
                'sakit' => $totalSakit,
                'izin' => $totalIzin,
                'alpa' => $totalAlpa,
                'percentage' => $percentage,
            ];
        }

        return view('attendance.index', compact('classes', 'month', 'year', 'statsPerClass'));
    }

    public function daily(Request $request)
    {
        $classes = SchoolClass::with('homeroomTeacher')->get();
        $classId = $request->input('class_id', $classes->first()?->id);
        $date = $request->input('date', Carbon::today()->format('Y-m-d'));

        try {
            $dateObj = Carbon::parse($date);
            $date = $dateObj->format('Y-m-d');
        } catch (\Throwable $e) {
            $dateObj = Carbon::today();
            $date = $dateObj->format('Y-m-d');
        }

        $selectedClass = $classId ? SchoolClass::with('homeroomTeacher')->find($classId) : $classes->first();

        if ($selectedClass) {
            $students = Student::where('class_id', $selectedClass->id)
                ->where('status', 'aktif')
                ->orderBy('name')
                ->get();

            $existingRecords = AttendanceRecord::where('class_id', $selectedClass->id)
                ->whereDate('date', $date)
                ->get()
                ->keyBy('student_id');
        } else {
            $students = collect();
            $existingRecords = collect();
        }

        $alreadyRecorded = $existingRecords->isNotEmpty();

        return view('attendance.daily', compact(
            'classes',
            'selectedClass',
            'date',
            'dateObj',
            'students',
            'existingRecords',
            'alreadyRecorded'
        ));
    }

    public function saveDaily(Request $request)
    {
        $request->validate([
            'class_id' => 'required|exists:classes,id',
            'date' => 'required|date',
            'attendance' => 'required|array',
            'attendance.*.status' => 'required|in:hadir,sakit,izin,alpa,terlambat',
            'attendance.*.notes' => 'nullable|string|max:255',
        ]);

        $classId = (int) $request->input('class_id');
        $date = Carbon::parse($request->input('date'))->format('Y-m-d');
        $entries = $request->input('attendance');
        $userId = Auth::id();

        $selectedClass = SchoolClass::findOrFail($classId);
        $formattedDate = Carbon::parse($date)->translatedFormat('d F Y');

        $counts = [
            'hadir' => 0,
            'sakit' => 0,
            'izin' => 0,
            'alpa' => 0,
            'terlambat' => 0,
        ];

        $validStudentIds = Student::where('class_id', $classId)
            ->pluck('id')
            ->all();

        foreach ($entries as $studentId => $data) {
            $studentId = (int) $studentId;
            if (!in_array($studentId, $validStudentIds, true)) {
                continue;
            }

            $status = $data['status'] ?? 'hadir';
            $notes = $data['notes'] ?? null;

            $existing = AttendanceRecord::where('student_id', $studentId)
                ->whereDate('date', $date)
                ->first();

            if ($existing) {
                $existing->update([
                    'class_id' => $classId,
                    'status' => $status,
                    'notes' => $notes,
                    'recorded_by' => $userId,
                ]);
            } else {
                AttendanceRecord::create([
                    'student_id' => $studentId,
                    'class_id' => $classId,
                    'date' => $date,
                    'status' => $status,
                    'notes' => $notes,
                    'recorded_by' => $userId,
                ]);
            }

            if (isset($counts[$status])) {
                $counts[$status]++;
            }
        }

        return redirect()->route('attendance.daily', [
            'class_id' => $classId,
            'date' => $date,
        ])->with('success', "Presensi harian kelas {$selectedClass->name} tanggal {$formattedDate} berhasil disimpan! (H: {$counts['hadir']}, T: {$counts['terlambat']}, S: {$counts['sakit']}, I: {$counts['izin']}, A: {$counts['alpa']})");
    }

    public function dailyRecap(Request $request)
    {
        $classes = SchoolClass::with('homeroomTeacher')->get();
        $classId = $request->input('class_id', $classes->first()?->id);
        $month = (int) $request->input('month', Carbon::now()->month);
        $year = (int) $request->input('year', Carbon::now()->year);

        $selectedClass = $classId ? SchoolClass::with('homeroomTeacher')->find($classId) : $classes->first();

        $daysInMonth = Carbon::createFromDate($year, $month, 1)->daysInMonth;
        $students = collect();
        $matrix = [];
        $summaryData = [];
        $recordedDates = [];

        if ($selectedClass) {
            $students = Student::where('class_id', $selectedClass->id)
                ->where('status', 'aktif')
                ->orderBy('name')
                ->get();

            $records = AttendanceRecord::where('class_id', $selectedClass->id)
                ->whereMonth('date', $month)
                ->whereYear('date', $year)
                ->get();

            foreach ($records as $rec) {
                $day = (int) Carbon::parse($rec->date)->day;
                $matrix[$rec->student_id][$day] = $rec;
                $recordedDates[$day] = true;
            }
            ksort($recordedDates);
            $recordedDates = array_keys($recordedDates);
            $totalRecordedDays = count($recordedDates);

            foreach ($students as $student) {
                $studentRecords = $records->where('student_id', $student->id);
                $hadir = $studentRecords->where('status', 'hadir')->count();
                $terlambat = $studentRecords->where('status', 'terlambat')->count();
                $sakit = $studentRecords->where('status', 'sakit')->count();
                $izin = $studentRecords->where('status', 'izin')->count();
                $alpa = $studentRecords->where('status', 'alpa')->count();
                $total = $studentRecords->count();

                $pct = $total > 0 ? round((($hadir + $terlambat) / $total) * 100, 1) : 0;

                $summaryData[$student->id] = [
                    'hadir' => $hadir,
                    'terlambat' => $terlambat,
                    'sakit' => $sakit,
                    'izin' => $izin,
                    'alpa' => $alpa,
                    'total' => $total,
                    'percentage' => $pct,
                ];
            }
        } else {
            $totalRecordedDays = 0;
        }

        return view('attendance.daily-recap', compact(
            'classes',
            'selectedClass',
            'month',
            'year',
            'daysInMonth',
            'students',
            'matrix',
            'summaryData',
            'recordedDates',
            'totalRecordedDays'
        ));
    }

    public function syncDailyToMonthly(Request $request)
    {
        $request->validate([
            'class_id' => 'required|exists:classes,id',
            'month' => 'required|integer|between:1,12',
            'year' => 'required|integer|min:2020|max:2035',
        ]);

        $classId = (int) $request->input('class_id');
        $month = (int) $request->input('month');
        $year = (int) $request->input('year');
        $userId = Auth::id();

        $selectedClass = SchoolClass::findOrFail($classId);
        $monthName = Carbon::createFromDate($year, $month, 1)->translatedFormat('F');

        $records = AttendanceRecord::where('class_id', $classId)
            ->whereMonth('date', $month)
            ->whereYear('date', $year)
            ->get();

        if ($records->isEmpty()) {
            return redirect()->route('attendance.daily.recap', [
                'class_id' => $classId,
                'month' => $month,
                'year' => $year,
            ])->with('error', "Belum ada data presensi harian untuk kelas {$selectedClass->name} pada {$monthName} {$year} yang bisa disinkronkan.");
        }

        $distinctDays = $records->map(fn ($r) => Carbon::parse($r->date)->format('Y-m-d'))->unique()->count();
        $students = Student::where('class_id', $classId)->where('status', 'aktif')->get();

        foreach ($students as $student) {
            $sr = $records->where('student_id', $student->id);
            $sakit = $sr->where('status', 'sakit')->count();
            $izin = $sr->where('status', 'izin')->count();
            $alpa = $sr->where('status', 'alpa')->count();
            $terlambat = $sr->where('status', 'terlambat')->count();
            $hadir = $sr->where('status', 'hadir')->count() + $terlambat;
            $effective = max($distinctDays, $hadir + $sakit + $izin + $alpa);

            $notes = $terlambat > 0 ? "Termasuk {$terlambat}x terlambat (sinkron harian)" : 'Disinkronkan dari presensi harian';

            MonthlyAttendance::updateOrCreate(
                [
                    'student_id' => $student->id,
                    'month' => $month,
                    'year' => $year,
                ],
                [
                    'class_id' => $classId,
                    'effective_days' => $effective,
                    'hadir' => $hadir,
                    'sakit' => $sakit,
                    'izin' => $izin,
                    'alpa' => $alpa,
                    'notes' => $notes,
                    'recorded_by' => $userId,
                ]
            );
        }

        return redirect()->route('attendance.recap', [
            'class_id' => $classId,
            'month' => $month,
            'year' => $year,
        ])->with('success', "Data presensi harian kelas {$selectedClass->name} ({$monthName} {$year}, {$distinctDays} hari terinput) berhasil disinkronkan ke Rekap Bulanan!");
    }

    public function exportDailyExcel(Request $request)
    {
        $classId = $request->input('class_id');
        $month = (int) $request->input('month', Carbon::now()->month);
        $year = (int) $request->input('year', Carbon::now()->year);

        $class = SchoolClass::findOrFail($classId);
        $school = SchoolSetting::getSettings();
        $monthName = Carbon::createFromDate($year, $month, 1)->translatedFormat('F');
        $daysInMonth = Carbon::createFromDate($year, $month, 1)->daysInMonth;

        $students = Student::where('class_id', $class->id)->where('status', 'aktif')->orderBy('name')->get();
        $records = AttendanceRecord::where('class_id', $class->id)
            ->whereMonth('date', $month)
            ->whereYear('date', $year)
            ->get();

        $matrix = [];
        foreach ($records as $rec) {
            $day = (int) Carbon::parse($rec->date)->day;
            $matrix[$rec->student_id][$day] = $rec->status;
        }

        $filename = "Rekap_Presensi_Harian_{$class->name}_{$monthName}_{$year}.csv";

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $statusCodeMap = [
            'hadir' => 'H',
            'terlambat' => 'T',
            'sakit' => 'S',
            'izin' => 'I',
            'alpa' => 'A',
        ];

        $callback = function () use ($students, $records, $matrix, $class, $monthName, $year, $daysInMonth, $school, $statusCodeMap) {
            $handle = fopen('php://output', 'w');
            fputs($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [$school->school_name]);
            fputcsv($handle, ["REKAPITULASI PRESENSI HARIAN SISWA KELAS {$class->name}"]);
            fputcsv($handle, ["Bulan: {$monthName} {$year}"]);
            fputcsv($handle, ['Keterangan: H = Hadir, T = Terlambat, S = Sakit, I = Izin, A = Alpa']);
            fputcsv($handle, []);

            $headerRow = ['No', 'NISN', 'Nama Siswa', 'L/P'];
            for ($d = 1; $d <= $daysInMonth; $d++) {
                $headerRow[] = $d;
            }
            $headerRow = array_merge($headerRow, ['H', 'T', 'S', 'I', 'A', '% Hadir']);
            fputcsv($handle, $headerRow);

            $no = 1;
            foreach ($students as $student) {
                $row = [$no++, $student->nisn, $student->name, $student->gender];
                for ($d = 1; $d <= $daysInMonth; $d++) {
                    $st = $matrix[$student->id][$d] ?? null;
                    $row[] = $st ? ($statusCodeMap[$st] ?? '-') : '';
                }

                $sr = $records->where('student_id', $student->id);
                $h = $sr->where('status', 'hadir')->count();
                $t = $sr->where('status', 'terlambat')->count();
                $s = $sr->where('status', 'sakit')->count();
                $i = $sr->where('status', 'izin')->count();
                $a = $sr->where('status', 'alpa')->count();
                $total = $sr->count();
                $pct = $total > 0 ? round((($h + $t) / $total) * 100, 1) . '%' : '0%';

                $row = array_merge($row, [$h, $t, $s, $i, $a, $pct]);
                fputcsv($handle, $row);
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function input(Request $request)
    {
        $classes = SchoolClass::all();
        $classId = $request->input('class_id', $classes->first()?->id);
        $month = (int) $request->input('month', Carbon::now()->month);
        $year = (int) $request->input('year', Carbon::now()->year);

        $selectedClass = $classId ? SchoolClass::with('students')->find($classId) : $classes->first();

        if ($selectedClass) {
            $students = Student::where('class_id', $selectedClass->id)
                ->where('status', 'aktif')
                ->orderBy('name')
                ->get();

            $existingRecords = MonthlyAttendance::where('class_id', $selectedClass->id)
                ->where('month', $month)
                ->where('year', $year)
                ->get()
                ->keyBy('student_id');

            $effectiveDays = $existingRecords->first()?->effective_days ?? 22;
        } else {
            $students = collect();
            $existingRecords = collect();
            $effectiveDays = 22;
        }

        return view('attendance.input', compact('classes', 'selectedClass', 'month', 'year', 'effectiveDays', 'students', 'existingRecords'));
    }

    public function save(Request $request)
    {
        $request->validate([
            'class_id' => 'required|exists:classes,id',
            'month' => 'required|integer|between:1,12',
            'year' => 'required|integer|min:2020|max:2035',
            'effective_days' => 'required|integer|min:1|max:31',
            'recap' => 'required|array',
            'recap.*.sakit' => 'required|integer|min:0|max:31',
            'recap.*.izin' => 'required|integer|min:0|max:31',
            'recap.*.alpa' => 'required|integer|min:0|max:31',
            'recap.*.notes' => 'nullable|string|max:255',
        ]);

        $classId = (int) $request->input('class_id');
        $month = (int) $request->input('month');
        $year = (int) $request->input('year');
        $effectiveDays = (int) $request->input('effective_days');
        $recaps = $request->input('recap');
        $userId = Auth::id();

        $selectedClass = SchoolClass::findOrFail($classId);
        $monthName = Carbon::createFromDate($year, $month, 1)->translatedFormat('F');

        foreach ($recaps as $studentId => $data) {
            $sakit = (int) ($data['sakit'] ?? 0);
            $izin = (int) ($data['izin'] ?? 0);
            $alpa = (int) ($data['alpa'] ?? 0);

            // Hitung otomatis hadir = total hari efektif dikurangi ketidakhadiran (S+I+A)
            $totalTidakHadir = $sakit + $izin + $alpa;
            $hadir = max(0, $effectiveDays - $totalTidakHadir);

            MonthlyAttendance::updateOrCreate(
                [
                    'student_id' => $studentId,
                    'month' => $month,
                    'year' => $year,
                ],
                [
                    'class_id' => $classId,
                    'effective_days' => $effectiveDays,
                    'hadir' => $hadir,
                    'sakit' => $sakit,
                    'izin' => $izin,
                    'alpa' => $alpa,
                    'notes' => $data['notes'] ?? null,
                    'recorded_by' => $userId,
                ]
            );
        }

        return redirect()->route('attendance.input', [
            'class_id' => $classId,
            'month' => $month,
            'year' => $year,
        ])->with('success', "Rekapitulasi presensi kelas {$selectedClass->name} untuk bulan {$monthName} {$year} berhasil disimpan!");
    }

    public function recap(Request $request)
    {
        $classes = SchoolClass::all();
        $classId = $request->input('class_id', $classes->first()?->id);
        $month = (int) $request->input('month', Carbon::now()->month);
        $year = (int) $request->input('year', Carbon::now()->year);

        $selectedClass = SchoolClass::find($classId);

        if (!$selectedClass) {
            return view('attendance.recap', compact('classes', 'selectedClass'));
        }

        $students = Student::where('class_id', $selectedClass->id)
            ->where('status', 'aktif')
            ->orderBy('name')
            ->get();

        $existingRecords = MonthlyAttendance::where('class_id', $selectedClass->id)
            ->where('month', $month)
            ->where('year', $year)
            ->get()
            ->keyBy('student_id');

        $effectiveDays = $existingRecords->first()?->effective_days ?? 22;

        $recapData = [];
        foreach ($students as $student) {
            $rec = $existingRecords->get($student->id);

            $eff = $rec ? $rec->effective_days : $effectiveDays;
            $sakit = $rec ? $rec->sakit : 0;
            $izin = $rec ? $rec->izin : 0;
            $alpa = $rec ? $rec->alpa : 0;
            $hadir = $rec ? $rec->hadir : $eff;
            $notes = $rec ? $rec->notes : '';

            $pct = $eff > 0 ? round(($hadir / $eff) * 100, 1) : 100.0;

            $recapData[] = [
                'student' => $student,
                'effective_days' => $eff,
                'hadir' => $hadir,
                'sakit' => $sakit,
                'izin' => $izin,
                'alpa' => $alpa,
                'percentage' => $pct,
                'notes' => $notes,
            ];
        }

        return view('attendance.recap', compact('classes', 'selectedClass', 'month', 'year', 'effectiveDays', 'recapData'));
    }

    public function exportExcel(Request $request)
    {
        $classId = $request->input('class_id');
        $month = (int) $request->input('month', Carbon::now()->month);
        $year = (int) $request->input('year', Carbon::now()->year);

        $class = SchoolClass::findOrFail($classId);
        $school = SchoolSetting::getSettings();
        $monthName = Carbon::createFromDate($year, $month, 1)->translatedFormat('F');

        $students = Student::where('class_id', $class->id)->where('status', 'aktif')->orderBy('name')->get();
        $records = MonthlyAttendance::where('class_id', $class->id)
            ->where('month', $month)
            ->where('year', $year)
            ->get()
            ->keyBy('student_id');

        $effectiveDays = $records->first()?->effective_days ?? 22;
        $filename = "Rekap_Presensi_Bulanan_{$class->name}_{$monthName}_{$year}.csv";

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($students, $records, $class, $monthName, $year, $school, $effectiveDays) {
            $handle = fopen('php://output', 'w');
            fputs($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [$school->school_name]);
            fputcsv($handle, ["REKAPITULASI PRESENSI BULANAN SISWA KELAS {$class->name}"]);
            fputcsv($handle, ["Bulan: {$monthName} {$year}"]);
            fputcsv($handle, ["Hari Efektif Belajar: {$effectiveDays} Hari"]);
            fputcsv($handle, []);

            // Column Header
            fputcsv($handle, ['No', 'NISN', 'NIS', 'Nama Siswa', 'L/P', 'Hari Efektif', 'Hadir', 'Sakit (S)', 'Izin (I)', 'Alpa (A)', '% Kehadiran', 'Keterangan']);

            $no = 1;
            foreach ($students as $student) {
                $rec = $records->get($student->id);
                $eff = $rec ? $rec->effective_days : $effectiveDays;
                $sakit = $rec ? $rec->sakit : 0;
                $izin = $rec ? $rec->izin : 0;
                $alpa = $rec ? $rec->alpa : 0;
                $hadir = $rec ? $rec->hadir : $eff;
                $notes = $rec ? $rec->notes : '';
                $pct = $eff > 0 ? round(($hadir / $eff) * 100, 1) . '%' : '100%';

                fputcsv($handle, [
                    $no++,
                    $student->nisn,
                    $student->nis ?? '-',
                    $student->name,
                    $student->gender,
                    $eff,
                    $hadir,
                    $sakit,
                    $izin,
                    $alpa,
                    $pct,
                    $notes,
                ]);
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function printRecap(Request $request)
    {
        $classId = $request->input('class_id');
        $month = (int) $request->input('month', Carbon::now()->month);
        $year = (int) $request->input('year', Carbon::now()->year);

        $selectedClass = SchoolClass::with('homeroomTeacher')->findOrFail($classId);
        $school = SchoolSetting::getSettings();
        $monthName = Carbon::createFromDate($year, $month, 1)->translatedFormat('F');

        $students = Student::where('class_id', $selectedClass->id)->where('status', 'aktif')->orderBy('name')->get();
        $records = MonthlyAttendance::where('class_id', $selectedClass->id)
            ->where('month', $month)
            ->where('year', $year)
            ->get()
            ->keyBy('student_id');

        $effectiveDays = $records->first()?->effective_days ?? 22;

        $recapData = [];
        foreach ($students as $student) {
            $rec = $records->get($student->id);
            $eff = $rec ? $rec->effective_days : $effectiveDays;
            $sakit = $rec ? $rec->sakit : 0;
            $izin = $rec ? $rec->izin : 0;
            $alpa = $rec ? $rec->alpa : 0;
            $hadir = $rec ? $rec->hadir : $eff;
            $notes = $rec ? $rec->notes : '';
            $pct = $eff > 0 ? round(($hadir / $eff) * 100, 1) : 100.0;

            $recapData[] = [
                'student' => $student,
                'effective_days' => $eff,
                'hadir' => $hadir,
                'sakit' => $sakit,
                'izin' => $izin,
                'alpa' => $alpa,
                'percentage' => $pct,
                'notes' => $notes,
            ];
        }

        return view('attendance.print', compact('selectedClass', 'school', 'month', 'year', 'monthName', 'effectiveDays', 'recapData'));
    }
}
