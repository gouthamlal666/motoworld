<?php

use App\Support\Permissions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60);
            $table->string('slug', 60)->unique();
            $table->string('description')->nullable();
            $table->json('permissions')->nullable();
            $table->boolean('is_system')->default(false); // Owner: cannot be edited or deleted
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('role_id')->nullable()->after('password')->constrained()->restrictOnDelete();
            $table->boolean('is_active')->default(true)->after('role_id');
            $table->foreignId('created_by')->nullable()->after('last_login_at')->constrained('users')->nullOnDelete();
        });

        $now = now();
        $ownerId = DB::table('roles')->insertGetId([
            'name' => 'Owner', 'slug' => 'owner', 'description' => 'Full access to everything, including staff and roles.',
            'permissions' => json_encode([]), 'is_system' => true, 'created_at' => $now, 'updated_at' => $now,
        ]);
        foreach (Permissions::DEFAULT_ROLES as $slug => [$name, $description, $perms]) {
            $perms = $perms === 'all-but-staff' ? array_values(array_diff(Permissions::all(), ['staff.manage'])) : $perms;
            DB::table('roles')->insert([
                'name' => $name, 'slug' => $slug, 'description' => $description,
                'permissions' => json_encode(Permissions::normalise($perms)), 'is_system' => false, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        // Everyone who could sign in before keeps full access.
        DB::table('users')->where('is_admin', true)->update(['role_id' => $ownerId]);

        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('is_admin'));
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->boolean('is_admin')->default(false)->after('password'));
        DB::table('users')->whereNotNull('role_id')->update(['is_admin' => true]);
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('created_by');
            $table->dropConstrainedForeignId('role_id');
            $table->dropColumn('is_active');
        });
        Schema::dropIfExists('roles');
    }
};
