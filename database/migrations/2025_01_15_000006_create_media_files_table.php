<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('filename'); // original filename
            $table->string('path'); // storage path
            $table->string('disk')->default('local'); // local, s3, etc.
            $table->string('mime_type');
            $table->bigInteger('size'); // file size in bytes
            $table->bigInteger('original_size')->nullable(); // original size before optimization
            $table->json('dimensions')->nullable(); // width, height for images
            $table->string('alt_text')->nullable();
            $table->string('caption')->nullable();
            $table->enum('status', ['processing', 'ready', 'failed'])->default('processing');
            $table->json('metadata')->nullable(); // additional metadata
            $table->timestamp('uploaded_at');
            $table->timestamps();

            $table->index(['user_id', 'uploaded_at']);
            $table->index(['status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media_files');
    }
};
