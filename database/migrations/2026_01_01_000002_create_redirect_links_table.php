<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('redirect_links', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 100);
            $table->text('target_url');
            $table->dateTime('active_at');
            $table->timestamps();

            $table->index(['slug', 'active_at'], 'idx_redirect_slug_active');
            $table->index('active_at', 'idx_redirect_active_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('redirect_links');
    }
};
