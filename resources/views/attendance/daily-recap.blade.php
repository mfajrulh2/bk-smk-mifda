@extends('layouts.app')

@section('title', 'Rekap Presensi Harian')
@section('page_title', 'Matriks Rekapitulasi Presensi Harian')

@section('content')
<div class="py-6 space-y-6">

    <!-- Switcher & Filter Bar -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="inline-flex bg-white p-1 rounded-xl border border-slate-200 shadow-2xs">
            <a href="{{ route('attendance.daily.recap', ['class_id' => $selectedClass?->id, 'month' => $month, 'year' => $year]) }}"
               class="px-4 py-2 rounded-lg text-xs font-bold bg-emerald-600 text-white shadow-xs flex items-center gap-1.5">
                <i data-lucide="table-2" class="w-3.5 h-3.5"></i>
                <span>Rekap Harian (Matriks)</span>
            </a>
            <a href="{{ route('attendance.recap', ['class_id' => $selectedClass?->id, 'month' => $month, 'year' => $year]) }}"
               class="px-4 py-2 rounded-lg text-xs font-bold text-slate-600 hover:text-slate-900 hover:bg-slate-50 flex items-center gap-1.5">
                <i data-lucide="calendar-days" class="w-3.5 h-3.5"></i>
                <span>Rekap Bulanan</span>
            </a>
        </div>

        <a href="{{ route('attendance.daily', ['class_id' => $selectedClass?->id]) }}"
           class="px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs rounded-xl shadow-xs transition-colors flex items-center gap-1.5">
            <i data-lucide="plus-circle" class="w-3.5 h-3.5"></i>
            <span>Input Presensi Harian</span>
        </a>
    </div>

    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
        <form action="{{ route('attendance.daily.recap') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-12 gap-4 items-end">
            <div class="sm:col-span-4">
                <label for="class_id" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Kelas</label>
                <select name="class_id" id="class_id" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-semibold text-slate-800 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                    @foreach($classes as $c)
                        <option value="{{ $c->id }}" {{ $selectedClass && $selectedClass->id == $c->id ? 'selected' : '' }}>
                            {{ $c->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="sm:col-span-3">
                <label for="month" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Bulan</label>
                <select name="month" id="month" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-semibold text-slate-800 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                    @for($m = 1; $m <= 12; $m++)
                        <option value="{{ $m }}" {{ $month == $m ? 'selected' : '' }}>
                            {{ \Carbon\Carbon::create(null, $m, 1)->translatedFormat('F') }}
                        </option>
                    @endfor
                </select>
            </div>

            <div class="sm:col-span-2">
                <label for="year" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Tahun</label>
                <select name="year" id="year" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-semibold text-slate-800 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                    @for($y = date('Y') - 1; $y <= date('Y') + 1; $y++)
                        <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endfor
                </select>
            </div>

            <div class="sm:col-span-3">
                <button type="submit" class="w-full py-2.5 px-4 bg-navy-900 hover:bg-slate-800 text-white font-bold text-sm rounded-xl transition-colors flex items-center justify-center gap-2">
                    <i data-lucide="filter" class="w-4 h-4"></i>
                    <span>Tampilkan Matriks</span>
                </button>
            </div>
        </form>
    </div>

    @if($selectedClass)
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">

        <!-- Header & Action Buttons -->
        <div class="p-5 border-b border-slate-200 flex flex-col lg:flex-row lg:items-center justify-between gap-4 bg-slate-50/70">
            <div>
                <h3 class="text-base font-extrabold text-slate-800">
                    Matriks Presensi Harian: Kelas {{ $selectedClass->name }}
                </h3>
                <p class="text-xs text-slate-500 mt-0.5">
                    Periode: <strong class="text-slate-700">{{ \Carbon\Carbon::createFromDate($year, $month, 1)->translatedFormat('F Y') }}</strong> &bull;
                    Hari Terinput: <strong class="text-emerald-700">{{ $totalRecordedDays }} Hari</strong> &bull;
                    Wali Kelas: <span class="font-medium text-slate-700">{{ $selectedClass->homeroomTeacher?->name ?? 'Belum ditentukan' }}</span>
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if($totalRecordedDays > 0)
                    <form action="{{ route('attendance.daily.sync') }}" method="POST"
                          onsubmit="return confirm('Sinkronkan data presensi harian bulan ini ke Rekap Bulanan kelas {{ $selectedClass->name }}? Data rekap bulanan yang ada akan diperbarui.')">
                        @csrf
                        <input type="hidden" name="class_id" value="{{ $selectedClass->id }}">
                        <input type="hidden" name="month" value="{{ $month }}">
                        <input type="hidden" name="year" value="{{ $year }}">
                        <button type="submit"
                                class="px-3.5 py-2 bg-amber-500 hover:bg-amber-600 text-slate-950 text-xs font-bold rounded-xl shadow-xs transition-colors flex items-center gap-1.5">
                            <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                            <span>Sinkron ke Rekap Bulanan</span>
                        </button>
                    </form>
                @endif

                <a href="{{ route('attendance.daily.export', ['class_id' => $selectedClass->id, 'month' => $month, 'year' => $year]) }}"
                   class="px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl shadow-xs transition-colors flex items-center gap-1.5">
                    <i data-lucide="file-spreadsheet" class="w-4 h-4"></i>
                    <span>Unduh Excel</span>
                </a>
            </div>
        </div>

        <!-- Legend -->
        <div class="px-5 py-2.5 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center gap-3 text-[11px] font-semibold text-slate-600">
            <span>Legenda:</span>
            <span class="inline-flex items-center gap-1"><span class="w-5 h-5 rounded bg-emerald-100 text-emerald-800 inline-flex items-center justify-center font-bold">H</span> Hadir</span>
            <span class="inline-flex items-center gap-1"><span class="w-5 h-5 rounded bg-blue-100 text-blue-800 inline-flex items-center justify-center font-bold">S</span> Sakit</span>
            <span class="inline-flex items-center gap-1"><span class="w-5 h-5 rounded bg-purple-100 text-purple-800 inline-flex items-center justify-center font-bold">I</span> Izin</span>
            <span class="inline-flex items-center gap-1"><span class="w-5 h-5 rounded bg-rose-100 text-rose-800 inline-flex items-center justify-center font-bold">A</span> Alpa</span>
            <span class="inline-flex items-center gap-1"><span class="w-5 h-5 rounded bg-rose-200 text-rose-900 inline-flex items-center justify-center font-bold">L</span> Libur</span>
            <span class="text-slate-400">&bull; Klik angka tanggal pada header untuk membuka/mengedit absensi hari tersebut.</span>
        </div>

        <!-- Matrix Table -->
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-700 border-collapse">
                <thead class="bg-slate-100 text-[10px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="py-2.5 px-2.5 text-center border-r border-slate-200 sticky left-0 bg-slate-100 z-10 w-8">No</th>
                        <th class="py-2.5 px-3 border-r border-slate-200 sticky left-8 bg-slate-100 z-10 min-w-[180px]">Nama Siswa</th>
                        @for($d = 1; $d <= $daysInMonth; $d++)
                            @php
                                $dCarbon = \Carbon\Carbon::createFromDate($year, $month, $d);
                                $isSunday = $dCarbon->isSunday();
                                $hol = $holidayMap[$d] ?? null;
                                $dFormatted = $dCarbon->format('Y-m-d');
                            @endphp
                            <th class="py-2 px-1 text-center border-r border-slate-200/70 min-w-[26px] {{ $hol ? 'bg-rose-200 text-rose-900' : ($isSunday ? 'bg-rose-50 text-rose-500' : '') }}">
                                <a href="{{ route('attendance.daily', ['class_id' => $selectedClass->id, 'date' => $dFormatted]) }}"
                                   title="{{ $hol ? 'LIBUR: ' . $hol->name . ' (' . $dCarbon->translatedFormat('l, d F Y') . ')' : 'Input/edit tanggal ' . $dCarbon->translatedFormat('l, d F Y') }}"
                                   class="hover:underline block">
                                    {{ $d }}
                                </a>
                            </th>
                        @endfor
                        <th class="py-2.5 px-2 text-center bg-emerald-50 text-emerald-800 border-l border-slate-200">H</th>
                        <th class="py-2.5 px-2 text-center bg-blue-50 text-blue-800">S</th>
                        <th class="py-2.5 px-2 text-center bg-purple-50 text-purple-800">I</th>
                        <th class="py-2.5 px-2 text-center bg-rose-50 text-rose-800">A</th>
                        <th class="py-2.5 px-2.5 text-center bg-slate-200 text-slate-800">%</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @php
                        $badgeMap = [
                            'hadir' => ['code' => 'H', 'cls' => 'bg-emerald-100 text-emerald-800'],
                            'terlambat' => ['code' => 'H', 'cls' => 'bg-emerald-100 text-emerald-800'],
                            'sakit' => ['code' => 'S', 'cls' => 'bg-blue-100 text-blue-800'],
                            'izin' => ['code' => 'I', 'cls' => 'bg-purple-100 text-purple-800'],
                            'alpa' => ['code' => 'A', 'cls' => 'bg-rose-100 text-rose-800'],
                        ];
                    @endphp
                    @forelse($students as $idx => $student)
                        @php $sum = $summaryData[$student->id] ?? ['hadir' => 0, 'sakit' => 0, 'izin' => 0, 'alpa' => 0, 'percentage' => 0]; @endphp
                        <tr class="hover:bg-slate-50 transition-colors">
                            <td class="py-2 px-2.5 text-center font-semibold text-slate-400 border-r border-slate-200 sticky left-0 bg-white z-10">
                                {{ $idx + 1 }}
                            </td>
                            <td class="py-2 px-3 font-bold text-slate-800 border-r border-slate-200 sticky left-8 bg-white z-10 whitespace-nowrap">
                                {{ $student->name }}
                            </td>
                            @for($d = 1; $d <= $daysInMonth; $d++)
                                @php
                                    $rec = $matrix[$student->id][$d] ?? null;
                                    $b = $rec ? ($badgeMap[$rec->status] ?? null) : null;
                                    $hol = $holidayMap[$d] ?? null;
                                    $isSunday = \Carbon\Carbon::createFromDate($year, $month, $d)->isSunday();
                                @endphp
                                <td class="py-1.5 px-0.5 text-center border-r border-slate-100 {{ $hol ? 'bg-rose-50' : ($isSunday ? 'bg-rose-50/40' : '') }}"
                                    @if($rec && $rec->notes) title="{{ $rec->notes }}" @elseif($hol) title="Libur: {{ $hol->name }}" @endif>
                                    @if($b)
                                        <span class="inline-flex items-center justify-center w-5 h-5 rounded font-black text-[10px] {{ $b['cls'] }}">
                                            {{ $b['code'] }}
                                        </span>
                                    @elseif($hol)
                                        <span class="inline-flex items-center justify-center w-5 h-5 rounded font-black text-[10px] bg-rose-200 text-rose-900">
                                            L
                                        </span>
                                    @else
                                        <span class="text-slate-300">-</span>
                                    @endif
                                </td>
                            @endfor
                            <td class="py-2 px-2 text-center font-bold text-emerald-700 bg-emerald-50/40 border-l border-slate-200">{{ $sum['hadir'] }}</td>
                            <td class="py-2 px-2 text-center font-bold text-blue-700 bg-blue-50/40">{{ $sum['sakit'] }}</td>
                            <td class="py-2 px-2 text-center font-bold text-purple-700 bg-purple-50/40">{{ $sum['izin'] }}</td>
                            <td class="py-2 px-2 text-center font-bold text-rose-700 bg-rose-50/40">{{ $sum['alpa'] }}</td>
                            <td class="py-2 px-2.5 text-center font-black {{ $sum['percentage'] >= 85 ? 'text-emerald-700' : ($sum['percentage'] >= 75 ? 'text-amber-700' : 'text-rose-700') }}">
                                {{ $sum['percentage'] }}%
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $daysInMonth + 7 }}" class="py-12 text-center text-slate-400 text-sm">
                                Belum ada siswa yang terdaftar di kelas ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

    </div>
    @endif

</div>
@endsection
