@extends('layouts.app')

@section('title', 'Detail Layanan BK')
@section('page_title', 'Detail Kegiatan Layanan Bimbingan Konseling')

@section('content')
<div class="py-6 max-w-4xl mx-auto space-y-6">

    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('counseling.index') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-500 hover:text-slate-800">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
            <span>Kembali ke Daftar Layanan BK</span>
        </a>

        <div class="flex items-center gap-2">
            <a href="{{ route('counseling.edit', $service->id) }}"
               class="px-3.5 py-2 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-xl shadow-xs transition-colors flex items-center gap-1.5">
                <i data-lucide="edit-2" class="w-3.5 h-3.5"></i>
                <span>Edit</span>
            </a>

            <form action="{{ route('counseling.destroy', $service->id) }}" method="POST"
                  onsubmit="return confirm('Hapus catatan layanan BK ini?')">
                @csrf
                @method('DELETE')
                <button type="submit"
                        class="px-3.5 py-2 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 font-bold text-xs rounded-xl transition-colors flex items-center gap-1.5">
                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                    <span>Hapus</span>
                </button>
            </form>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <!-- Header -->
        <div class="p-6 border-b border-slate-100 bg-slate-50/70 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="space-y-1">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-3 py-1 rounded-full text-xs font-bold
                        @if($service->service_type === 'klasikal') bg-blue-100 text-blue-800
                        @elseif($service->service_type === 'individu') bg-emerald-100 text-emerald-800
                        @else bg-purple-100 text-purple-800
                        @endif">
                        {{ $service->service_type_label }}
                    </span>
                    @if($service->field)
                        <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-slate-200 text-slate-700">
                            Bidang {{ $service->field }}
                        </span>
                    @endif
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider
                        @if($service->status === 'selesai') bg-emerald-100 text-emerald-800
                        @elseif($service->status === 'tindak_lanjut') bg-amber-100 text-amber-800
                        @else bg-sky-100 text-sky-800
                        @endif">
                        {{ $service->status_label }}
                    </span>
                </div>
                <h3 class="text-lg font-extrabold text-slate-900 pt-1">{{ $service->topic }}</h3>
                <p class="text-xs text-slate-500">
                    Tanggal: <strong class="text-slate-700">{{ $service->service_date->translatedFormat('l, d F Y') }}</strong> &bull;
                    Guru BK: <strong class="text-slate-700">{{ $service->counselor?->name ?? 'Guru BK' }}</strong>
                </p>
            </div>
        </div>

        <div class="p-6 sm:p-8 space-y-6">
            <!-- Peserta / Sasaran -->
            <div>
                <h4 class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-3">
                    @if($service->service_type === 'klasikal')
                        Kelas Sasaran: {{ $service->schoolClass?->name ?? '-' }} ({{ $classStudents->count() }} Murid Aktif)
                    @elseif($service->service_type === 'individu')
                        Murid yang Dikonseling (1 Orang)
                    @else
                        Anggota Kelompok ({{ $service->students->count() }} Murid)
                    @endif
                </h4>

                @if($service->service_type === 'klasikal')
                    <div class="p-4 rounded-xl bg-blue-50/60 border border-blue-200 text-xs space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <p class="font-extrabold text-blue-950 text-sm">Kelas {{ $service->schoolClass?->name ?? '-' }}</p>
                                <p class="text-blue-700">Wali Kelas: {{ $service->schoolClass?->homeroomTeacher?->name ?? 'Belum ditentukan' }}</p>
                            </div>
                            <span class="px-2.5 py-1 rounded-full bg-blue-600 text-white font-bold">{{ $classStudents->count() }} Murid</span>
                        </div>
                        @if($classStudents->isNotEmpty())
                            <div class="flex flex-wrap gap-1.5 pt-2 border-t border-blue-200/70">
                                @foreach($classStudents as $cs)
                                    <a href="{{ route('master.students.show', $cs->id) }}"
                                       class="px-2.5 py-1 bg-white rounded-lg border border-blue-200 text-slate-700 hover:text-blue-700 hover:border-blue-400 font-semibold">
                                        {{ $cs->name }}
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @else
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @foreach($service->students as $st)
                            <a href="{{ route('master.students.show', $st->id) }}"
                               class="p-3.5 rounded-xl border border-slate-200 hover:border-emerald-400 hover:bg-emerald-50/40 transition-colors flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl bg-slate-800 text-white font-bold text-xs flex items-center justify-center shrink-0">
                                    {{ substr($st->name, 0, 2) }}
                                </div>
                                <div class="min-w-0">
                                    <p class="font-bold text-slate-800 text-sm truncate">{{ $st->name }}</p>
                                    <p class="text-[11px] text-slate-500">Kelas {{ $st->class?->name ?? '-' }} &bull; NISN: {{ $st->nisn }}</p>
                                </div>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- Uraian Kegiatan -->
            <div>
                <h4 class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Uraian Kegiatan / Latar Belakang</h4>
                <div class="p-4 rounded-xl bg-slate-50 border border-slate-100 text-sm text-slate-700 leading-relaxed whitespace-pre-line">
                    {{ $service->description ?: 'Tidak ada uraian kegiatan.' }}
                </div>
            </div>

            <!-- Hasil / Tindak Lanjut -->
            <div>
                <h4 class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Hasil Layanan / Tindak Lanjut</h4>
                <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-sm text-emerald-900 leading-relaxed whitespace-pre-line">
                    {{ $service->result ?: 'Belum ada catatan hasil / tindak lanjut.' }}
                </div>
            </div>

            @if($service->notes)
                <div>
                    <h4 class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Catatan Tambahan</h4>
                    <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-900">
                        {{ $service->notes }}
                    </div>
                </div>
            @endif
        </div>
    </div>

</div>
@endsection
