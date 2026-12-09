<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('case_summary_events', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->unsignedBigInteger('case_summary_id');
            $table->string('type', 24);
            $table->date('event_date');
            $table->string('detail', 255);
            $table->date('next_hearing_date')->nullable();
            $table->unsignedBigInteger('recorded_by');
            $table->timestamps();
            $table->index(['case_summary_id', 'event_date', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('case_summary_events');
    }
};
