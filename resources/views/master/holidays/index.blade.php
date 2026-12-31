@extends('layouts.app')

@section('title', 'Kelola Hari Libur')
@section('page_title', 'Master Kalender & Hari Libur')

@section('content')
<div class="py-6 space-y-6" x-data="{ createModal: false, editModal: false, rangeMode: false, editData: {} }">

    <!-- 4 Kartu Ringkasan -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total Hari Libur ({{ $year }})</p>
                <h3 class="text-2xl font-black text-slate-800 mt-0.5">{{ $counts['all'] }}</h3>
            </div>
            <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center">
                <i data-lucide="calendar-off" class="w-5 h-5"></i>
            </div>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-red-600">Libur Nasional</p>
                <h3 class="text-2xl font-black text-slate-800 mt-0.5">{{ $counts['nasional'] }}</h3>
            </div>
            <div class="w-10 h-10 rounded-xl bg-red-50 text-red-600 flex items-center justify-center">
                <i data-lucide="flag" class="w-5 h-5"></i>
            </div>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-amber-600">Libur Sekolah &amp; Cuti</p>
                <h3 class="text-2xl font-black text-slate-800 mt-0.5">{{ $counts['sekolah'] + $counts['cuti_bersama'] }}</h3>
            </div>
            <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                <i data-lucide="school" class="w-5 h-5"></i>
            </div>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-purple-600">Libur Semester</p>
                <h3 class="text-2xl font-black text-slate-800 mt-0.5">{{ $counts['semester'] }}</h3>
            </div>
            <div class="w-10 h-10 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center">
                <i data-lucide="sun" class="w-5 h-5"></i>
            </div>
        </div>
    </div>

    <!-- Toolbar & Filter -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h3 class="font-extrabold text-slate-800 text-base">Daftar Hari Libur Sekolah</h3>
                <p class="text-xs text-slate-500">Tanggal yang ditambahkan otomatis ditandai sebagai <strong>Libur (L)</strong> pada Presensi Harian, Matriks Rekap, Ekspor Excel, dan perhitungan Hari Efektif Bulanan.</p>
            </div>

            <button type="button" @click="createModal = true"
                    class="px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs rounded-xl shadow-md shadow-emerald-700/30 transition-all flex items-center gap-2 shrink-0">
                <i data-lucide="plus-circle" class="w-4 h-4"></i>
                <span>+ Tambah Hari Libur</span>
            </button>
        </div>

        <form action="{{ route('master.holidays') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-12 gap-3 pt-3 border-t border-slate-100 items-end">
            <div class="sm:col-span-4">
                <label for="year" class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Tahun</label>
                <select name="year" id="year" class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800 focus:ring-1 focus:ring-emerald-500 focus:outline-none">
                    @foreach($availableYears as $y)
                        <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endforeach
                </select>
            </div>

            <div class="sm:col-span-5">
                <label for="type" class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Jenis Libur</label>
                <select name="type" id="type" class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800 focus:ring-1 focus:ring-emerald-500 focus:outline-none">
                    <option value="">Semua Jenis Libur</option>
                    @foreach($types as $val => $label)
                        <option value="{{ $val }}" {{ $type === $val ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="sm:col-span-3">
                <button type="submit" class="w-full py-2 bg-navy-900 hover:bg-slate-800 text-white font-bold text-xs rounded-xl transition-colors flex items-center justify-center gap-1.5">
                    <i data-lucide="filter" class="w-3.5 h-3.5"></i>
                    <span>Terapkan Filter</span>
                </button>
            </div>
        </form>
    </div>

    <!-- Tabel Daftar Hari Libur -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-700">
                <thead class="bg-slate-100 text-[11px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="py-3 px-4 w-12 text-center">No</th>
                        <th class="py-3 px-4">Tanggal</th>
                        <th class="py-3 px-4">Nama Hari Libur</th>
                        <th class="py-3 px-4">Jenis</th>
                        <th class="py-3 px-4">Keterangan</th>
                        <th class="py-3 px-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($holidays as $idx => $h)
                        <tr class="hover:bg-slate-50 transition-colors">
                            <td class="py-3.5 px-4 text-center text-xs font-semibold text-slate-400">
                                {{ $idx + 1 }}
                            </td>
                            <td class="py-3.5 px-4 text-xs font-bold text-slate-800 whitespace-nowrap">
                                {{ $h->date->translatedFormat('l, d F Y') }}
                            </td>
                            <td class="py-3.5 px-4 font-bold text-slate-800 text-xs sm:text-sm">
                                {{ $h->name }}
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold
                                    @if($h->type === 'nasional') bg-red-100 text-red-800
                                    @elseif($h->type === 'cuti_bersama') bg-orange-100 text-orange-800
                                    @elseif($h->type === 'semester') bg-purple-100 text-purple-800
                                    @else bg-amber-100 text-amber-800
                                    @endif">
                                    {{ $h->type_label }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-xs text-slate-500">
                                {{ $h->description ?: '-' }}
                            </td>
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                <div class="inline-flex items-center gap-1">
                                    <button type="button"
                                            @click="editData = {
                                                id: {{ $h->id }},
                                                date: '{{ $h->date->format('Y-m-d') }}',
                                                name: {{ \Illuminate\Support\Js::from($h->name) }},
                                                type: '{{ $h->type }}',
                                                description: {{ \Illuminate\Support\Js::from($h->description ?? '') }}
                                            }; editModal = true;"
                                            class="p-1.5 text-slate-400 hover:text-blue-600 hover:bg-blue-50 rounded-lg transition-colors" title="Edit">
                                        <i data-lucide="edit-2" class="w-4 h-4"></i>
                                    </button>

                                    <form action="{{ route('master.holidays.destroy', $h->id) }}" method="POST"
                                          onsubmit="return confirm('Hapus hari libur {{ addslashes($h->name) }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-colors" title="Hapus">
                                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-slate-400 text-sm">
                                Belum ada hari libur yang terdaftar pada tahun {{ $year }}. Klik <strong>+ Tambah Hari Libur</strong> untuk menambahkan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Tambah Hari Libur -->
    <div x-show="createModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
        <div @click.outside="createModal = false" class="bg-white rounded-2xl shadow-2xl border border-slate-100 max-w-md w-full p-6 space-y-4">
            <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                <h3 class="font-extrabold text-slate-800 text-base">Tambah Hari Libur</h3>
                <button type="button" @click="createModal = false" class="text-slate-400 hover:text-slate-600">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <form action="{{ route('master.holidays.store') }}" method="POST" class="space-y-4">
                @csrf

                <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
                    <input type="checkbox" x-model="rangeMode" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                    <span>Input rentang beberapa hari sekaligus (mis. Libur Semester)</span>
                </label>

                <div class="grid grid-cols-1 gap-3" :class="rangeMode ? 'sm:grid-cols-2' : ''">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1" x-text="rangeMode ? 'Tanggal Mulai' : 'Tanggal Libur'"></label>
                        <input type="date" name="date" required value="{{ old('date', date('Y-m-d')) }}"
                               class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                    </div>

                    <div x-show="rangeMode" x-cloak>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Tanggal Selesai</label>
                        <input type="date" name="end_date" :disabled="!rangeMode" value="{{ old('end_date') }}"
                               class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Nama Hari Libur</label>
                    <input type="text" name="name" required value="{{ old('name') }}"
                           placeholder="Contoh: Hari Raya Idul Fitri / Libur Semester Ganjil"
                           class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Jenis Libur</label>
                    <select name="type" required class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                        @foreach($types as $val => $label)
                            <option value="{{ $val }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Keterangan (Opsional)</label>
                    <textarea name="description" rows="2" placeholder="Catatan tambahan mengenai hari libur..."
                              class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:ring-2 focus:ring-emerald-500 focus:outline-none">{{ old('description') }}</textarea>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="createModal = false" class="px-4 py-2 border border-slate-200 text-slate-600 font-bold text-xs rounded-xl">Batal</button>
                    <button type="submit" class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs rounded-xl">Simpan Hari Libur</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Edit Hari Libur -->
    <div x-show="editModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
        <div @click.outside="editModal = false" class="bg-white rounded-2xl shadow-2xl border border-slate-100 max-w-md w-full p-6 space-y-4">
            <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                <h3 class="font-extrabold text-slate-800 text-base">Ubah Hari Libur</h3>
                <button type="button" @click="editModal = false" class="text-slate-400 hover:text-slate-600">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <form :action="'{{ url('master/holidays') }}/' + editData.id" method="POST" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Tanggal Libur</label>
                    <input type="date" name="date" x-model="editData.date" required
                           class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Nama Hari Libur</label>
                    <input type="text" name="name" x-model="editData.name" required
                           class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Jenis Libur</label>
                    <select name="type" x-model="editData.type" required
                            class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                        @foreach($types as $val => $label)
                            <option value="{{ $val }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Keterangan</label>
                    <textarea name="description" x-model="editData.description" rows="2"
                              class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:ring-2 focus:ring-emerald-500 focus:outline-none"></textarea>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="editModal = false" class="px-4 py-2 border border-slate-200 text-slate-600 font-bold text-xs rounded-xl">Batal</button>
                    <button type="submit" class="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-xl">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
