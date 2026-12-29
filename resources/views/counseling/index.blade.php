@extends('layouts.app')

@section('title', 'Layanan Bimbingan Konseling (BK)')
@section('page_title', 'Layanan Bimbingan Konseling (BK)')

@section('content')
<div class="py-6 space-y-6">

    <!-- 3 Kartu Ringkasan Layanan BK -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <a href="{{ route('counseling.index', ['service_type' => 'klasikal']) }}"
           class="bg-white p-5 rounded-2xl border {{ request('service_type') === 'klasikal' ? 'border-blue-400 ring-2 ring-blue-100' : 'border-slate-200/80' }} shadow-xs hover:shadow-md transition-all flex items-center justify-between">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-blue-600">1. Layanan Klasikal</p>
                <h3 class="text-2xl font-black text-slate-800 mt-1">{{ $counts['klasikal'] }}</h3>
                <p class="text-xs text-slate-500 mt-0.5">Anggota satu kelas / rombel</p>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center">
                <i data-lucide="users" class="w-6 h-6"></i>
            </div>
        </a>

        <a href="{{ route('counseling.index', ['service_type' => 'individu']) }}"
           class="bg-white p-5 rounded-2xl border {{ request('service_type') === 'individu' ? 'border-emerald-400 ring-2 ring-emerald-100' : 'border-slate-200/80' }} shadow-xs hover:shadow-md transition-all flex items-center justify-between">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-600">2. Layanan Individu</p>
                <h3 class="text-2xl font-black text-slate-800 mt-1">{{ $counts['individu'] }}</h3>
                <p class="text-xs text-slate-500 mt-0.5">Konseling perorangan (1 murid)</p>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                <i data-lucide="user" class="w-6 h-6"></i>
            </div>
        </a>

        <a href="{{ route('counseling.index', ['service_type' => 'kelompok']) }}"
           class="bg-white p-5 rounded-2xl border {{ request('service_type') === 'kelompok' ? 'border-purple-400 ring-2 ring-purple-100' : 'border-slate-200/80' }} shadow-xs hover:shadow-md transition-all flex items-center justify-between">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-purple-600">3. Layanan Kelompok</p>
                <h3 class="text-2xl font-black text-slate-800 mt-1">{{ $counts['kelompok'] }}</h3>
                <p class="text-xs text-slate-500 mt-0.5">Anggota beberapa murid</p>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-purple-50 text-purple-600 flex items-center justify-center">
                <i data-lucide="users-round" class="w-6 h-6"></i>
            </div>
        </a>
    </div>

    <!-- Toolbar & Filter -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h3 class="font-extrabold text-slate-800 text-base">Catatan Kegiatan Bimbingan & Konseling</h3>
                <p class="text-xs text-slate-500">Dokumentasi seluruh layanan klasikal, individu, dan kelompok oleh guru BK</p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('counseling.export', request()->all()) }}"
                   class="px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl shadow-xs transition-colors flex items-center gap-1.5">
                    <i data-lucide="file-spreadsheet" class="w-4 h-4"></i>
                    <span>Export Excel</span>
                </a>

                <a href="{{ route('counseling.create', request()->filled('service_type') ? ['type' => request('service_type')] : []) }}"
                   class="px-4 py-2 bg-navy-900 hover:bg-slate-800 text-white text-xs font-extrabold rounded-xl shadow-xs transition-all flex items-center gap-1.5">
                    <i data-lucide="plus-circle" class="w-4 h-4"></i>
                    <span>+ Catat Layanan BK</span>
                </a>
            </div>
        </div>

        <form action="{{ route('counseling.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-12 gap-3 pt-3 border-t border-slate-100 items-end">
            <div class="sm:col-span-4">
                <label for="search" class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Cari Topik / Murid / Kelas</label>
                <input type="text" name="search" id="search" value="{{ request('search') }}"
                       placeholder="Ketik topik, nama murid, atau kelas..."
                       class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:ring-1 focus:ring-emerald-500 focus:outline-none">
            </div>

            <div class="sm:col-span-3">
                <label for="service_type" class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Jenis Layanan</label>
                <select name="service_type" id="service_type" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:ring-1 focus:ring-emerald-500 focus:outline-none">
                    <option value="">Semua Layanan ({{ $counts['all'] }})</option>
                    <option value="klasikal" {{ request('service_type') === 'klasikal' ? 'selected' : '' }}>Layanan Klasikal</option>
                    <option value="individu" {{ request('service_type') === 'individu' ? 'selected' : '' }}>Layanan Individu</option>
                    <option value="kelompok" {{ request('service_type') === 'kelompok' ? 'selected' : '' }}>Layanan Kelompok</option>
                </select>
            </div>

            <div class="sm:col-span-3">
                <label for="field" class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Bidang Layanan</label>
                <select name="field" id="field" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:ring-1 focus:ring-emerald-500 focus:outline-none">
                    <option value="">Semua Bidang</option>
                    @foreach($fields as $f)
                        <option value="{{ $f }}" {{ request('field') === $f ? 'selected' : '' }}>{{ $f }}</option>
                    @endforeach
                </select>
            </div>

            <div class="sm:col-span-2">
                <button type="submit" class="w-full py-2 bg-navy-900 hover:bg-slate-800 text-white font-bold text-xs rounded-xl transition-colors flex items-center justify-center gap-1.5">
                    <i data-lucide="filter" class="w-3.5 h-3.5"></i>
                    <span>Terapkan</span>
                </button>
            </div>
        </form>
    </div>

    <!-- Table List -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-700">
                <thead class="bg-slate-100 text-[11px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="py-3 px-4 w-12 text-center">No</th>
                        <th class="py-3 px-4">Tanggal</th>
                        <th class="py-3 px-4">Jenis Layanan</th>
                        <th class="py-3 px-4">Anggota / Sasaran</th>
                        <th class="py-3 px-4">Topik / Judul</th>
                        <th class="py-3 px-4 text-center">Status</th>
                        <th class="py-3 px-4">Guru BK</th>
                        <th class="py-3 px-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($services as $idx => $s)
                        <tr class="hover:bg-slate-50 transition-colors">
                            <td class="py-3.5 px-4 text-center text-xs font-semibold text-slate-400">
                                {{ $services->firstItem() + $idx }}
                            </td>
                            <td class="py-3.5 px-4 text-xs font-bold text-slate-800 whitespace-nowrap">
                                {{ $s->service_date->translatedFormat('l, d F Y') }}
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold
                                    @if($s->service_type === 'klasikal') bg-blue-100 text-blue-800
                                    @elseif($s->service_type === 'individu') bg-emerald-100 text-emerald-800
                                    @else bg-purple-100 text-purple-800
                                    @endif">
                                    {{ $s->service_type_label }}
                                </span>
                                @if($s->field)
                                    <div class="text-[10px] text-slate-400 font-semibold mt-0.5">Bidang: {{ $s->field }}</div>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-xs font-semibold text-slate-800 max-w-xs">
                                {{ $s->member_summary }}
                            </td>
                            <td class="py-3.5 px-4 max-w-xs">
                                <div class="font-bold text-slate-800 text-xs sm:text-sm">{{ $s->topic }}</div>
                                @if($s->result)
                                    <div class="text-[11px] text-slate-500 line-clamp-1">{{ $s->result }}</div>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                <span class="inline-block px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider
                                    @if($s->status === 'selesai') bg-emerald-100 text-emerald-800
                                    @elseif($s->status === 'tindak_lanjut') bg-amber-100 text-amber-800
                                    @else bg-sky-100 text-sky-800
                                    @endif">
                                    {{ $s->status_label }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-xs text-slate-600 whitespace-nowrap">
                                {{ $s->counselor?->name ?? 'Guru BK' }}
                            </td>
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                <div class="inline-flex items-center gap-1">
                                    <a href="{{ route('counseling.show', $s->id) }}"
                                       class="px-3 py-1.5 bg-slate-100 hover:bg-emerald-600 hover:text-white text-slate-700 font-bold text-xs rounded-lg transition-colors inline-flex items-center gap-1">
                                        <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                        <span>Detail</span>
                                    </a>
                                    <a href="{{ route('counseling.edit', $s->id) }}"
                                       class="p-1.5 text-slate-400 hover:text-blue-600 hover:bg-blue-50 rounded-lg transition-colors" title="Edit">
                                        <i data-lucide="edit-2" class="w-4 h-4"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-12 text-center text-slate-400 text-sm">
                                Belum ada catatan layanan bimbingan konseling. Klik <strong>+ Catat Layanan BK</strong> untuk menambahkan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($services->hasPages())
            <div class="p-4 border-t border-slate-100 bg-slate-50">
                {{ $services->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
