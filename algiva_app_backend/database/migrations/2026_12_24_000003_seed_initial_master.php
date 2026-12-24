<?php

use Database\Seeders\DatabaseSeeder;
use Database\Seeders\MasterSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        (new DatabaseSeeder)->run();
        (new MasterSeeder)->run();
    }

    public function down(): void
    {
        // Preserve assigned permissions and school data.
    }
};
