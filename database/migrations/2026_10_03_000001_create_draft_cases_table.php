<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDraftCasesTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('draft_cases')) {
            return;
        }

        Schema::create('draft_cases', function (Blueprint $table) {
            $table->id();
            $table->string('draft_case_id')->unique();
            $table->foreignId('meeting_id')
                  ->constrained('meetings')
                  ->onDelete('cascade');
            $table->enum('status', ['draft', 'proposed', 'cancelled'])->default('draft');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down()
    {
        Schema::dropIfExists('draft_cases');
    }
}
