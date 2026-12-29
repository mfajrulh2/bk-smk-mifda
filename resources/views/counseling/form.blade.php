@extends('layouts.app')

@section('title', $isEdit ? 'Ubah Layanan BK' : 'Catat Layanan BK')
@section('page_title', $isEdit ? 'Edit Catatan Layanan Bimbingan Konseling' : 'Formulir Pencatatan Layanan BK')

@section('content')
@php
    $studentsPayload = $students->map(function ($s) {
        return [
            'id' => (string) $s->id,
            'name' => $s->name,
            'nisn' => (string) $s->nisn,
            'class_id' => (string) $s->class_id,
            'class_name' => $s->class?->name ?? '-',
        ];
    })->values();

    $initialType = old('service_type', $service->service_type ?: 'klasikal');
    $initialClassId = old('class_id', $service->class_id ? (string) $service->class_id : '');
    $initialSingleStudent = old('student_id', $initialType === 'individu' ? ($selectedStudentIds[0] ?? '') : '');
    $initialGroupStudents = old('student_ids', $initialType === 'kelompok' ? $selectedStudentIds : []);
    $initialGroupStudents = array_values(array_map('strval', (array) $initialGroupStudents));
@endphp

<div class="py-6 max-w-4xl mx-auto space-y-6" x-data="{
    serviceType: {{ \Illuminate\Support\Js::from($initialType) }},
    selectedClassId: {{ \Illuminate\Support\Js::from($initialClassId) }},
    studentsList: {{ \Illuminate\Support\Js::from($studentsPayload) }},

    // Individu state
    indClassFilter: '',
    indSearch: '',
    selectedStudentId: {{ \Illuminate\Support\Js::from((string) $initialSingleStudent) }},

    // Kelompok state
    grpClassFilter: '',
    grpSearch: '',
    selectedStudentIds: {{ \Illuminate\Support\Js::from($initialGroupStudents) }},

    filteredIndividuStudents() {
        const term = this.indSearch.toLowerCase().trim();
        return this.studentsList.filter(s => {
            const matchClass = !this.indClassFilter || s.class_id === this.indClassFilter;
            const matchSearch = !term || s.name.toLowerCase().includes(term) || s.nisn.includes(term);
            return matchClass && matchSearch;
        });
    },
    selectedIndividuObj() {
        return this.studentsList.find(s => s.id === this.selectedStudentId);
    },

    filteredGroupStudents() {
        const term = this.grpSearch.toLowerCase().trim();
        return this.studentsList.filter(s => {
            const matchClass = !this.grpClassFilter || s.class_id === this.grpClassFilter;
            const matchSearch = !term || s.name.toLowerCase().includes(term) || s.nisn.includes(term);
            return matchClass && matchSearch;
        });
    },
    isInGroup(id) {
        return this.selectedStudentIds.includes(String(id));
    },
    toggleGroupStudent(id) {
        const key = String(id);
        if (this.selectedStudentIds.includes(key)) {
            this.selectedStudentIds = this.selectedStudentIds.filter(i => i !== key);
        } else {
            this.selectedStudentIds.push(key);
        }
    },
    removeGroupStudent(id) {
        const key = String(id);
        this.selectedStudentIds = this.selectedStudentIds.filter(i => i !== key);
    },
    studentById(id) {
        return this.studentsList.find(s => s.id === String(id));
    }
}">

    <div class="flex items-center justify-between">
        <a href="{{ $isEdit ? route('counseling.show', $service->id) : route('counseling.index') }}"
           class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-500 hover:text-slate-800">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
            <span>Kembali</span>
        </a>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="p-6 border-b border-slate-100 bg-slate-50/70">
            <h3 class="font-extrabold text-slate-800 text-base flex items-center gap-2">
                <i data-lucide="heart-handshake" class="w-5 h-5 text-emerald-600"></i>
                <span>{{ $isEdit ? 'Perbarui Catatan Layanan BK' : 'Catat Kegiatan Layanan Bimbingan Konseling' }}</span>
            </h3>
            <p class="text-xs text-slate-500 mt-1">
                Pilih salah satu dari 3 jenis layanan BK sesuai sasaran kegiatan (Klasikal, Individu, atau Kelompok).
            </p>
        </div>

        <form action="{{ $isEdit ? route('counseling.update', $service->id) : route('counseling.store') }}" method="POST" class="p-6 sm:p-8 space-y-6">
            @csrf
            @if($isEdit)
                @method('PUT')
            @endif

            <!-- 1. Pilih Jenis Layanan BK (3 Kartu) -->
            <div class="space-y-2.5">
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                    1. Pilih Jenis Layanan Bimbingan Konseling <span class="text-rose-500">*</span>
                </label>
                <input type="hidden" name="service_type" :value="serviceType">

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <button type="button" @click="serviceType = 'klasikal'"
                            class="p-4 rounded-2xl border-2 text-left transition-all"
                            :class="serviceType === 'klasikal' ? 'border-blue-600 bg-blue-50 shadow-sm' : 'border-slate-200 bg-white hover:border-blue-300'">
                        <div class="flex items-center justify-between mb-1.5">
                            <span class="w-9 h-9 rounded-xl flex items-center justify-center"
                                  :class="serviceType === 'klasikal' ? 'bg-blue-600 text-white' : 'bg-blue-50 text-blue-600'">
                                <i data-lucide="users" class="w-5 h-5"></i>
                            </span>
                            <span class="w-4 h-4 rounded-full border-2"
                                  :class="serviceType === 'klasikal' ? 'border-blue-600 bg-blue-600' : 'border-slate-300'"></span>
                        </div>
                        <p class="font-extrabold text-sm text-slate-800">Layanan Klasikal</p>
                        <p class="text-[11px] text-slate-500 mt-0.5">Bimbingan satu kelas / rombel penuh</p>
                    </button>

                    <button type="button" @click="serviceType = 'individu'"
                            class="p-4 rounded-2xl border-2 text-left transition-all"
                            :class="serviceType === 'individu' ? 'border-emerald-600 bg-emerald-50 shadow-sm' : 'border-slate-200 bg-white hover:border-emerald-300'">
                        <div class="flex items-center justify-between mb-1.5">
                            <span class="w-9 h-9 rounded-xl flex items-center justify-center"
                                  :class="serviceType === 'individu' ? 'bg-emerald-600 text-white' : 'bg-emerald-50 text-emerald-600'">
                                <i data-lucide="user" class="w-5 h-5"></i>
                            </span>
                            <span class="w-4 h-4 rounded-full border-2"
                                  :class="serviceType === 'individu' ? 'border-emerald-600 bg-emerald-600' : 'border-slate-300'"></span>
                        </div>
                        <p class="font-extrabold text-sm text-slate-800">Layanan Individu</p>
                        <p class="text-[11px] text-slate-500 mt-0.5">Konseling perorangan (1 orang murid)</p>
                    </button>

                    <button type="button" @click="serviceType = 'kelompok'"
                            class="p-4 rounded-2xl border-2 text-left transition-all"
                            :class="serviceType === 'kelompok' ? 'border-purple-600 bg-purple-50 shadow-sm' : 'border-slate-200 bg-white hover:border-purple-300'">
                        <div class="flex items-center justify-between mb-1.5">
                            <span class="w-9 h-9 rounded-xl flex items-center justify-center"
                                  :class="serviceType === 'kelompok' ? 'bg-purple-600 text-white' : 'bg-purple-50 text-purple-600'">
                                <i data-lucide="users-round" class="w-5 h-5"></i>
                            </span>
                            <span class="w-4 h-4 rounded-full border-2"
                                  :class="serviceType === 'kelompok' ? 'border-purple-600 bg-purple-600' : 'border-slate-300'"></span>
                        </div>
                        <p class="font-extrabold text-sm text-slate-800">Layanan Kelompok</p>
                        <p class="text-[11px] text-slate-500 mt-0.5">Bimbingan / konseling beberapa murid</p>
                    </button>
                </div>
            </div>

            <!-- 2A. Sasaran: KLASIKAL (1 Kelas / Rombel) -->
            <div x-show="serviceType === 'klasikal'" x-cloak class="p-5 bg-blue-50/60 rounded-2xl border border-blue-200 space-y-3">
                <h4 class="text-xs font-bold text-blue-900 uppercase tracking-wider flex items-center gap-2">
                    <i data-lucide="door-open" class="w-4 h-4 text-blue-600"></i>
                    <span>2. Pilih Kelas / Rombel (Anggota Klasikal)</span>
                </h4>
                <select name="class_id" id="class_id" x-model="selectedClassId"
                        :disabled="serviceType !== 'klasikal'"
                        class="w-full px-3.5 py-2.5 bg-white border border-blue-200 rounded-xl text-sm font-semibold text-slate-800 focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    <option value="">-- Pilih Kelas / Rombel --</option>
                    @foreach($classes as $c)
                        <option value="{{ $c->id }}">{{ $c->name }} ({{ $c->major ?: $c->level }}) — {{ $c->students_count }} Murid</option>
                    @endforeach
                </select>
                <p class="text-[11px] text-blue-700">Seluruh murid aktif di kelas yang dipilih otomatis tercatat sebagai peserta layanan klasikal.</p>
            </div>

            <!-- 2B. Sasaran: INDIVIDU (1 Murid) -->
            <div x-show="serviceType === 'individu'" x-cloak class="p-5 bg-emerald-50/60 rounded-2xl border border-emerald-200 space-y-4">
                <div class="flex items-center justify-between">
                    <h4 class="text-xs font-bold text-emerald-900 uppercase tracking-wider flex items-center gap-2">
                        <i data-lucide="user-check" class="w-4 h-4 text-emerald-600"></i>
                        <span>2. Pilih 1 Orang Murid (Konseling Perorangan)</span>
                    </h4>
                    <span class="text-[11px] font-semibold text-emerald-700" x-text="filteredIndividuStudents().length + ' murid'"></span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <select x-model="indClassFilter"
                            class="w-full px-3.5 py-2.5 bg-white border border-emerald-200 rounded-xl text-xs font-semibold text-slate-800 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                        <option value="">Semua Kelas</option>
                        @foreach($classes as $c)
                            <option value="{{ $c->id }}">{{ $c->name }}</option>
                        @endforeach
                    </select>

                    <input type="text" x-model="indSearch" placeholder="Cari nama atau NISN murid..."
                           class="w-full px-3.5 py-2.5 bg-white border border-emerald-200 rounded-xl text-xs font-medium text-slate-800 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                </div>

                <select name="student_id" x-model="selectedStudentId"
                        :disabled="serviceType !== 'individu'"
                        class="w-full px-3.5 py-2.5 bg-white border border-emerald-200 rounded-xl text-sm font-semibold text-slate-800 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                    <option value="">-- Pilih 1 Murid --</option>
                    <template x-for="st in filteredIndividuStudents()" :key="st.id">
                        <option :value="st.id" x-text="st.name + ' • ' + st.class_name + ' (NISN: ' + st.nisn + ')'"></option>
                    </template>
                </select>

                <template x-if="selectedIndividuObj()">
                    <div class="p-3 bg-white rounded-xl border border-emerald-200 flex items-center gap-3 text-xs">
                        <div class="w-9 h-9 rounded-lg bg-emerald-600 text-white font-black flex items-center justify-center"
                             x-text="selectedIndividuObj().name.substring(0, 2).toUpperCase()"></div>
                        <div>
                            <p class="font-bold text-slate-800" x-text="selectedIndividuObj().name"></p>
                            <p class="text-slate-500" x-text="'Kelas ' + selectedIndividuObj().class_name + ' • NISN: ' + selectedIndividuObj().nisn"></p>
                        </div>
                    </div>
                </template>
            </div>

            <!-- 2C. Sasaran: KELOMPOK (Beberapa Murid) -->
            <div x-show="serviceType === 'kelompok'" x-cloak class="p-5 bg-purple-50/60 rounded-2xl border border-purple-200 space-y-4">
                <div class="flex items-center justify-between flex-wrap gap-2">
                    <h4 class="text-xs font-bold text-purple-900 uppercase tracking-wider flex items-center gap-2">
                        <i data-lucide="users-round" class="w-4 h-4 text-purple-600"></i>
                        <span>2. Pilih Anggota Kelompok (Minimal 2 Murid)</span>
                    </h4>
                    <span class="px-2.5 py-0.5 rounded-full bg-purple-600 text-white text-[11px] font-bold"
                          x-text="selectedStudentIds.length + ' murid dipilih'"></span>
                </div>

                <!-- Chip daftar murid terpilih -->
                <div x-show="selectedStudentIds.length > 0" class="flex flex-wrap gap-2">
                    <template x-for="sid in selectedStudentIds" :key="sid">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white border border-purple-200 text-xs font-bold text-purple-900 shadow-2xs">
                            <span x-text="studentById(sid)?.name + ' (' + (studentById(sid)?.class_name ?? '-') + ')'"></span>
                            <button type="button" @click="removeGroupStudent(sid)" class="text-purple-400 hover:text-rose-600 font-black">&times;</button>
                            <input type="hidden" name="student_ids[]" :value="sid" :disabled="serviceType !== 'kelompok'">
                        </span>
                    </template>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <select x-model="grpClassFilter"
                            class="w-full px-3.5 py-2.5 bg-white border border-purple-200 rounded-xl text-xs font-semibold text-slate-800 focus:ring-2 focus:ring-purple-500 focus:outline-none">
                        <option value="">Semua Kelas</option>
                        @foreach($classes as $c)
                            <option value="{{ $c->id }}">{{ $c->name }}</option>
                        @endforeach
                    </select>

                    <input type="text" x-model="grpSearch" placeholder="Cari nama atau NISN murid untuk ditambah..."
                           class="w-full px-3.5 py-2.5 bg-white border border-purple-200 rounded-xl text-xs font-medium text-slate-800 focus:ring-2 focus:ring-purple-500 focus:outline-none">
                </div>

                <!-- Daftar klik untuk tambah/hapus anggota -->
                <div class="bg-white rounded-xl border border-purple-200 max-h-60 overflow-y-auto divide-y divide-slate-100">
                    <template x-for="st in filteredGroupStudents()" :key="st.id">
                        <button type="button" @click="toggleGroupStudent(st.id)"
                                class="w-full px-4 py-2.5 text-left flex items-center justify-between hover:bg-purple-50 transition-colors text-xs"
                                :class="isInGroup(st.id) ? 'bg-purple-50/80' : ''">
                            <div>
                                <span class="font-bold text-slate-800" x-text="st.name"></span>
                                <span class="text-slate-400 ml-1.5" x-text="'• ' + st.class_name + ' (' + st.nisn + ')'"></span>
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold"
                                  :class="isInGroup(st.id) ? 'bg-purple-600 text-white' : 'bg-slate-100 text-slate-500'"
                                  x-text="isInGroup(st.id) ? '✓ Terpilih' : '+ Tambah'"></span>
                        </button>
                    </template>
                    <div x-show="filteredGroupStudents().length === 0" class="p-4 text-center text-xs text-slate-400">
                        Tidak ada murid yang sesuai filter pencarian.
                    </div>
                </div>
            </div>

            <!-- 3. Detail Layanan BK -->
            <div class="space-y-4 pt-2 border-t border-slate-100">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="service_date" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Tanggal Layanan <span class="text-rose-500">*</span>
                        </label>
                        <input type="date" name="service_date" id="service_date" required
                               value="{{ old('service_date', $service->service_date ? $service->service_date->format('Y-m-d') : date('Y-m-d')) }}"
                               class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-semibold text-slate-800 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                    </div>

                    <div>
                        <label for="field" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Bidang Layanan BK
                        </label>
                        <select name="field" id="field"
                                class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-semibold text-slate-800 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                            @foreach($fields as $f)
                                <option value="{{ $f }}" {{ old('field', $service->field) === $f ? 'selected' : '' }}>{{ $f }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="status" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Status Kegiatan <span class="text-rose-500">*</span>
                        </label>
                        <select name="status" id="status" required
                                class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-semibold text-slate-800 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                            <option value="selesai" {{ old('status', $service->status) === 'selesai' ? 'selected' : '' }}>Selesai</option>
                            <option value="tindak_lanjut" {{ old('status', $service->status) === 'tindak_lanjut' ? 'selected' : '' }}>Perlu Tindak Lanjut</option>
                            <option value="terjadwal" {{ old('status', $service->status) === 'terjadwal' ? 'selected' : '' }}>Terjadwal</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label for="topic" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Topik / Judul Layanan / Permasalahan <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="topic" id="topic" required
                           value="{{ old('topic', $service->topic) }}"
                           placeholder="Contoh: Motivasi belajar, kedisiplinan masuk kelas, perencanaan karier..."
                           class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-semibold text-slate-800 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                </div>

                <div>
                    <label for="description" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Uraian Kegiatan / Latar Belakang
                    </label>
                    <textarea name="description" id="description" rows="3"
                              placeholder="Jelaskan materi bimbingan atau latar belakang permasalahan..."
                              class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-800 focus:ring-2 focus:ring-emerald-500 focus:outline-none">{{ old('description', $service->description) }}</textarea>
                </div>

                <div>
                    <label for="result" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Hasil Layanan / Tindak Lanjut
                    </label>
                    <textarea name="result" id="result" rows="3"
                              placeholder="Tuliskan kesimpulan, komitmen murid, atau rencana tindak lanjut..."
                              class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-800 focus:ring-2 focus:ring-emerald-500 focus:outline-none">{{ old('result', $service->result) }}</textarea>
                </div>

                <div>
                    <label for="notes" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Catatan Tambahan (Opsional)
                    </label>
                    <input type="text" name="notes" id="notes" value="{{ old('notes', $service->notes) }}"
                           placeholder="Catatan khusus guru BK..."
                           class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-800 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ $isEdit ? route('counseling.show', $service->id) : route('counseling.index') }}"
                   class="px-5 py-2.5 border border-slate-200 text-slate-600 font-bold text-xs rounded-xl hover:bg-slate-50 transition-colors">
                    Batal
                </a>
                <button type="submit"
                        class="px-6 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-xs rounded-xl shadow-lg shadow-emerald-700/30 transition-all flex items-center gap-2">
                    <i data-lucide="save" class="w-4 h-4"></i>
                    <span>{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Layanan BK' }}</span>
                </button>
            </div>
        </form>
    </div>

</div>
@endsection
