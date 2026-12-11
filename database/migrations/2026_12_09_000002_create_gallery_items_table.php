<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gallery_items', function (Blueprint $table) {
            $table->id();
            $table->string('type', 10)->index();                 // image | video
            $table->string('title', 150)->nullable();
            $table->string('caption', 500)->nullable();
            $table->string('category', 60)->nullable()->index();
            $table->string('path')->nullable();                  // image (webp) or uploaded video file; may be an absolute URL
            $table->string('thumb_path')->nullable();            // small webp for the grid
            $table->string('poster_path')->nullable();           // optional cover image for videos
            $table->string('video_url')->nullable();             // YouTube / Vimeo link
            $table->unsignedSmallInteger('width')->nullable();
            $table->unsignedSmallInteger('height')->nullable();
            $table->foreignId('car_id')->nullable()->constrained()->nullOnDelete(); // e.g. a handover photo links to the car
            $table->unsignedInteger('sort_order')->default(0)->index();
            $table->boolean('is_published')->default(true)->index();
            $table->boolean('is_featured')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Give the new permission to the starter roles that manage website content.
        foreach (\Illuminate\Support\Facades\DB::table('roles')->whereIn('slug', ['manager', 'sales'])->get() as $role) {
            $perms = json_decode($role->permissions ?: '[]', true);
            if (! in_array('gallery.manage', $perms, true)) {
                $perms[] = 'gallery.manage';
                \Illuminate\Support\Facades\DB::table('roles')->where('id', $role->id)->update(['permissions' => json_encode(\App\Support\Permissions::normalise($perms))]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('gallery_items');
    }
};
