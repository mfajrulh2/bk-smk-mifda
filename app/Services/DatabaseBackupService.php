<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class DatabaseBackupService
{
    public const APP_IDENTIFIER = 'bk-smk-mifda';
    public const BACKUP_FORMAT_VERSION = '1.0';

    /**
     * Ordered whitelist of application data tables (parent tables before children).
     * Volatile framework tables (sessions, cache, jobs) are intentionally excluded
     * so restoring a backup will not abruptly terminate the current admin session.
     *
     * @var array<int, string>
     */
    public const TABLES = [
        'users',
        'school_settings',
        'classes',
        'students',
        'holidays',
        'attendance_records',
        'monthly_attendances',
        'violation_categories',
        'violation_types',
        'student_violations',
        'point_restorations',
        'sanction_thresholds',
        'parent_summons',
        'counseling_services',
        'counseling_service_students',
    ];

    /**
     * Human-readable Indonesian labels for each table.
     *
     * @var array<string, string>
     */
    public const TABLE_LABELS = [
        'users' => 'Pengguna / Guru / Admin',
        'school_settings' => 'Pengaturan & Kop Surat Sekolah',
        'classes' => 'Kelas / Rombongan Belajar',
        'students' => 'Data Siswa',
        'holidays' => 'Hari Libur',
        'attendance_records' => 'Presensi Harian',
        'monthly_attendances' => 'Rekap Presensi Bulanan',
        'violation_categories' => 'Kategori Pelanggaran',
        'violation_types' => 'Jenis & Poin Pelanggaran',
        'student_violations' => 'Catatan Pelanggaran Siswa',
        'point_restorations' => 'Pemutihan / Pengurangan Poin',
        'sanction_thresholds' => 'Aturan Sanksi & SP',
        'parent_summons' => 'Surat Panggilan Orang Tua',
        'counseling_services' => 'Layanan Bimbingan Konseling (BK)',
        'counseling_service_students' => 'Peserta Layanan BK',
    ];

    public function getBackupDirectory(): string
    {
        $dir = storage_path('app/backups');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        // Prevent direct access if ever misplaced
        $htaccess = $dir . '/.htaccess';
        if (!file_exists($htaccess)) {
            @file_put_contents($htaccess, "Deny from all\n");
        }

        return $dir;
    }

    /**
     * Get row count stats for every backed-up table.
     *
     * @return array<int, array{table: string, label: string, count: int, exists: bool}>
     */
    public function getTableStats(): array
    {
        $stats = [];
        foreach (self::TABLES as $table) {
            $exists = Schema::hasTable($table);
            $stats[] = [
                'table' => $table,
                'label' => self::TABLE_LABELS[$table] ?? $table,
                'count' => $exists ? DB::table($table)->count() : 0,
                'exists' => $exists,
            ];
        }

        return $stats;
    }

    /**
     * List saved backup files sorted newest first.
     *
     * @return array<int, array{filename: string, format: string, size: int, size_human: string, created_at: int, is_auto: bool}>
     */
    public function listBackups(): array
    {
        $dir = $this->getBackupDirectory();
        $files = glob($dir . '/*.{json,sql}', GLOB_BRACE) ?: [];

        $list = [];
        foreach ($files as $path) {
            if (!is_file($path)) {
                continue;
            }
            $name = basename($path);
            $size = (int) filesize($path);
            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));

            $list[] = [
                'filename' => $name,
                'format' => strtoupper($ext),
                'size' => $size,
                'size_human' => $this->formatBytes($size),
                'created_at' => (int) filemtime($path),
                'is_auto' => str_starts_with($name, 'auto_before_restore_'),
            ];
        }

        usort($list, fn ($a, $b) => $b['created_at'] <=> $a['created_at']);

        return $list;
    }

    /**
     * Validate and return safe full path for a stored backup filename.
     */
    public function resolveBackupPath(string $filename): string
    {
        $safe = basename($filename);
        if (!preg_match('/^[A-Za-z0-9_\-\.]+\.(json|sql)$/i', $safe)) {
            throw new RuntimeException('Nama file backup tidak valid.');
        }

        $full = $this->getBackupDirectory() . DIRECTORY_SEPARATOR . $safe;
        if (!is_file($full)) {
            throw new RuntimeException('File backup tidak ditemukan.');
        }

        return $full;
    }

    /**
     * Create a backup file on disk (JSON or SQL) and return its filename.
     */
    public function createBackupFile(string $format = 'json', string $prefix = 'backup_bk_smkmifda'): string
    {
        $format = strtolower($format) === 'sql' ? 'sql' : 'json';
        $timestamp = date('Y-m-d_His');
        $filename = "{$prefix}_{$timestamp}.{$format}";
        $fullPath = $this->getBackupDirectory() . DIRECTORY_SEPARATOR . $filename;

        $content = $format === 'sql'
            ? $this->buildSqlDump()
            : $this->buildJsonDump();

        if (file_put_contents($fullPath, $content) === false) {
            throw new RuntimeException('Gagal menyimpan file backup ke server.');
        }

        return $filename;
    }

    /**
     * Build a portable JSON backup containing metadata and all whitelisted tables.
     */
    public function buildJsonDump(): string
    {
        $tables = [];
        $counts = [];

        foreach (self::TABLES as $table) {
            if (!Schema::hasTable($table)) {
                continue;
            }
            $rows = DB::table($table)->get()->map(fn ($r) => (array) $r)->all();
            $tables[$table] = $rows;
            $counts[$table] = count($rows);
        }

        $payload = [
            'meta' => [
                'app' => self::APP_IDENTIFIER,
                'format_version' => self::BACKUP_FORMAT_VERSION,
                'driver' => DB::connection()->getDriverName(),
                'exported_at' => now()->toIso8601String(),
                'table_counts' => $counts,
                'total_rows' => array_sum($counts),
            ],
            'tables' => $tables,
        ];

        $json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        if ($json === false) {
            throw new RuntimeException('Gagal mengodekan data backup ke format JSON.');
        }

        return $json;
    }

    /**
     * Build a MySQL/MariaDB compatible SQL data dump (explicit column names).
     * Suitable for downloading and importing directly into phpMyAdmin.
     */
    public function buildSqlDump(): string
    {
        $lines = [];
        $lines[] = '-- ========================================================';
        $lines[] = '-- Backup Database Aplikasi BK & Presensi SMK MIFDA';
        $lines[] = '-- Waktu Backup: ' . now()->translatedFormat('l, d F Y H:i:s');
        $lines[] = '-- Driver Asal : ' . DB::connection()->getDriverName();
        $lines[] = '-- Format      : Data-only SQL (explicit column mapping)';
        $lines[] = '-- ========================================================';
        $lines[] = '';
        $lines[] = 'SET FOREIGN_KEY_CHECKS=0;';
        $lines[] = "SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';";
        $lines[] = 'START TRANSACTION;';
        $lines[] = '';

        foreach (self::TABLES as $table) {
            if (!Schema::hasTable($table)) {
                continue;
            }

            $cols = Schema::getColumnListing($table);
            if (empty($cols)) {
                continue;
            }

            $colList = '`' . implode('`, `', $cols) . '`';
            $rows = DB::table($table)->get();

            $lines[] = "-- --------------------------------------------------------";
            $lines[] = "-- Data tabel `{$table}` ({$rows->count()} baris)";
            $lines[] = "-- --------------------------------------------------------";
            $lines[] = "DELETE FROM `{$table}`;";

            if ($rows->isNotEmpty()) {
                $chunks = $rows->chunk(100);
                foreach ($chunks as $chunk) {
                    $valuesSql = [];
                    foreach ($chunk as $row) {
                        $rowArr = (array) $row;
                        $vals = [];
                        foreach ($cols as $col) {
                            $val = $rowArr[$col] ?? null;
                            if ($val === null) {
                                $vals[] = 'NULL';
                            } elseif (is_bool($val)) {
                                $vals[] = $val ? '1' : '0';
                            } elseif (is_int($val) || is_float($val)) {
                                $vals[] = (string) $val;
                            } else {
                                $escaped = str_replace(
                                    ['\\', "\0", "\n", "\r", "'", "\x1a"],
                                    ['\\\\', '\\0', '\\n', '\\r', "\\'", '\\Z'],
                                    (string) $val
                                );
                                $vals[] = "'{$escaped}'";
                            }
                        }
                        $valuesSql[] = '(' . implode(', ', $vals) . ')';
                    }
                    $lines[] = "INSERT INTO `{$table}` ({$colList}) VALUES\n" . implode(",\n", $valuesSql) . ';';
                }
            }

            $lines[] = '';
        }

        $lines[] = 'SET FOREIGN_KEY_CHECKS=1;';
        $lines[] = 'COMMIT;';
        $lines[] = '';

        return implode("\n", $lines);
    }

    /**
     * Restore application data from a validated JSON backup payload.
     * Automatically saves a pre-restore safety snapshot before modifying any data.
     *
     * @return array{tables_restored: int, total_rows: int, safety_backup: string}
     */
    public function restoreFromJsonString(string $jsonContent): array
    {
        $decoded = json_decode($jsonContent, true);
        if (!is_array($decoded)) {
            throw new RuntimeException('File backup JSON rusak atau tidak dapat dibaca.');
        }

        $meta = $decoded['meta'] ?? null;
        $tablesData = $decoded['tables'] ?? null;

        if (!is_array($meta) || ($meta['app'] ?? null) !== self::APP_IDENTIFIER || !is_array($tablesData)) {
            throw new RuntimeException('Format file backup tidak dikenali sebagai backup resmi aplikasi BK & Presensi SMK MIFDA.');
        }

        // Guard against locking out all users
        if (array_key_exists('users', $tablesData) && (empty($tablesData['users']) || !is_array($tablesData['users']))) {
            throw new RuntimeException('Restore dibatalkan: data tabel users di dalam backup kosong (mencegah terkunci dari sistem).');
        }

        // Create automatic safety backup before wiping data
        $safetyBackup = $this->createBackupFile('json', 'auto_before_restore');

        $driver = DB::connection()->getDriverName();
        $tablesRestored = 0;
        $totalRows = 0;

        try {
            $this->setForeignKeyChecks(false, $driver);

            // Clear tables in reverse order (children before parents)
            $presentTables = [];
            foreach (self::TABLES as $table) {
                if (array_key_exists($table, $tablesData) && is_array($tablesData[$table]) && Schema::hasTable($table)) {
                    $presentTables[] = $table;
                }
            }

            foreach (array_reverse($presentTables) as $table) {
                DB::table($table)->delete();
            }

            // Re-insert rows in parent-first order, filtering to existing columns
            foreach ($presentTables as $table) {
                $validCols = array_flip(Schema::getColumnListing($table));
                $rawRows = $tablesData[$table];
                $prepared = [];

                foreach ($rawRows as $row) {
                    if (!is_array($row)) {
                        continue;
                    }
                    $filtered = array_intersect_key($row, $validCols);
                    if (!empty($filtered)) {
                        $prepared[] = $filtered;
                    }
                }

                if (!empty($prepared)) {
                    foreach (array_chunk($prepared, 100) as $chunk) {
                        DB::table($table)->insert($chunk);
                    }
                    $totalRows += count($prepared);
                }

                $tablesRestored++;
            }

            // Reset MySQL auto-increment counters safely
            if ($driver === 'mysql' || $driver === 'mariadb') {
                foreach ($presentTables as $table) {
                    $maxId = DB::table($table)->max('id');
                    $next = is_numeric($maxId) ? ((int) $maxId + 1) : 1;
                    DB::statement("ALTER TABLE `{$table}` AUTO_INCREMENT = {$next}");
                }
            }
        } catch (\Throwable $e) {
            throw new RuntimeException(
                'Restore gagal: ' . $e->getMessage() . " (Backup otomatis sebelum restore tersimpan sebagai: {$safetyBackup})"
            );
        } finally {
            $this->setForeignKeyChecks(true, $driver);
        }

        return [
            'tables_restored' => $tablesRestored,
            'total_rows' => $totalRows,
            'safety_backup' => $safetyBackup,
        ];
    }

    public function deleteBackup(string $filename): void
    {
        $path = $this->resolveBackupPath($filename);
        if (!@unlink($path)) {
            throw new RuntimeException('Gagal menghapus file backup.');
        }
    }

    protected function setForeignKeyChecks(bool $enabled, string $driver): void
    {
        if ($driver === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = ' . ($enabled ? 'ON' : 'OFF'));
        } elseif ($driver === 'mysql' || $driver === 'mariadb') {
            DB::statement('SET FOREIGN_KEY_CHECKS=' . ($enabled ? '1' : '0'));
        }
    }

    protected function formatBytes(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes . ' B';
        }
        if ($bytes < 1048576) {
            return number_format($bytes / 1024, 1) . ' KB';
        }
        return number_format($bytes / 1048576, 2) . ' MB';
    }
}
