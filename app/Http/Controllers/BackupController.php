<?php

namespace App\Http\Controllers;

use App\Services\DatabaseBackupService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BackupController extends Controller
{
    public function __construct(protected DatabaseBackupService $backupService)
    {
    }

    public function index()
    {
        $stats = $this->backupService->getTableStats();
        $totalRows = array_sum(array_column($stats, 'count'));
        $backups = $this->backupService->listBackups();
        $driver = DB::connection()->getDriverName();

        return view('master.backup.index', compact('stats', 'totalRows', 'backups', 'driver'));
    }

    public function create(Request $request)
    {
        $request->validate([
            'format' => 'nullable|in:json,sql',
            'action' => 'nullable|in:save,download',
        ]);

        $format = $request->input('format', 'json');
        $action = $request->input('action', 'download');

        try {
            $filename = $this->backupService->createBackupFile($format);
            $fullPath = $this->backupService->resolveBackupPath($filename);

            if ($action === 'download') {
                $mime = $format === 'sql' ? 'application/sql; charset=UTF-8' : 'application/json; charset=UTF-8';

                return response()->download($fullPath, $filename, [
                    'Content-Type' => $mime,
                ]);
            }

            return back()->with('success', "Backup database berhasil dibuat dan disimpan di server ({$filename}).");
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal membuat backup: ' . $e->getMessage());
        }
    }

    public function download(string $filename)
    {
        try {
            $fullPath = $this->backupService->resolveBackupPath($filename);
            $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
            $mime = $ext === 'sql' ? 'application/sql; charset=UTF-8' : 'application/json; charset=UTF-8';

            return response()->download($fullPath, basename($fullPath), [
                'Content-Type' => $mime,
            ]);
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function restore(Request $request)
    {
        $request->validate([
            'confirm_restore' => 'accepted',
            'backup_file' => 'nullable|file|max:25600',
            'server_filename' => 'nullable|string',
        ], [
            'confirm_restore.accepted' => 'Silakan centang kotak konfirmasi sebelum menjalankan restore database.',
        ]);

        try {
            if ($request->hasFile('backup_file')) {
                $file = $request->file('backup_file');
                $ext = strtolower($file->getClientOriginalExtension());
                if ($ext !== 'json') {
                    return back()->with('error', 'Restore langsung di dalam aplikasi mendukung file backup berformat .json. Untuk file .sql, silakan import melalui phpMyAdmin.');
                }
                $content = file_get_contents($file->getRealPath());
            } elseif ($request->filled('server_filename')) {
                $fullPath = $this->backupService->resolveBackupPath($request->input('server_filename'));
                if (strtolower(pathinfo($fullPath, PATHINFO_EXTENSION)) !== 'json') {
                    return back()->with('error', 'Restore langsung hanya dapat dilakukan dari file backup berformat .json. File .sql dapat diunduh untuk di-import di phpMyAdmin.');
                }
                $content = file_get_contents($fullPath);
            } else {
                return back()->with('error', 'Silakan unggah file backup (.json) atau pilih salah satu backup tersimpan.');
            }

            if ($content === false || trim($content) === '') {
                return back()->with('error', 'File backup kosong atau tidak dapat dibaca.');
            }

            $result = $this->backupService->restoreFromJsonString($content);

            return redirect()->route('master.backup')->with(
                'success',
                "Restore berhasil! {$result['total_rows']} baris data pada {$result['tables_restored']} tabel telah dipulihkan. Backup pengaman sebelum restore otomatis disimpan: {$result['safety_backup']}."
            );
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function destroy(string $filename)
    {
        try {
            $this->backupService->deleteBackup($filename);

            return back()->with('success', "File backup '{$filename}' berhasil dihapus.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
