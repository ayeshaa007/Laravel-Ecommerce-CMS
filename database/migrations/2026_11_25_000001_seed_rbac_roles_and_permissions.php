<?php

use Illuminate\Database\Migrations\Migration;

/**
 * Intentionally empty. Role/permission seeding lives in
 * Database\Seeders\RbacSeeder because it must run after spatie's tables
 * exist, and migration ordering against a vendor-published migration
 * cannot be guaranteed. Safe to delete this file.
 */
return new class extends Migration
{
    public function up(): void
    {
    }

    public function down(): void
    {
    }
};
