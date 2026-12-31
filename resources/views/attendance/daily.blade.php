@extends('layouts.app')

@section('title', 'Input Presensi Harian')
@section('page_title', 'Input Presensi Harian Murid')

@section('content')
<div class="py-6 space-y-6" x-data="{
    statuses: {
        @foreach($students as $student)
            @php
                $rec = $existingRecords->get($student->id);
                $st = $rec ? ($rec->status === 'terlambat' ? 'hadir' : $rec->status) : 'hadir';
            @endphp
            '{{ $student->id }}': '{{ $st }}',
        @endforeach
    },
    setAll(status) {
        for (let id in this.statuses) {
            this.statuses[id] = status;
        }
    },
    countBy(status) {
        let total = 0;
        for (let id in this.statuses) {
            if (this.statuses[id] === status) total++;
        }
        return total;
    },
    totalStudents() {
        return Object.keys(this.statuses).length;
    },
    attendancePct() {
        const total = this.totalStudents();
        if (total === 0) return 0;
        const present = this.countBy('hadir');
        return Math.round((present / total) * 100);
    }
}">

    <!-- Switcher Mode Presensi -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="inline-flex bg-white p-1 rounded-xl border border-slate-200 shadow-2xs">
            <a href="{{ route('attendance.daily', ['class_id' => $selectedClass?->id, 'date' => $date]) }}"
               class="px-4 py-2 rounded-lg text-xs font-bold bg-emerald-600 text-white shadow-xs flex items-center gap-1.5">
                <i data-lucide="calendar-check" class="w-3.5 h-3.5"></i>
                <span>Input Harian</span>
            </a>
            <a href="{{ route('attendance.input', ['class_id' => $selectedClass?->id, 'month' => $dateObj->month, 'year' => $dateObj->year]) }}"
               class="px-4 py-2 rounded-lg text-xs font-bold text-slate-600 hover:text-slate-900 hover:bg-slate-50 flex items-center gap-1.5">
                <i data-lucide="user-check" class="w-3.5 h-3.5"></i>
                <span>Input Rekap Bulanan</span>
            </a>
        </div>

        <a href="{{ route('attendance.daily.recap', ['class_id' => $selectedClass?->id, 'month' => $dateObj->month, 'year' => $dateObj->year]) }}"
           class="px-3.5 py-2 bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 font-bold text-xs rounded-xl transition-colors flex items-center gap-1.5 shadow-2xs">
            <i data-lucide="table-2" class="w-3.5 h-3.5 text-emerald-600"></i>
            <span>Lihat Matriks Rekap Harian</span>
        </a>
    </div>

    <!-- Filter Bar Atas: Pilih Kelas & Tanggal -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
        <form action="{{ route('attendance.daily') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-12 gap-4 items-end">
            <div class="sm:col-span-5">
                <label for="class_id" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                    Pilih Kelas / Rombel <span class="text-rose-500">*</span>
                </label>
                <select name="class_id" id="class_id" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-semibold text-slate-800 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                    @foreach($classes as $c)
                        <option value="{{ $c->id }}" {{ $selectedClass && $selectedClass->id == $c->id ? 'selected' : '' }}>
                            {{ $c->name }} ({{ $c->major ?: $c->level }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="sm:col-span-4">
                <label for="date" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                    Tanggal Presensi <span class="text-rose-500">*</span>
                </label>
                <input type="date" name="date" id="date" value="{{ $date }}"
                       class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-semibold text-slate-800 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
            </div>

            <div class="sm:col-span-3">
                <button type="submit" class="w-full py-2.5 px-4 bg-navy-900 hover:bg-slate-800 text-white font-bold text-sm rounded-xl transition-colors flex items-center justify-center gap-2 shadow-xs">
                    <i data-lucide="filter" class="w-4 h-4"></i>
                    <span>Tampilkan Siswa</span>
                </button>
            </div>
        </form>
    </div>

    @if($selectedClass)
    @if(!empty($holiday))
        <div class="p-4 sm:p-5 rounded-2xl bg-rose-50 border border-rose-200 flex items-start gap-3 shadow-xs">
            <div class="w-10 h-10 rounded-xl bg-rose-100 text-rose-700 flex items-center justify-center shrink-0">
                <i data-lucide="calendar-off" class="w-5 h-5"></i>
            </div>
            <div class="text-xs sm:text-sm text-rose-900">
                <p class="font-extrabold">Hari Libur: {{ $holiday->name }} <span class="ml-1 px-2 py-0.5 rounded-full bg-rose-200 text-rose-900 text-[10px] font-bold uppercase">{{ $holiday->type_label }}</span></p>
                <p class="text-xs text-rose-700 mt-0.5">
                    Tanggal <strong>{{ $dateObj->translatedFormat('l, d F Y') }}</strong> terdaftar sebagai hari libur{{ $holiday->description ? ' (' . $holiday->description . ')' : '' }}.
                    Presensi harian tidak wajib diisi pada tanggal ini (tetap tersedia jika ada kegiatan khusus sekolah).
                </p>
            </div>
        </div>
    @elseif($dateObj->isSunday())
        <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 flex items-center gap-3 text-xs text-amber-900">
            <i data-lucide="sun" class="w-5 h-5 text-amber-600 shrink-0"></i>
            <span>Tanggal <strong>{{ $dateObj->translatedFormat('l, d F Y') }}</strong> adalah hari <strong>Minggu</strong> (akhir pekan).</span>
        </div>
    @endif

    <!-- Ringkasan Live -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
        <div class="bg-white p-3.5 rounded-2xl border border-slate-200/80 shadow-2xs text-center">
            <p class="text-[11px] font-bold uppercase text-slate-400">Hadir (H)</p>
            <p class="text-xl font-black text-emerald-600 mt-0.5" x-text="countBy('hadir')">0</p>
        </div>
        <div class="bg-white p-3.5 rounded-2xl border border-slate-200/80 shadow-2xs text-center">
            <p class="text-[11px] font-bold uppercase text-slate-400">Sakit (S)</p>
            <p class="text-xl font-black text-blue-600 mt-0.5" x-text="countBy('sakit')">0</p>
        </div>
        <div class="bg-white p-3.5 rounded-2xl border border-slate-200/80 shadow-2xs text-center">
            <p class="text-[11px] font-bold uppercase text-slate-400">Izin (I)</p>
            <p class="text-xl font-black text-purple-600 mt-0.5" x-text="countBy('izin')">0</p>
        </div>
        <div class="bg-white p-3.5 rounded-2xl border border-slate-200/80 shadow-2xs text-center">
            <p class="text-[11px] font-bold uppercase text-slate-400">Alpa (A)</p>
            <p class="text-xl font-black text-rose-600 mt-0.5" x-text="countBy('alpa')">0</p>
        </div>
        <div class="bg-emerald-50 p-3.5 rounded-2xl border border-emerald-200/80 shadow-2xs text-center col-span-2 sm:col-span-2 lg:col-span-1">
            <p class="text-[11px] font-bold uppercase text-emerald-700">% Hadir</p>
            <p class="text-xl font-black text-emerald-800 mt-0.5" x-text="attendancePct() + '%'">0%</p>
        </div>
    </div>

    <!-- Form Input Presensi Harian -->
    <form action="{{ route('attendance.daily.save') }}" method="POST">
        @csrf
        <input type="hidden" name="class_id" value="{{ $selectedClass->id }}">
        <input type="hidden" name="date" value="{{ $date }}">

        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">

            <!-- Header Toolbar -->
            <div class="p-5 border-b border-slate-200 flex flex-col md:flex-row md:items-center justify-between gap-4 bg-slate-50/70">
                <div>
                    <h3 class="text-base font-extrabold text-slate-800 flex flex-wrap items-center gap-2">
                        <span>Absensi Harian: Kelas {{ $selectedClass->name }}</span>
                        <span class="text-xs px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-semibold">{{ $students->count() }} Siswa</span>
                        @if($alreadyRecorded)
                            <span class="text-xs px-2.5 py-0.5 rounded-full bg-blue-100 text-blue-800 font-semibold inline-flex items-center gap-1">
                                <i data-lucide="check-circle-2" class="w-3 h-3"></i>
                                Sudah Diabsen (Mode Edit)
                            </span>
                        @else
                            <span class="text-xs px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 font-semibold">
                                Belum Diabsen
                            </span>
                        @endif
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Tanggal: <strong class="text-slate-700">{{ $dateObj->translatedFormat('l, d F Y') }}</strong> &bull;
                        Wali Kelas: <span class="font-medium text-slate-700">{{ $selectedClass->homeroomTeacher?->name ?? 'Belum ditentukan' }}</span>
                    </p>
                </div>

                <!-- Aksi Cepat -->
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" @click="setAll('hadir')"
                            class="px-3 py-1.5 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 text-emerald-800 text-xs font-bold rounded-xl transition-colors flex items-center gap-1.5">
                        <i data-lucide="check-check" class="w-3.5 h-3.5"></i>
                        <span>Hadir Semua</span>
                    </button>
                    <button type="button" @click="setAll('alpa')"
                            class="px-3 py-1.5 bg-rose-50 hover:bg-rose-100 border border-rose-200 text-rose-700 text-xs font-bold rounded-xl transition-colors flex items-center gap-1.5">
                        <i data-lucide="x-circle" class="w-3.5 h-3.5"></i>
                        <span>Alpa Semua</span>
                    </button>
                </div>
            </div>

            <!-- Panduan Singkat -->
            <div class="px-5 py-3 bg-emerald-50/50 border-b border-emerald-100/60 text-xs text-emerald-800 flex items-center gap-2">
                <i data-lucide="info" class="w-4 h-4 text-emerald-600 shrink-0"></i>
                <span>
                    Pilih status kehadiran untuk tiap siswa: <strong>H</strong> = Hadir, <strong>S</strong> = Sakit, <strong>I</strong> = Izin, <strong>A</strong> = Alpa.
                    Data harian juga bisa disinkronkan otomatis ke Rekap Bulanan melalui menu <strong>Matriks Rekap Harian</strong>.
                </span>
            </div>

            <!-- Tabel Siswa -->
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-slate-700">
                    <thead class="bg-slate-100/80 text-[11px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-200">
                        <tr>
                            <th class="py-3 px-4 w-12 text-center">No</th>
                            <th class="py-3 px-4 min-w-[200px]">Nama Siswa & NISN</th>
                            <th class="py-3 px-3 text-center w-14">L/P</th>
                            <th class="py-3 px-4 text-center min-w-[280px]">Status Kehadiran</th>
                            <th class="py-3 px-4 min-w-[180px]">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($students as $idx => $student)
                            @php
                                $rec = $existingRecords->get($student->id);
                                $currNotes = $rec ? $rec->notes : '';
                            @endphp
                            <tr class="hover:bg-slate-50/80 transition-colors">
                                <td class="py-3.5 px-4 text-center font-semibold text-slate-400 text-xs">
                                    {{ $idx + 1 }}
                                </td>

                                <td class="py-3.5 px-4">
                                    <div class="font-bold text-slate-800 text-xs sm:text-sm">{{ $student->name }}</div>
                                    <div class="text-[11px] text-slate-400">NISN: {{ $student->nisn }} &bull; NIS: {{ $student->nis ?: '-' }}</div>
                                </td>

                                <td class="py-3.5 px-3 text-center">
                                    <span class="text-xs font-bold px-2 py-0.5 rounded {{ $student->gender == 'L' ? 'bg-sky-50 text-sky-800' : 'bg-pink-50 text-pink-800' }}">
                                        {{ $student->gender }}
                                    </span>
                                </td>

                                <td class="py-3 px-4">
                                    <div class="flex items-center justify-center gap-1.5 flex-wrap">
                                        @php
                                            $options = [
                                                'hadir' => ['label' => 'H', 'title' => 'Hadir', 'active' => 'bg-emerald-600 text-white border-emerald-600 shadow-xs', 'idle' => 'bg-white text-emerald-700 border-emerald-200 hover:bg-emerald-50'],
                                                'sakit' => ['label' => 'S', 'title' => 'Sakit', 'active' => 'bg-blue-600 text-white border-blue-600 shadow-xs', 'idle' => 'bg-white text-blue-700 border-blue-200 hover:bg-blue-50'],
                                                'izin' => ['label' => 'I', 'title' => 'Izin', 'active' => 'bg-purple-600 text-white border-purple-600 shadow-xs', 'idle' => 'bg-white text-purple-700 border-purple-200 hover:bg-purple-50'],
                                                'alpa' => ['label' => 'A', 'title' => 'Alpa', 'active' => 'bg-rose-600 text-white border-rose-600 shadow-xs', 'idle' => 'bg-white text-rose-700 border-rose-200 hover:bg-rose-50'],
                                            ];
                                        @endphp
                                        @foreach($options as $val => $opt)
                                            <label title="{{ $opt['title'] }}" class="cursor-pointer">
                                                <input type="radio"
                                                       class="sr-only"
                                                       name="attendance[{{ $student->id }}][status]"
                                                       value="{{ $val }}"
                                                       x-model="statuses['{{ $student->id }}']">
                                                <span class="inline-flex items-center justify-center w-11 sm:w-14 py-1.5 rounded-xl border text-xs font-extrabold transition-all select-none"
                                                      :class="statuses['{{ $student->id }}'] === '{{ $val }}' ? '{{ $opt['active'] }}' : '{{ $opt['idle'] }}'">
                                                    <span class="sm:hidden">{{ $opt['label'] }}</span>
                                                    <span class="hidden sm:inline">{{ $opt['label'] }}</span>
                                                    <span class="sr-only">{{ $opt['title'] }}</span>
                                                </span>
                                            </label>
                                        @endforeach
                                    </div>
                                </td>

                                <td class="py-3 px-4">
                                    <input type="text"
                                           name="attendance[{{ $student->id }}][notes]"
                                           value="{{ $currNotes }}"
                                           placeholder="Catatan (mis. surat dokter)..."
                                           class="w-full px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:ring-1 focus:ring-emerald-500 focus:bg-white text-slate-700">
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-12 text-center text-slate-400 text-sm">
                                    Belum ada data siswa aktif di kelas ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Submit Footer -->
            @if($students->isNotEmpty())
                <div class="p-5 border-t border-slate-200 bg-slate-50 flex flex-col sm:flex-row items-center justify-between gap-3">
                    <div class="text-xs text-slate-500">
                        Menyimpan absensi tanggal <strong class="text-slate-700">{{ $dateObj->translatedFormat('l, d F Y') }}</strong> untuk <strong class="text-slate-700">{{ $students->count() }} siswa</strong>.
                    </div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <a href="{{ route('attendance.daily.recap', ['class_id' => $selectedClass->id, 'month' => $dateObj->month, 'year' => $dateObj->year]) }}"
                           class="px-4 py-2.5 border border-slate-200 text-slate-700 hover:bg-slate-100 font-bold text-xs rounded-xl transition-colors">
                            Lihat Rekap Harian &rarr;
                        </a>
                        <button type="submit" class="px-6 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-sm rounded-xl shadow-lg shadow-emerald-700/30 transition-all flex items-center gap-2">
                            <i data-lucide="save" class="w-4 h-4"></i>
                            <span>Simpan Presensi Harian</span>
                        </button>
                    </div>
                </div>
            @endif

        </div>
    </form>
    @endif

</div>
@endsection
