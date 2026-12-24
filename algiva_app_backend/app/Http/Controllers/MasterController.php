<?php

namespace App\Http\Controllers;

use App\Master\Catalog;
use App\Master\MasterRules;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class MasterController extends Controller
{
    private function authorizeResource(string $resource): bool
    {
        Gate::authorize('manage', [Catalog::class, $resource]);

        return Gate::allows('administer', User::class);
    }

    private function search(Builder $query, Model $model, string $term): void
    {
        $query->where(function ($group) use ($model, $term) {
            foreach (Catalog::fields($model, false) as $field) {
                if (in_array($field, ['name', 'code', 'relationship', 'phone', 'address'])) {
                    $group->orWhereLike($field, '%'.$term.'%');
                } elseif (isset(Catalog::REFERENCES[$field])) {
                    $group->orWhereHas(substr($field, 0, -3), function ($q) use ($term) {
                        $this->search($q, $q->getModel(), $term);
                    });
                }
            }
        });
    }

    public function index(Request $request, string $resource): array
    {
        $admin = $this->authorizeResource($resource);
        $model = Catalog::model($resource);
        $query = $model->newQuery()->with(Catalog::includes($model, $admin));
        $fields = Catalog::fields($model, $admin);
        $rules = ['q' => 'nullable|string|max:100', 'page' => 'integer|min:1', 'is_teacher' => 'boolean'];
        foreach (array_intersect($fields, array_keys(Catalog::REFERENCES)) as $field) {
            $rules[$field] = 'nullable|uuid';
        }
        if (in_array($resource, ['placements', 'teachings', 'supervisions'], true)) {
            $rules['archived'] = 'boolean';
        }
        $filters = $request->validate($rules);
        if ($filters['archived'] ?? false) {
            $query->onlyTrashed();
        }
        foreach (array_intersect_key($filters, array_flip($fields)) as $key => $value) {
            if ($value !== null) {
                $query->where($key, $value);
            }
        }
        if (($filters['q'] ?? '') !== '') {
            $this->search($query, $model, $filters['q']);
        }
        if (in_array('starts_on', $fields)) {
            $query->orderByDesc('starts_on');
        }

        return $query->orderByDesc('id')->paginate(15)->through(fn ($row) => Catalog::present($row, $admin))->toArray();
    }

    public function show(string $resource, string $id): array
    {
        $admin = $this->authorizeResource($resource);

        return Catalog::present(Catalog::model($resource)->newQuery()->findOrFail($id), $admin);
    }

    public function write(Request $request, MasterRules $rules, string $resource, ?string $id = null)
    {
        $admin = $this->authorizeResource($resource);
        try {
            return DB::transaction(function () use ($resource, $id, $request, $rules, $admin) {
                $row = Catalog::model($resource);
                if ($id) {
                    $row = $row->newQuery()->lockForUpdate()->findOrFail($id);
                }
                if ($request->isMethod('delete')) {
                    $row->delete();

                    return response()->noContent();
                }
                $row->fill($rules->validate($request, $row, $admin));
                $rules->check($row);
                $row->save();

                return response()->json(Catalog::present($row->refresh(), $admin), $id ? 200 : 201);
            }, 3);
        } catch (QueryException $e) {
            if (in_array((string) $e->getCode(), ['23505', '23503', '23000'], true)) {
                throw ValidationException::withMessages(['record' => 'Data sudah ada atau masih digunakan. Periksa relasi dan riwayat.']);
            }
            throw $e;
        }
    }
}
