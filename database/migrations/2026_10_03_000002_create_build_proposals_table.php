<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateBuildProposalsTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('build_proposals')) {
            return;
        }

        Schema::create('build_proposals', function (Blueprint $table) {
            $table->id();
            $table->string('build_proposal_id')->unique();
            $table->foreignId('draft_case_id')
                  ->constrained('draft_cases')
                  ->onDelete('cascade');
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->date('valid_date')->nullable();
            $table->text('build')->nullable();
            $table->decimal('price', 10, 2)->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down()
    {
        Schema::dropIfExists('build_proposals');
    }
}
