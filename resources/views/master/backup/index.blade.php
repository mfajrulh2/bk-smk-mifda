@extends('layouts.app')

@section('title', 'Backup & Restore Database')
@section('page_title', 'Backup & Restore Seluruh Data Sekolah')

@section('content')
<div class="py-6 space-y-6">

    <!-- Panel Aksi Utama: Backup & Restore -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

        <!-- Kartu Backup & Download -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6 space-y-5">
            <div class="flex items-start gap-3">
                <div class="w-11 h-11 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                    <i data-lucide="download-cloud" class="w-6 h-6"></i>
                </div>
                <div>
                    <h3 class="font-extrabold text-slate-800 text-base">Backup &amp; Unduh Database</h3>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Cadangkan seluruh data sekolah (siswa, kelas, presensi harian &amp; bulanan, hari libur, pelanggaran, pemutihan, SP, layanan BK, pengaturan &amp; akun).
                        Database aktif: <strong class="uppercase text-slate-700">{{ $driver }}</strong> &bull; Total: <strong class="text-emerald-700">{{ number_format($totalRows) }} baris</strong>.
                    </p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <!-- Download JSON (Rekomendasi Restore In-App) -->
                <form action="{{ route('master.backup.create') }}" method="POST">
                    @csrf
                    <input type="hidden" name="format" value="json">
                    <input type="hidden" name="action" value="download">
                    <button type="submit"
                            class="w-full py-3 px-4 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs rounded-xl shadow-md shadow-emerald-700/20 transition-all flex items-center justify-center gap-2">
                        <i data-lucide="file-json" class="w-4 h-4"></i>
                        <span>Unduh Backup (.JSON)</span>
                    </button>
                </form>

                <!-- Download SQL (Untuk phpMyAdmin) -->
                <form action="{{ route('master.backup.create') }}" method="POST">
                    @csrf
                    <input type="hidden" name="format" value="sql">
                    <input type="hidden" name="action" value="download">
                    <button type="submit"
                            class="w-full py-3 px-4 bg-navy-900 hover:bg-slate-800 text-white font-bold text-xs rounded-xl shadow-xs transition-all flex items-center justify-center gap-2">
                        <i data-lucide="database" class="w-4 h-4"></i>
                        <span>Unduh SQL (phpMyAdmin)</span>
                    </button>
                </form>
            </div>

            <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-slate-100">
                <form action="{{ route('master.backup.create') }}" method="POST">
                    @csrf
                    <input type="hidden" name="format" value="json">
                    <input type="hidden" name="action" value="save">
                    <button type="submit"
                            class="px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-xl transition-colors flex items-center gap-1.5">
                        <i data-lucide="save" class="w-3.5 h-3.5"></i>
                        <span>Simpan Snapshot JSON di Server</span>
                    </button>
                </form>

                <form action="{{ route('master.backup.create') }}" method="POST">
                    @csrf
                    <input type="hidden" name="format" value="sql">
                    <input type="hidden" name="action" value="save">
                    <button type="submit"
                            class="px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-xl transition-colors flex items-center gap-1.5">
                        <i data-lucide="save" class="w-3.5 h-3.5"></i>
                        <span>Simpan Dump SQL di Server</span>
                    </button>
                </form>
            </div>

            <p class="text-[11px] text-slate-400 leading-relaxed">
                <strong>Catatan:</strong> Gunakan format <strong>.JSON</strong> untuk fitur Restore 1-klik langsung di halaman ini. Gunakan format <strong>.SQL</strong> jika ingin mengimpor ulang manual lewat phpMyAdmin.
            </p>
        </div>

        <!-- Kartu Restore dari Upload -->
        <div class="bg-white rounded-2xl border border-amber-200/80 shadow-xs p-6 space-y-4">
            <div class="flex items-start gap-3">
                <div class="w-11 h-11 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                    <i data-lucide="upload-cloud" class="w-6 h-6"></i>
                </div>
                <div>
                    <h3 class="font-extrabold text-slate-800 text-base">Restore Data dari File Backup</h3>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Pulihkan seluruh data dari file backup <strong>.JSON</strong>. Sebelum restore dijalankan, sistem akan membuat <strong>backup pengaman otomatis</strong> sehingga Anda tetap bisa membatalkan bila perlu.
                    </p>
                </div>
            </div>

            <form action="{{ route('master.backup.restore') }}" method="POST" enctype="multipart/form-data"
                  onsubmit="return confirm('PERINGATAN: Restore akan mengganti seluruh data saat ini dengan isi file backup. Backup pengaman otomatis akan dibuat terlebih dahulu. Lanjutkan?')"
                  class="space-y-4">
                @csrf

                <div>
                    <label for="backup_file" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Pilih File Backup (.JSON)
                    </label>
                    <input type="file" name="backup_file" id="backup_file" accept=".json,application/json" required
                           class="w-full text-xs text-slate-500 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-amber-50 file:text-amber-800 hover:file:bg-amber-100 cursor-pointer">
                </div>

                <label class="flex items-start gap-2.5 p-3 bg-amber-50 rounded-xl border border-amber-200 cursor-pointer">
                    <input type="checkbox" name="confirm_restore" value="1" required
                           class="mt-0.5 rounded border-amber-400 text-amber-600 focus:ring-amber-500">
                    <span class="text-[11px] text-amber-900 font-medium leading-relaxed">
                        Saya mengerti bahwa proses restore akan menggantikan data yang ada sekarang dengan data dari file backup yang dipilih.
                    </span>
                </label>

                <button type="submit"
                        class="w-full py-2.5 px-4 bg-amber-500 hover:bg-amber-600 text-slate-950 font-extrabold text-xs rounded-xl shadow-xs transition-all flex items-center justify-center gap-2">
                    <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                    <span>Jalankan Restore Database</span>
                </button>
            </form>
        </div>

    </div>

    <!-- Riwayat Backup Tersimpan di Server -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="p-5 border-b border-slate-200 bg-slate-50/70 flex items-center justify-between">
            <div>
                <h3 class="font-extrabold text-slate-800 text-base">Riwayat Backup Tersimpan di Server</h3>
                <p class="text-xs text-slate-500">Tersimpan aman di folder privat <code>storage/app/backups/</code> (tidak dapat diakses langsung dari publik)</p>
            </div>
            <span class="px-2.5 py-1 rounded-full bg-slate-200 text-slate-700 text-xs font-bold">{{ count($backups) }} file</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-700">
                <thead class="bg-slate-100 text-[11px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="py-3 px-4">Nama File Backup</th>
                        <th class="py-3 px-4 text-center">Format</th>
                        <th class="py-3 px-4 text-center">Ukuran</th>
                        <th class="py-3 px-4">Waktu Dibuat</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($backups as $b)
                        <tr class="hover:bg-slate-50 transition-colors">
                            <td class="py-3.5 px-4 text-xs font-mono font-semibold text-slate-800">
                                {{ $b['filename'] }}
                                @if($b['is_auto'])
                                    <span class="ml-1.5 px-2 py-0.5 rounded-full bg-sky-100 text-sky-800 font-sans text-[10px] font-bold">Auto Pengaman</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $b['format'] === 'JSON' ? 'bg-emerald-100 text-emerald-800' : 'bg-blue-100 text-blue-800' }}">
                                    {{ $b['format'] }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-center text-xs text-slate-600 font-semibold">
                                {{ $b['size_human'] }}
                            </td>
                            <td class="py-3.5 px-4 text-xs text-slate-600 whitespace-nowrap">
                                {{ \Carbon\Carbon::createFromTimestamp($b['created_at'])->translatedFormat('l, d F Y H:i') }}
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('master.backup.download', $b['filename']) }}"
                                       class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-lg transition-colors inline-flex items-center gap-1">
                                        <i data-lucide="download" class="w-3.5 h-3.5"></i>
                                        <span>Unduh</span>
                                    </a>

                                    @if($b['format'] === 'JSON')
                                        <form action="{{ route('master.backup.restore') }}" method="POST"
                                              onsubmit="return confirm('Restore database dari {{ $b['filename'] }}? Data saat ini akan diganti (backup pengaman otomatis akan dibuat dulu).')">
                                            @csrf
                                            <input type="hidden" name="server_filename" value="{{ $b['filename'] }}">
                                            <input type="hidden" name="confirm_restore" value="1">
                                            <button type="submit"
                                                    class="px-3 py-1.5 bg-amber-500 hover:bg-amber-600 text-slate-950 text-xs font-bold rounded-lg transition-colors inline-flex items-center gap-1">
                                                <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                                                <span>Restore</span>
                                            </button>
                                        </form>
                                    @endif

                                    <form action="{{ route('master.backup.destroy', $b['filename']) }}" method="POST"
                                          onsubmit="return confirm('Hapus file backup {{ $b['filename'] }}?')">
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
                            <td colspan="5" class="py-10 text-center text-slate-400 text-xs">
                                Belum ada file backup tersimpan di server. Klik tombol <strong>Unduh Backup</strong> atau <strong>Simpan Snapshot</strong> di atas.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Ringkasan Isi Tabel yang Dicadangkan -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="p-5 border-b border-slate-200 bg-slate-50/70">
            <h3 class="font-extrabold text-slate-800 text-base">Ringkasan Data yang Dicakup Backup</h3>
            <p class="text-xs text-slate-500">Seluruh tabel inti aplikasi di bawah ini ikut dicadangkan dan dipulihkan</p>
        </div>

        <div class="p-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
            @foreach($stats as $st)
                <div class="p-3.5 rounded-xl border border-slate-200/80 bg-slate-50/50 flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <p class="text-xs font-bold text-slate-800 truncate">{{ $st['label'] }}</p>
                        <p class="text-[10px] font-mono text-slate-400">{{ $st['table'] }}</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-xs font-black text-slate-700 shrink-0">
                        {{ number_format($st['count']) }}
                    </span>
                </div>
            @endforeach
        </div>
    </div>

</div>
@endsection
