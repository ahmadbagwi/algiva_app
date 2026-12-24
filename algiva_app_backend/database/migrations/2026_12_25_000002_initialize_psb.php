<?php

use App\Psb\Template;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        $admin = Role::findByName('Superadmin', 'web');
        foreach (['configure', 'review', 'decide', 'documents'] as $action) {
            $admin->givePermissionTo(Permission::findOrCreate('psb.'.$action, 'web'));
        }
        foreach (['PSB TK', 'PSB SD'] as $name) {
            $fields = [];
            foreach (['full_name' => ['Nama lengkap', 'text'], 'birth_date' => ['Tanggal lahir', 'date'], 'gender' => ['Jenis kelamin', 'radio'], 'address' => ['Alamat', 'textarea'], 'guardian_name' => ['Nama wali', 'text'], 'guardian_phone' => ['Telepon wali', 'text'], 'photo' => ['Pas foto', 'image'], 'certificate' => ['Akta kelahiran', 'file']] as $key => [$label,$type]) {
                $fields[] = compact('key', 'label', 'type') + ['active' => true, 'required' => ! in_array($type, ['file', 'image']), 'options' => $type === 'radio' ? ['Laki-laki', 'Perempuan'] : [], 'extensions' => $type === 'image' ? ['jpg', 'png'] : ['pdf', 'jpg', 'png'], 'max_kb' => 1024, 'max_files' => 1];
            }
            Template::create(['name' => $name, 'draft' => $fields]);
        }
    }

    public function down(): void {}
};
