<?php

namespace App\Http\Controllers;

use App\Models\RubrikKriteria;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class RubrikController extends Controller
{
    public function index(): View
    {
        $rubrik = RubrikKriteria::ensureDefaults();

        return view('admin.rubrik', compact('rubrik'));
    }

    public function update(Request $request): RedirectResponse|JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'kriteria' => ['required', 'array', 'min:1'],
            'kriteria.*.id' => ['nullable'],
            'kriteria.*.kriteria_penilaian' => ['required', 'string', 'max:120'],
            'kriteria.*.ringkasan' => ['nullable', 'string', 'max:240'],
            'kriteria.*.deskripsi' => ['nullable', 'string', 'max:400'],
            'kriteria.*.bobot_penilaian' => ['required', 'integer', 'min:1', 'max:100'],
        ], [
            'kriteria.required' => 'Minimal harus ada satu kriteria penilaian.',
            'kriteria.min' => 'Minimal harus ada satu kriteria penilaian.',
            'kriteria.*.kriteria_penilaian.required' => 'Nama kriteria penilaian wajib diisi.',
            'kriteria.*.kriteria_penilaian.max' => 'Nama kriteria penilaian maksimal 120 karakter.',
            'kriteria.*.bobot_penilaian.required' => 'Bobot kriteria wajib diisi.',
            'kriteria.*.bobot_penilaian.integer' => 'Bobot kriteria harus berupa bilangan bulat.',
            'kriteria.*.bobot_penilaian.min' => 'Bobot kriteria minimal 1%.',
            'kriteria.*.bobot_penilaian.max' => 'Bobot kriteria maksimal 100%.',
        ]);

        $validator->after(function ($v) use ($request) {
            $rows = collect($request->input('kriteria', []))->filter(fn ($row) => is_array($row));
            $seen = [];
            $total = 0;

            foreach ($rows->values() as $idx => $row) {
                $name = mb_strtolower(trim((string) ($row['kriteria_penilaian'] ?? '')));
                if ($name !== '') {
                    if (isset($seen[$name])) {
                        $v->errors()->add("kriteria.$idx.kriteria_penilaian", 'Nama kriteria penilaian tidak boleh duplikat.');
                    }
                    $seen[$name] = true;
                }
                $total += (int) ($row['bobot_penilaian'] ?? 0);
            }

            if ($rows->isNotEmpty() && $total !== 100) {
                $v->errors()->add('kriteria', "Total bobot seluruh kriteria harus tepat 100% (saat ini {$total}%).");
            }
        });

        $validated = $validator->validate();

        $saved = DB::transaction(function () use ($validated) {
            $keptIds = [];

            foreach (array_values($validated['kriteria']) as $index => $row) {
                $payload = [
                    'kriteria_penilaian' => trim((string) $row['kriteria_penilaian']),
                    'ringkasan' => filled($row['ringkasan'] ?? null) ? trim((string) $row['ringkasan']) : null,
                    'deskripsi' => filled($row['deskripsi'] ?? null) ? trim((string) $row['deskripsi']) : null,
                    'bobot_penilaian' => (int) $row['bobot_penilaian'],
                    'urutan' => $index + 1,
                ];

                $rawId = (string) ($row['id'] ?? '');
                $existing = ctype_digit($rawId) ? RubrikKriteria::find((int) $rawId) : null;

                if ($existing) {
                    $existing->update($payload);
                    $keptIds[] = $existing->id;
                } else {
                    $keptIds[] = RubrikKriteria::create($payload)->id;
                }
            }

            RubrikKriteria::whereNotIn('id', $keptIds)->delete();

            return RubrikKriteria::orderBy('urutan')->orderBy('id')->get();
        });

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Rubrik penilaian berhasil disimpan.',
                'data' => $saved,
            ]);
        }

        return redirect()
            ->route('admin.rubrik')
            ->with('success', 'Rubrik penilaian berhasil disimpan.');
    }
}
