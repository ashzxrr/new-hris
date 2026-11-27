<?php

namespace App\Http\Controllers;

use App\Models\KpiPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KpiPeriodController extends Controller
{
    public function index()
    {
        $periodes = KpiPeriod::query()
            ->withCount('assessments')
            ->orderByDesc('tanggal_mulai')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('kpi.periode.index', [
            'title' => 'Periode KPI',
            'periodes' => $periodes,
        ]);
    }

    public function create()
    {
        return view('kpi.periode.form', [
            'title' => 'Tambah Periode KPI',
            'periode' => null,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $this->validatePeriode($request);
        $validated['status'] = 'draft';

        KpiPeriod::query()->create($validated);

        return redirect()->route('kpi.periode.index')->with('success', 'Periode KPI berhasil ditambahkan.');
    }

    public function edit(KpiPeriod $period)
    {
        return view('kpi.periode.form', [
            'title' => 'Ubah Periode KPI',
            'periode' => $period,
        ]);
    }

    public function update(Request $request, KpiPeriod $period)
    {
        $period->update($this->validatePeriode($request));

        return redirect()->route('kpi.periode.index')->with('success', 'Periode KPI berhasil diperbarui.');
    }

    public function toggle(KpiPeriod $period)
    {
        $hasil = DB::transaction(function () use ($period): string {
            KpiPeriod::query()->orderBy('id')->lockForUpdate()->get(['id']);

            $lockedPeriod = KpiPeriod::query()->lockForUpdate()->findOrFail($period->getKey());
            if ($lockedPeriod->status === 'open') {
                $lockedPeriod->update(['status' => 'closed']);

                return 'closed';
            }

            $periodeTerbukaLain = KpiPeriod::query()
                ->where('status', 'open')
                ->where('id', '<>', $lockedPeriod->getKey())
                ->exists();

            if ($periodeTerbukaLain) {
                return 'blocked';
            }

            $lockedPeriod->update(['status' => 'open']);

            return 'opened';
        });

        if ($hasil === 'closed') {
            return redirect()->route('kpi.periode.index')->with('success', 'Periode KPI berhasil ditutup.');
        }

        if ($hasil === 'blocked') {
            return back()->with('error', 'Tidak dapat membuka periode: masih ada periode lain yang berstatus terbuka.');
        }

        return redirect()->route('kpi.periode.index')->with('success', 'Periode KPI berhasil dibuka.');
    }

    public function destroy(KpiPeriod $period)
    {
        $deleted = DB::transaction(function () use ($period): bool {
            $lockedPeriod = KpiPeriod::query()->lockForUpdate()->findOrFail($period->getKey());
            if ($lockedPeriod->assessments()->exists()) {
                return false;
            }

            $lockedPeriod->delete();

            return true;
        });

        if (! $deleted) {
            return back()->with('error', 'Periode tidak dapat dihapus karena sudah memiliki penilaian.');
        }

        return redirect()->route('kpi.periode.index')->with('success', 'Periode KPI berhasil dihapus.');
    }

    private function validatePeriode(Request $request): array
    {
        return $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
        ], [
            'nama.required' => 'Nama periode wajib diisi.',
            'nama.string' => 'Nama periode harus berupa teks.',
            'nama.max' => 'Nama periode maksimal 100 karakter.',
            'tanggal_mulai.required' => 'Tanggal mulai wajib diisi.',
            'tanggal_mulai.date' => 'Tanggal mulai harus berupa tanggal yang valid.',
            'tanggal_selesai.required' => 'Tanggal selesai wajib diisi.',
            'tanggal_selesai.date' => 'Tanggal selesai harus berupa tanggal yang valid.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai harus sama dengan atau setelah tanggal mulai.',
        ]);
    }
}
