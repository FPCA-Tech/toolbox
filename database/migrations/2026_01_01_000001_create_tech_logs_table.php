<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tech_logs', function (Blueprint $table) {
            $table->id();
            $table->string('service_key', 50);
            $table->date('service_date');
            $table->string('tech_post', 50);
            $table->string('volunteer_name', 120);
            $table->enum('outcome', ['good', 'bad'])->default('good');
            $table->text('notes');
            $table->boolean('is_issue')->default(false);
            $table->string('issue_summary', 255)->nullable();
            $table->enum('severity', ['low', 'normal', 'urgent'])->default('normal');
            $table->enum('issue_status', ['open', 'in_progress', 'resolved', 'dismissed'])->nullable();
            $table->text('admin_notes')->nullable();
            $table->boolean('show_admin_notes_public')->default(false);
            $table->dateTime('resolved_at')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('notified_at')->nullable();
            $table->string('notification_error', 255)->nullable();
            $table->timestamps();

            $table->index(['service_date', 'created_at'], 'idx_service_date_created');
            $table->index(['is_issue', 'issue_status'], 'idx_issue_status');
            $table->index(['service_key', 'tech_post'], 'idx_service_post');
            $table->index('created_at', 'idx_created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tech_logs');
    }
};
