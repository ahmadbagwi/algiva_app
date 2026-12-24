<?php

namespace App\Http\Controllers\Psb;

use App\Documents\PrivateFiles;
use App\Psb\Conversion;
use App\Psb\Document;
use App\Psb\Entry;
use App\Psb\Fields;
use App\Psb\Invoice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class EntryController
{
    public function index(Request $request, string $scope, string $list)
    {
        $staff = $scope === 'admin';
        if ($staff) {
            Gate::authorize('psb.review');
        } else {
            abort_unless($request->user()->hasRole('Orangtua'), 403);
        }
        $filters = $request->validate(['q' => 'nullable|string|max:100', 'period' => 'nullable|uuid', 'version' => 'nullable|uuid', 'payment' => 'nullable|string', 'form' => 'nullable|string', 'selection' => 'nullable|string', 'page' => 'integer|min:1']);
        $invoices = $list === 'invoices';
        $query = $invoices ? Invoice::with(['purchase.items', 'purchase.period', 'purchase.user:id,name,email', 'attempts', 'events']) : Entry::with(['version', 'item.purchase.period', 'user:id,name,email', 'events']);
        if (! $staff || $request->user()->can('psb.documents')) {
            if (! $invoices) {
                $query->with('documents');
            }
        }
        $order = $invoices ? 'purchase' : 'item.purchase';
        if (! $staff) {
            $query->whereHas($order, fn ($q) => $q->whereUserId($request->user()->id));
        }
        if ($period = $filters['period'] ?? null) {
            $query->whereHas($order, fn ($q) => $q->wherePeriodId($period));
        }
        if ($version = $filters['version'] ?? null) {
            $invoices ? $query->whereHas('purchase.items', fn ($q) => $q->whereVersionId($version)) : $query->whereVersionId($version);
        }
        if ($status = $filters['payment'] ?? null) {
            $invoices ? $query->whereStatus($status) : $query->whereHas('item.purchase.invoice', fn ($q) => $q->whereStatus($status));
        }
        if (! $invoices) {
            if ($status = $filters['form'] ?? null) {
                $query->whereStatus($status);
            }
            if ($status = $filters['selection'] ?? null) {
                $query->whereSelection($status);
            }
        }
        if ($term = $filters['q'] ?? null) {
            $query->where(function ($q) use ($term, $order, $invoices) {
                $q->whereHas($order.'.user', fn ($u) => $u->whereLike('name', "%$term%")->orWhereLike('email', "%$term%"));
                if (! $invoices) {
                    $q->orWhereLike('answers->full_name', "%$term%");
                }
                if (Str::isUuid($term)) {
                    $q->orWhere('id', $term);
                }
            });
        }

        return $query->orderByDesc('id')->paginate(10);
    }

    private function editable(string $id): Entry
    {
        $entry = Entry::lockForUpdate()->findOrFail($id);
        Gate::authorize('fill', $entry);
        abort_if($entry->status !== 'draft' || $entry->item->purchase->period->deadline->isPast(), 409, 'Formulir sudah dikunci atau melewati batas waktu.');

        return $entry;
    }

    public function save(Request $request, string $id)
    {
        return DB::transaction(function () use ($id, $request) {
            $entry = $this->editable($id);
            $data = $request->validate(['answers' => 'present|array', 'final' => 'required|boolean']);
            $entry->answers = Fields::answers($entry, $data['answers'], $data['final']);
            $entry->saved_at = now();
            if ($data['final']) {
                $entry->submitted_at = now();
                $entry->status = 'submitted';
                $entry->events()->create(['kind' => 'form', 'state' => 'submitted', 'actor_id' => $request->user()->id]);
            }
            $entry->save();

            return $entry;
        });
    }

    public function review(Request $request, string $id, Conversion $conversion)
    {
        Gate::authorize('psb.review');
        $data = $request->validate(['verification' => 'required_without:selection|in:verified,rejected', 'selection' => 'required_without:verification|in:passed,failed', 'note' => 'nullable|string|max:2000', 'student_code' => 'nullable|string|max:255']);

        return DB::transaction(function () use ($id, $data, $conversion, $request) {
            $entry = Entry::lockForUpdate()->findOrFail($id);
            abort_unless($entry->status === 'submitted', 409);
            if (isset($data['selection'])) {
                Gate::authorize('psb.decide');
                if ($entry->selection === $data['selection']) {
                    return $entry;
                }
                abort_unless($entry->selection === 'undecided' && $entry->verification === 'verified', 409, 'Verifikasi terlebih dahulu.');
                if ($data['selection'] === 'passed') {
                    $conversion->admit($entry, $data['student_code'] ?? null);
                }
                $kind = 'selection';
            } else {
                abort_unless($entry->selection === 'undecided', 409);
                $kind = 'verification';
            }
            $entry->$kind = $data[$kind];
            $entry->note = $data['note'] ?? null;
            $entry->save();
            $entry->events()->create(['actor_id' => $request->user()->id, 'kind' => $kind, 'state' => $entry->$kind, 'note' => $entry->note]);

            return $entry;
        });
    }

    public function upload(Request $request, string $id, PrivateFiles $files)
    {
        $stored = null;
        try {
            return DB::transaction(function () use ($request, $id, $files, &$stored) {
                $entry = $this->editable($id);
                $key = $request->validate(['field' => 'required|string', 'replace' => 'nullable|uuid:7'])['field'];
                $field = collect($entry->version->fields)->firstWhere('key', $key);
                abort_unless($field && $field['active'] && in_array($field['type'], ['file', 'image']), 422);
                $old = $request->filled('replace') ? $entry->documents()->whereField($key)->findOrFail($request->replace) : null;
                abort_if(! $old && $entry->documents()->whereField($key)->count() >= $field['max_files'], 422, 'Jumlah berkas sudah mencapai batas.');
                $ext = implode(',', $field['extensions']);
                $request->validate(['file' => ['required', 'file', 'max:'.$field['max_kb'], 'mimes:'.$ext, 'extensions:'.$ext]]);
                $stored = $files->store($request->file('file'), 'psb');
                if ($old) {
                    $old->delete();
                    DB::afterCommit(fn () => $files->remove($old->path));
                }

                return $entry->documents()->create($stored + ['user_id' => $request->user()->id, 'source' => 'psb', 'field' => $key]);
            });
        } catch (\Throwable $e) {
            if ($stored) {
                $files->remove($stored['path']);
            }
            throw $e;
        }
    }

    public function remove(string $id, string $file, PrivateFiles $files)
    {
        DB::transaction(function () use ($id, $file, $files) {
            $document = $this->editable($id)->documents()->findOrFail($file);
            $document->delete();
            DB::afterCommit(fn () => $files->remove($document->path));
        });

        return response()->noContent();
    }

    public function download(Request $request, Document $document, PrivateFiles $files)
    {
        Gate::authorize('document',$document->entry);

        return $files->read($document->path,$document->original,$request->boolean('preview'));
    }
}
