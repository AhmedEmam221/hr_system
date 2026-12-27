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
        Schema::create('member_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('track_id')->constrained()->onDelete('restrict');
            $table->string('type'); // bonus or minus
            $table->decimal('points', 12, 2);
            $table->text('reason');
            $table->date('effective_date');
            $table->foreignId('session_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('created_by')->constrained('users')->onDelete('restrict');
            $table->foreignId('reversal_of')->nullable()->constrained('member_adjustments')->onDelete('set null');
            $table->softDeletes();
            $table->timestamps();

            $table->index(['user_id', 'track_id']);
            $table->index('type');
            $table->index('effective_date');
            $table->index('created_by');
            $table->index('reversal_of');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('member_adjustments');
    }
};
