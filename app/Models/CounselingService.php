<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class CounselingService extends Model
{
    protected $table = 'counseling_services';

    protected $fillable = [
        'service_type',
        'service_date',
        'class_id',
        'field',
        'topic',
        'description',
        'result',
        'notes',
        'status',
        'counselor_id',
    ];

    protected function casts(): array
    {
        return [
            'service_date' => 'date',
        ];
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function counselor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'counselor_id');
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'counseling_service_students', 'counseling_service_id', 'student_id')
            ->withTimestamps();
    }

    public function getServiceTypeLabelAttribute(): string
    {
        return match ($this->service_type) {
            'klasikal' => 'Layanan Klasikal',
            'individu' => 'Layanan Individu',
            'kelompok' => 'Layanan Kelompok',
            default => ucfirst($this->service_type),
        };
    }

    public function getMemberSummaryAttribute(): string
    {
        if ($this->service_type === 'klasikal') {
            $className = $this->schoolClass?->name ?? '-';
            $count = $this->schoolClass?->students_count ?? $this->schoolClass?->students()->where('status', 'aktif')->count() ?? 0;
            return "Kelas {$className} ({$count} murid)";
        }

        $names = $this->students->pluck('name');
        if ($names->isEmpty()) {
            return '-';
        }

        if ($this->service_type === 'individu') {
            return $names->first();
        }

        if ($names->count() <= 2) {
            return $names->implode(', ');
        }

        return $names->take(2)->implode(', ') . ' +' . ($names->count() - 2) . ' lainnya (' . $names->count() . ' murid)';
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'terjadwal' => 'Terjadwal',
            'tindak_lanjut' => 'Perlu Tindak Lanjut',
            default => 'Selesai',
        };
    }
}
