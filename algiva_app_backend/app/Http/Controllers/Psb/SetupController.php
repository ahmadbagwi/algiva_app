<?php

namespace App\Http\Controllers\Psb;

use App\Models\AcademicYear;
use App\Models\Grade;
use App\Models\School;
use App\Psb\Fields;
use App\Psb\Offer;
use App\Psb\Period;
use App\Psb\Template;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class SetupController
{
    public function catalog(): array
    {
        return ['school' => School::first(), 'periods' => Period::with(['year', 'offers' => fn ($q) => $q->where('active', true)->with(['grade', 'version:id,name,number'])])->where('active', true)->orderBy('opens_at')->get()->map(fn ($p) => $p->toArray() + ['open' => $p->open()])];
    }

    public function index(): array
    {
        return ['years' => AcademicYear::all(), 'grades' => Grade::with('stage')->get(), 'periods' => Period::with('offers')->get(), 'templates' => Template::with('versions')->get()];
    }

    public function write(Request $request, string $kind, ?string $id = null)
    {
        $model = match ($kind) {
            'periods' => Period::class,'templates' => Template::class,'offers' => Offer::class,default => abort(404)
        };
        try {
            return DB::transaction(function () use ($request, $model, $id) {
                $row = $id ? $model::lockForUpdate()->findOrFail($id) : new $model;
                if ($request->isMethod('delete')) {
                    $row->delete();

                    return response()->noContent();
                }
                if ($row instanceof Period) {
                    $data = $request->validate(['name' => 'required|string|max:120', 'year_id' => 'bail|required|uuid:7|exists:academic_years,id', 'active' => 'required|boolean', 'opens_at' => 'required|date_format:Y-m-d\TH:i', 'closes_at' => 'required|date_format:Y-m-d\TH:i|after:opens_at', 'deadline' => 'required|date_format:Y-m-d\TH:i|after_or_equal:closes_at']);
                    foreach (['opens_at', 'closes_at', 'deadline'] as $key) {
                        $data[$key] = Carbon::parse($data[$key], 'Asia/Jakarta')->utc();
                    }
                    abort_if($id && $row->year_id !== $data['year_id'] && $row->purchases()->exists(), 422, 'Tahun ajaran sudah digunakan.');
                } elseif ($row instanceof Template) {
                    $data = Fields::definition($request->all());
                } else {
                    $data = $request->validate(['period_id' => 'bail|required|uuid:7|exists:psb_periods,id', 'version_id' => 'bail|required|uuid:7|exists:psb_versions,id', 'grade_id' => 'bail|required|uuid:7|exists:grades,id', 'price' => 'required|integer|between:1,999999999', 'active' => 'required|boolean']);
                    abort_if($id && $row->items()->exists() && array_intersect_key(array_diff_assoc($data, $row->toArray()), array_flip(['period_id', 'version_id', 'grade_id'])), 422, 'Buat penawaran baru untuk mengganti versi, periode, atau tingkat.');
                }
                $row->fill($data)->save();
                if ($row instanceof Template && $request->boolean('publish')) {
                    $row->versions()->create(['number' => $row->versions()->count() + 1, 'name' => $row->name, 'fields' => $row->draft]);
                }

                return $row;
            });
        } catch (QueryException $e) {
            if (in_array($e->getCode(), ['23505', '23503', '23000'])) {
                abort(422, 'Data digunakan atau duplikat.');
            }
            throw $e;
        }
    }
}
