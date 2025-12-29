<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_versions', function (Blueprint $table) {
            $table->id();
            $table->morphs('versionable'); // Polymorphic relationship (sections, pages, etc.)
            $table->integer('version_number');
            $table->json('content_snapshot'); // Complete snapshot of content at this version
            $table->json('settings_snapshot')->nullable(); // Settings snapshot
            $table->foreignId('created_by')->constrained('users')->onDelete('cascade');
            $table->string('change_description')->nullable();
            $table->timestamp('created_at');

            $table->index(['versionable_type', 'versionable_id', 'version_number']);
            $table->index(['created_by']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_versions');
    }
};
