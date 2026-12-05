<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doc_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doc_page_id')->nullable()->constrained('doc_pages')->nullOnDelete();
            $table->string('original_name', 255);
            $table->string('disk_path', 255)->unique();
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size_bytes');
            $table->string('alt_text', 255)->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('created_at', 'idx_doc_images_created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doc_images');
    }
};
