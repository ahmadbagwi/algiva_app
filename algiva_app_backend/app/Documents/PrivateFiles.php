<?php

namespace App\Documents;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PrivateFiles
{
    public function store(UploadedFile $file, string $folder): array
    {
        $name = (string) Str::uuid7().'.'.$file->extension();
        $path = $file->storeAs($folder, $name, 'local');
        abort_unless($path, 503, 'Penyimpanan dokumen gagal.');

        return ['original' => mb_substr(basename($file->getClientOriginalName()), 0, 240), 'path' => $path, 'size' => $file->getSize(), 'mime' => $file->getMimeType()];
    }

    public function remove(string $path): void
    {
        Storage::disk('local')->delete($path);
    }

    public function read(string $path, string $name, bool $preview)
    {
        $disk = Storage::disk('local');
        abort_unless($disk->exists($path), 404);

        return $disk->response($path, $name, ['X-Content-Type-Options' => 'nosniff', 'Content-Security-Policy' => "sandbox; default-src 'none'"], $preview ? 'inline' : 'attachment');
    }
}
