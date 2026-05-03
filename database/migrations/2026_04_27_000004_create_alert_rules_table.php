<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateAlertRulesTable extends Migration
{
    public function up()
    {
        Schema::create('alert_rules', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('project_id');
            $table->string('name');
            $table->enum('source_type', ['github', 'stripe', 'monitoring', 'custom'])->nullable();
            $table->string('event_type')->nullable();
            $table->json('conditions')->nullable();
            $table->enum('action', ['notify', 'escalate', 'digest'])->default('notify'); // notify/escalate/digest
            $table->enum('priority', ['low', 'medium', 'high', 'critical'])->default('low'); // low/medium/high/critical
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->foreign('project_id')->references('id')->on('projects')->onDelete('cascade');
            $table->index(['project_id', 'is_active']);
            $table->index(['project_id', 'source_type']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('alert_rules');
    }
}
