<?php

namespace App\Http\Controllers;

use App\Models\Holiday;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class HolidayController extends Controller
{
    public const TYPES = [
        'nasional' => 'Libur Nasional',
        'sekolah' => 'Libur Sekolah',
        'cuti_bersama' => 'Cuti Bersama',
        'semester' => 'Libur Semester',
    ];

    public function index(Request $request)
    {
        $year = (int) $request->input('year', Carbon::now()->year);
        $type = $request->input('type');

        $query = Holiday::with('creator')
            ->whereYear('date', $year)
            ->orderBy('date');

        if ($type && array_key_exists($type, self::TYPES)) {
            $query->where('type', $type);
        }

        $holidays = $query->get();
        $types = self::TYPES;

        $counts = [
            'all' => Holiday::whereYear('date', $year)->count(),
            'nasional' => Holiday::whereYear('date', $year)->where('type', 'nasional')->count(),
            'sekolah' => Holiday::whereYear('date', $year)->where('type', 'sekolah')->count(),
            'cuti_bersama' => Holiday::whereYear('date', $year)->where('type', 'cuti_bersama')->count(),
            'semester' => Holiday::whereYear('date', $year)->where('type', 'semester')->count(),
        ];

        $availableYears = range(Carbon::now()->year - 1, Carbon::now()->year + 2);

        return view('master.holidays.index', compact('holidays', 'year', 'type', 'types', 'counts', 'availableYears'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:date',
            'name' => 'required|string|max:255',
            'type' => 'required|in:nasional,sekolah,cuti_bersama,semester',
            'description' => 'nullable|string|max:1000',
        ], [
            'end_date.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
        ]);

        $start = Carbon::parse($validated['date'])->startOfDay();
        $end = !empty($validated['end_date'])
            ? Carbon::parse($validated['end_date'])->startOfDay()
            : $start->copy();

        if ($start->diffInDays($end) > 90) {
            return back()
                ->withInput()
                ->with('error', 'Rentang hari libur maksimal 90 hari dalam satu kali input.');
        }

        $userId = Auth::id();
        $savedCount = 0;

        $cursor = $start->copy();
        while ($cursor->lte($end)) {
            $dateStr = $cursor->format('Y-m-d');
            $existing = Holiday::whereDate('date', $dateStr)->first();

            if ($existing) {
                $existing->update([
                    'name' => $validated['name'],
                    'type' => $validated['type'],
                    'description' => $validated['description'] ?? null,
                    'created_by' => $userId,
                ]);
            } else {
                Holiday::create([
                    'date' => $dateStr,
                    'name' => $validated['name'],
                    'type' => $validated['type'],
                    'description' => $validated['description'] ?? null,
                    'created_by' => $userId,
                ]);
            }

            $savedCount++;
            $cursor->addDay();
        }

        $targetYear = $start->year;
        $msg = $savedCount > 1
            ? "{$savedCount} hari libur '{$validated['name']}' ({$start->translatedFormat('d M Y')} - {$end->translatedFormat('d M Y')}) berhasil disimpan!"
            : "Hari libur '{$validated['name']}' tanggal {$start->translatedFormat('l, d F Y')} berhasil disimpan!";

        return redirect()->route('master.holidays', ['year' => $targetYear])->with('success', $msg);
    }

    public function update(Request $request, $id)
    {
        $holiday = Holiday::findOrFail($id);

        $validated = $request->validate([
            'date' => 'required|date',
            'name' => 'required|string|max:255',
            'type' => 'required|in:nasional,sekolah,cuti_bersama,semester',
            'description' => 'nullable|string|max:1000',
        ]);

        $dateStr = Carbon::parse($validated['date'])->format('Y-m-d');
        $duplicate = Holiday::whereDate('date', $dateStr)
            ->where('id', '!=', $holiday->id)
            ->first();

        if ($duplicate) {
            return back()->with('error', "Tanggal {$dateStr} sudah terdaftar sebagai hari libur '{$duplicate->name}'.");
        }

        $holiday->update([
            'date' => $dateStr,
            'name' => $validated['name'],
            'type' => $validated['type'],
            'description' => $validated['description'] ?? null,
        ]);

        return back()->with('success', "Data hari libur '{$holiday->name}' berhasil diperbarui.");
    }

    public function destroy($id)
    {
        $holiday = Holiday::findOrFail($id);
        $name = $holiday->name;
        $holiday->delete();

        return back()->with('success', "Hari libur '{$name}' berhasil dihapus.");
    }
}
