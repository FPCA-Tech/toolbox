<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doc_pages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('doc_pages')->nullOnDelete();
            $table->string('title', 200);
            $table->string('slug', 160);
            $table->string('full_path', 500)->unique();
            $table->longText('content')->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_published')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['parent_id', 'sort_order', 'title'], 'idx_doc_pages_parent_order');
            $table->index(['is_published', 'parent_id'], 'idx_doc_pages_published_parent');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doc_pages');
    }
};
