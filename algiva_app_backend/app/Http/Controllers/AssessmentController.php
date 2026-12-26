<?php

namespace App\Http\Controllers;

use App\Assessment\Definition;
use App\Assessment\Template;
use App\Assessment\Version;
use App\Models\Grade;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AssessmentController extends Controller
{
    public function index(): array
    {
        return ['templates' => Template::with(['versions' => fn ($q) => $q->orderByDesc('number')->select('id', 'template_id', 'number', 'status', 'name', 'target', 'grade_label')])->orderBy('code')->get(),
            'grades' => Grade::with('stage')->orderBy('name')->get(),
            'defaults' => ['student' => Definition::defaults('student'), 'staff' => Definition::defaults('staff')],
            'choices' => Definition::CHOICES, 'stars' => Definition::STARS];
    }

    public function show(Version $version): Version
    {
        abort_unless($version->template()->exists(), 404);

        return $version->load('sections.indicators.options', 'template');
    }

    public function create(Request $request, Definition $definition): Version
    {
        $request->merge(['code' => strtoupper($request->string('code')->trim()->toString())]);
        $request->validate(['code' => ['required', 'string', 'max:80', 'regex:/^[A-Z0-9][A-Z0-9_-]*$/', 'unique:assessment_templates,code']]);
        $data = $definition->validate($request->all());

        return DB::transaction(function () use ($request, $definition, $data) {
            $template = Template::create(['code' => $request->code]);
            $version = $template->versions()->make(['number' => 1]);
            $definition->write($version, $data);

            return $this->show($version->refresh());
        });
    }

    public function change(Request $request, Version $version, string $action, Definition $definition): mixed
    {
        return DB::transaction(function () use ($request, $version, $action, $definition) {
            $template = Template::lockForUpdate()->findOrFail($version->template_id);
            $version = $template->versions()->lockForUpdate()->findOrFail($version->id);
            abort_unless($version->revision === $request->integer('revision'), 409, 'Versi telah berubah. Muat ulang.');
            if ($action === 'toggle') {
                $template->update(['active' => ! $template->active]);

                return $template;
            }
            if ($action === 'copy') {
                abort_if($template->versions()->whereStatus('draft')->exists(), 409, 'Masih ada draf.');
                $data = $this->show($version)->toArray();
                $version = $template->versions()->make(['number' => $template->versions()->max('number') + 1]);
                $definition->write($version, $data);

                return $this->show($version->refresh());
            }
            if ($action === 'archive') {
                abort_unless($version->status === 'published', 409, 'Hanya versi terbit yang dapat diarsipkan.');
                $version->status = 'archived';
            } else {
                abort_unless($version->status === 'draft', 409, 'Hanya draf yang dapat diubah.');
                if ($action === 'discard') {
                    if ($template->versions()->count() === 1) {
                        $template->delete();
                    } else {
                        $version->sections()->delete();
                        $version->delete();
                    }

                    return response()->noContent();
                }
                if ($action === 'save') {
                    $definition->write($version, $definition->validate($request->all()));
                } elseif ($action === 'publish') {
                    $snapshot = $definition->validate($this->show($version)->toArray(), true);
                    $version->grade_label = $snapshot['grade_label'];
                    $template->versions()->whereStatus('published')->update(['status' => 'archived', 'revision' => DB::raw('revision + 1')]);
                    $version->status = 'published';
                }
            }
            $version->revision++;
            $version->save();

            return $this->show($version->refresh());
        });
    }
}
