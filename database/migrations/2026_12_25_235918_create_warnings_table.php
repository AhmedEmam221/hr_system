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
        Schema::create('warnings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('target_user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('track_id')->constrained()->onDelete('restrict');
            $table->text('reason');
            $table->foreignId('issued_by')->constrained('users')->onDelete('restrict');
            $table->foreignId('source_request_id')->nullable()->constrained('warning_requests')->onDelete('set null');
            $table->timestamp('issued_at')->useCurrent();
            $table->timestamps();

            $table->index(['target_user_id', 'track_id']);
            $table->index('issued_by');
            $table->index('source_request_id');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('warnings');
    }
};
