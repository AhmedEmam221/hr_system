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
        Schema::create('meetings', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->foreignId('track_id')->nullable()->constrained()->onDelete('set null');
            $table->timestamp('starts_at');
            $table->timestamp('ends_at')->nullable();
            $table->string('location')->nullable();
            $table->string('meeting_link')->nullable();
            $table->foreignId('organizer_id')->constrained('users')->onDelete('restrict');
            $table->text('agenda')->nullable();
            $table->string('status')->default('scheduled'); // scheduled, ongoing, completed, cancelled
            $table->text('notes')->nullable();
            $table->text('outcome')->nullable();
            $table->text('follow_up_actions')->nullable();
            $table->timestamps();

            $table->index(['track_id', 'status']);
            $table->index(['starts_at', 'ends_at']);
            $table->index('organizer_id');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('meetings');
    }
};
