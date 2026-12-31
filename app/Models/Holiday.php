<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

class Holiday extends Model
{
    protected $table = 'holidays';

    protected $fillable = [
        'date',
        'name',
        'type',
        'description',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getTypeLabelAttribute(): string
    {
        return match ($this->type) {
            'nasional' => 'Libur Nasional',
            'cuti_bersama' => 'Cuti Bersama',
            'semester' => 'Libur Semester',
            default => 'Libur Sekolah',
        };
    }

    public static function findByDate(string|Carbon $date): ?self
    {
        if (!Schema::hasTable('holidays')) {
            return null;
        }

        $dateStr = $date instanceof Carbon ? $date->format('Y-m-d') : Carbon::parse($date)->format('Y-m-d');

        return static::whereDate('date', $dateStr)->first();
    }

    /**
     * Returns holidays in a given month/year keyed by day integer (1..31).
     *
     * @return array<int, Holiday>
     */
    public static function getMonthMap(int $month, int $year): array
    {
        if (!Schema::hasTable('holidays')) {
            return [];
        }

        $records = static::whereMonth('date', $month)
            ->whereYear('date', $year)
            ->orderBy('date')
            ->get();

        $map = [];
        foreach ($records as $holiday) {
            $day = (int) Carbon::parse($holiday->date)->day;
            $map[$day] = $holiday;
        }

        return $map;
    }

    /**
     * Calculate effective school days in a month excluding Sundays and registered holidays.
     */
    public static function countEffectiveDays(int $month, int $year): int
    {
        $daysInMonth = Carbon::createFromDate($year, $month, 1)->daysInMonth;
        $holidays = static::getMonthMap($month, $year);

        $effective = 0;
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $dateObj = Carbon::createFromDate($year, $month, $d);
            if ($dateObj->isSunday()) {
                continue;
            }
            if (isset($holidays[$d])) {
                continue;
            }
            $effective++;
        }

        return $effective;
    }
}
