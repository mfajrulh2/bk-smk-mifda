<?php

namespace App\Http\Controllers;

use App\Models\CounselingService;
use App\Models\SchoolClass;
use App\Models\SchoolSetting;
use App\Models\Student;
use App\Services\XlsxExporter;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CounselingController extends Controller
{
    public const FIELDS = ['Pribadi', 'Sosial', 'Belajar', 'Karier'];

    public function index(Request $request)
    {
        $query = CounselingService::with(['schoolClass' => function ($q) {
            $q->withCount('students');
        }, 'students.class', 'counselor']);

        if ($request->filled('service_type') && in_array($request->service_type, ['klasikal', 'individu', 'kelompok'], true)) {
            $query->where('service_type', $request->service_type);
        }

        if ($request->filled('field')) {
            $query->where('field', $request->field);
        }

        if ($request->filled('class_id')) {
            $classId = (int) $request->class_id;
            $query->where(function ($q) use ($classId) {
                $q->where('class_id', $classId)
                    ->orWhereHas('students', function ($sq) use ($classId) {
                        $sq->where('class_id', $classId);
                    });
            });
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('topic', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('result', 'like', "%{$search}%")
                    ->orWhereHas('students', function ($sq) use ($search) {
                        $sq->where('name', 'like', "%{$search}%")
                            ->orWhere('nisn', 'like', "%{$search}%");
                    })
                    ->orWhereHas('schoolClass', function ($cq) use ($search) {
                        $cq->where('name', 'like', "%{$search}%");
                    });
            });
        }

        $services = $query->latest('service_date')->latest('id')->paginate(15)->withQueryString();
        $classes = SchoolClass::withCount('students')->get();
        $fields = self::FIELDS;

        $counts = [
            'all' => CounselingService::count(),
            'klasikal' => CounselingService::where('service_type', 'klasikal')->count(),
            'individu' => CounselingService::where('service_type', 'individu')->count(),
            'kelompok' => CounselingService::where('service_type', 'kelompok')->count(),
        ];

        return view('counseling.index', compact('services', 'classes', 'fields', 'counts'));
    }

    public function create(Request $request)
    {
        $service = new CounselingService([
            'service_type' => in_array($request->query('type'), ['klasikal', 'individu', 'kelompok'], true)
                ? $request->query('type')
                : 'klasikal',
            'service_date' => Carbon::today(),
            'status' => 'selesai',
            'field' => 'Pribadi',
        ]);

        $classes = SchoolClass::withCount('students')->get();
        $students = Student::with('class')->where('status', 'aktif')->orderBy('name')->get();
        $fields = self::FIELDS;
        $selectedStudentIds = $request->filled('student_id') ? [(string) $request->query('student_id')] : [];

        return view('counseling.form', [
            'service' => $service,
            'isEdit' => false,
            'classes' => $classes,
            'students' => $students,
            'fields' => $fields,
            'selectedStudentIds' => $selectedStudentIds,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $this->validateService($request);

        $service = CounselingService::create([
            'service_type' => $validated['service_type'],
            'service_date' => $validated['service_date'],
            'class_id' => $validated['service_type'] === 'klasikal' ? $validated['class_id'] : null,
            'field' => $validated['field'] ?? null,
            'topic' => $validated['topic'],
            'description' => $validated['description'] ?? null,
            'result' => $validated['result'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'status' => $validated['status'],
            'counselor_id' => Auth::id(),
        ]);

        $this->syncParticipants($service, $request);

        return redirect()->route('counseling.show', $service->id)
            ->with('success', "Kegiatan {$service->service_type_label} berhasil dicatat!");
    }

    public function show($id)
    {
        $service = CounselingService::with([
            'schoolClass.homeroomTeacher',
            'schoolClass' => fn ($q) => $q->withCount('students'),
            'students.class',
            'counselor',
        ])->findOrFail($id);

        $classStudents = $service->service_type === 'klasikal' && $service->class_id
            ? Student::where('class_id', $service->class_id)->where('status', 'aktif')->orderBy('name')->get()
            : collect();

        return view('counseling.show', compact('service', 'classStudents'));
    }

    public function edit($id)
    {
        $service = CounselingService::with('students')->findOrFail($id);
        $classes = SchoolClass::withCount('students')->get();
        $students = Student::with('class')->where('status', 'aktif')->orderBy('name')->get();
        $fields = self::FIELDS;
        $selectedStudentIds = $service->students->pluck('id')->map(fn ($i) => (string) $i)->values()->all();

        return view('counseling.form', [
            'service' => $service,
            'isEdit' => true,
            'classes' => $classes,
            'students' => $students,
            'fields' => $fields,
            'selectedStudentIds' => $selectedStudentIds,
        ]);
    }

    public function update(Request $request, $id)
    {
        $service = CounselingService::findOrFail($id);
        $validated = $this->validateService($request);

        $service->update([
            'service_type' => $validated['service_type'],
            'service_date' => $validated['service_date'],
            'class_id' => $validated['service_type'] === 'klasikal' ? $validated['class_id'] : null,
            'field' => $validated['field'] ?? null,
            'topic' => $validated['topic'],
            'description' => $validated['description'] ?? null,
            'result' => $validated['result'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'status' => $validated['status'],
        ]);

        $this->syncParticipants($service, $request);

        return redirect()->route('counseling.show', $service->id)
            ->with('success', "Data {$service->service_type_label} berhasil diperbarui!");
    }

    public function destroy($id)
    {
        $service = CounselingService::findOrFail($id);
        $service->delete();

        return redirect()->route('counseling.index')
            ->with('success', 'Data layanan bimbingan konseling berhasil dihapus.');
    }

    public function exportExcel(Request $request)
    {
        $query = CounselingService::with(['schoolClass' => fn ($q) => $q->withCount('students'), 'students', 'counselor']);

        if ($request->filled('service_type') && in_array($request->service_type, ['klasikal', 'individu', 'kelompok'], true)) {
            $query->where('service_type', $request->service_type);
        }

        if ($request->filled('field')) {
            $query->where('field', $request->field);
        }

        $services = $query->latest('service_date')->latest('id')->get();
        $school = SchoolSetting::getSettings();
        $filename = 'Laporan_Layanan_BK_' . date('Y-m-d') . '.xlsx';

        $headers = ['No', 'Tanggal', 'Jenis Layanan', 'Bidang', 'Anggota / Sasaran', 'Topik / Judul Layanan', 'Uraian Kegiatan', 'Hasil / Tindak Lanjut', 'Status', 'Guru BK'];
        $colWidths = [5, 22, 18, 12, 32, 30, 34, 30, 18, 22];

        $rows = [];
        $no = 1;
        foreach ($services as $s) {
            $members = $s->service_type === 'klasikal'
                ? 'Kelas ' . ($s->schoolClass?->name ?? '-') . ' (' . ($s->schoolClass?->students_count ?? 0) . ' murid)'
                : $s->students->pluck('name')->implode(', ');

            $rows[] = [
                $no++,
                $s->service_date->translatedFormat('l, d F Y'),
                $s->service_type_label,
                $s->field ?? '-',
                $members ?: '-',
                $s->topic,
                $s->description ?? '-',
                $s->result ?? '-',
                $s->status_label,
                $s->counselor?->name ?? '-',
            ];
        }

        $titleLines = [
            $school->school_name,
            'LAPORAN KEGIATAN LAYANAN BIMBINGAN KONSELING (BK)',
            'Tanggal Cetak: ' . Carbon::now()->translatedFormat('l, d F Y'),
        ];

        return XlsxExporter::download(
            $filename,
            'Layanan BK',
            $titleLines,
            $headers,
            $rows,
            $colWidths
        );
    }

    protected function validateService(Request $request): array
    {
        $type = $request->input('service_type');

        $rules = [
            'service_type' => 'required|in:klasikal,individu,kelompok',
            'service_date' => 'required|date',
            'field' => 'nullable|in:Pribadi,Sosial,Belajar,Karier',
            'topic' => 'required|string|max:255',
            'description' => 'nullable|string',
            'result' => 'nullable|string',
            'notes' => 'nullable|string',
            'status' => 'required|in:terjadwal,selesai,tindak_lanjut',
        ];

        $messages = [
            'class_id.required' => 'Untuk Layanan Klasikal, silakan pilih satu kelas / rombel.',
            'student_id.required' => 'Untuk Layanan Individu, silakan pilih 1 orang murid.',
            'student_ids.required' => 'Untuk Layanan Kelompok, silakan pilih minimal 2 orang murid.',
            'student_ids.min' => 'Layanan Kelompok harus memiliki minimal 2 orang murid.',
        ];

        if ($type === 'klasikal') {
            $rules['class_id'] = 'required|exists:classes,id';
        } elseif ($type === 'individu') {
            $rules['student_id'] = 'required|exists:students,id';
        } elseif ($type === 'kelompok') {
            $rules['student_ids'] = 'required|array|min:2';
            $rules['student_ids.*'] = 'exists:students,id';
        }

        return $request->validate($rules, $messages);
    }

    protected function syncParticipants(CounselingService $service, Request $request): void
    {
        if ($service->service_type === 'klasikal') {
            $service->students()->sync([]);
        } elseif ($service->service_type === 'individu') {
            $service->students()->sync([(int) $request->input('student_id')]);
        } else {
            $ids = collect($request->input('student_ids', []))
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all();
            $service->students()->sync($ids);
        }
    }
}
