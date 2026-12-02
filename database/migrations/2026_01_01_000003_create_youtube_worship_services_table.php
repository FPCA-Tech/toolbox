<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('youtube_worship_services', function (Blueprint $table) {
            $table->id();
            $table->string('video_id', 32)->unique();
            $table->string('title', 255);
            $table->string('preacher', 255)->nullable();
            $table->string('worship_type', 100)->nullable();
            $table->boolean('is_upcoming')->default(false);
            $table->string('privacy_status', 50)->default('public');
            $table->string('upload_status', 50)->default('processed');
            $table->dateTime('scheduled_start')->nullable();
            $table->string('thumbnail', 500)->default('');
            $table->dateTime('published_at');
            $table->timestamps();

            $table->index(['is_upcoming', 'published_at'], 'idx_yws_upcoming_published');
            $table->index('published_at', 'idx_yws_published_at');
            $table->index('scheduled_start', 'idx_yws_scheduled_start');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('youtube_worship_services');
    }
};
