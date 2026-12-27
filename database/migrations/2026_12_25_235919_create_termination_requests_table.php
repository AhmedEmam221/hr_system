<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('termination_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('target_user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('track_id')->nullable()->constrained()->onDelete('set null');
            $table->text('reason');
            $table->text('evidence_summary')->nullable();
            $table->date('requested_effective_date')->nullable();
            $table->foreignId('submitted_by')->constrained('users')->onDelete('restrict');
            $table->string('status')->default('pending'); // pending, under_review, needs_information, approved, rejected, cancelled
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('submitted_at')->useCurrent();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('decision_reason')->nullable();
            $table->date('effective_termination_date')->nullable();
            $table->timestamps();

            $table->index(['target_user_id', 'track_id']);
            $table->index('status');
            $table->index('submitted_by');
            $table->index('reviewer_id');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('termination_requests');
    }
};
