<?php

namespace App\Psb;

use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class Fields
{
    private const CORE = ['full_name' => 'text', 'birth_date' => 'date', 'address' => 'textarea'];

    public static function definition(array $input): array
    {
        $data = validator($input, [
            'name' => 'required|string|max:100', 'draft' => 'required|array|list|max:150',
            'draft.*' => 'array:key,label,type,active,required,placeholder,description,options,extensions,max_files,max_kb,min,max',
            'draft.*.key' => ['required', 'distinct', 'regex:/^[a-z][a-z0-9_]{0,49}$/', 'not_in:constructor,prototype'],
            'draft.*.label' => 'required|string|max:150',
            'draft.*.type' => 'required|in:text,textarea,number,date,email,select,radio,checkbox,file,image',
            'draft.*.active' => 'required|boolean', 'draft.*.required' => 'required|boolean',
            'draft.*.placeholder' => 'nullable|string|max:200', 'draft.*.description' => 'nullable|string|max:1000',
            'draft.*.options' => 'array|list|max:100', 'draft.*.options.*' => 'required|string|max:200',
            'draft.*.extensions' => 'array|list', 'draft.*.extensions.*' => 'in:jpg,jpeg,png,pdf',
            'draft.*.max_files' => 'integer|min:1|max:10', 'draft.*.max_kb' => 'integer|min:1|max:10240',
            'draft.*.min' => 'nullable|integer|between:-1000000,1000000', 'draft.*.max' => 'nullable|integer|between:-1000000,1000000',
        ])->validate();
        $fields = collect($data['draft'])->keyBy('key');
        foreach (self::CORE as $key => $type) {
            $f = $fields->get($key);
            abort_unless($f && $f['type'] === $type && $f['required'] && $f['active'], 422, "Field inti $key harus aktif, wajib dan bertipe $type.");
        }
        foreach ($fields as $f) {
            $type = $f['type'];
            if (in_array($type, ['select', 'radio', 'checkbox'])) {
                abort_if(empty($f['options']) || count(array_unique($f['options'])) !== count($f['options']), 422, 'Pilihan harus diisi dan unik.');
            }
            if (in_array($type, ['file', 'image'])) {
                abort_if(empty($f['extensions']) || empty($f['max_files']) || empty($f['max_kb']) || ($type === 'image' && in_array('pdf', $f['extensions'])), 422, 'Periksa batas dokumen dan ekstensi.');
            }
            abort_if(isset($f['min'],$f['max']) && $f['min'] > $f['max'], 422, 'Minimum melebihi maksimum.');
        }

        return $data;
    }

    public static function answers(Entry $entry, array $answers, bool $final): array
    {
        $rules = [];
        foreach ($entry->version->fields as $field) {
            if (! $field['active']) {
                continue;
            }
            $key = $field['key'];
            $type = $field['type'];
            if (($answers[$key] ?? null) === '') {
                $answers[$key] = null;
            }
            $mandatory = $final && $field['required'];
            if (in_array($type, ['file', 'image'])) {
                if ($mandatory && ! $entry->documents()->where('field', $key)->exists()) {
                    throw ValidationException::withMessages([$key => 'Unggah '.$field['label'].'.']);
                }

                continue;
            }
            $rules[$key] = [$mandatory ? 'required' : 'nullable', match ($type) {
                'number' => 'numeric','date' => 'date_format:Y-m-d','email' => 'email','checkbox' => 'array',default => 'string'
            }];
            if ($type === 'checkbox') {
                $rules[$key][] = 'list';
                $rules[$key.'.*'] = ['string', 'distinct', Rule::in($field['options'])];
            } elseif (in_array($type, ['select', 'radio'])) {
                $rules[$key][] = Rule::in($field['options']);
            } elseif (in_array($type, ['text', 'textarea', 'number'])) {
                foreach (['min', 'max'] as $bound) {
                    if (isset($field[$bound])) {
                        $rules[$key][] = $bound.':'.$field[$bound];
                    }
                }
                if ($type !== 'number') {
                    $rules[$key][] = 'max:10000';
                }
            }
        }
        $rules['full_name'][] = 'max:255';
        $rules['birth_date'][] = 'before_or_equal:'.now('Asia/Jakarta')->toDateString();

        return validator($answers,$rules)->validate();
    }
}
