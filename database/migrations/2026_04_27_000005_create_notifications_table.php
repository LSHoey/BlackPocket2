<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateNotificationsTable extends Migration
{
    public function up()
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->uuid('uuid')->unique();
            $table->unsignedBigInteger('project_id');
            $table->unsignedBigInteger('subscriber_id')->nullable();
            $table->unsignedBigInteger('alert_rule_id')->nullable();
            $table->enum('channel', ['email', 'webhook'])->nullable(); // email/webhook
            $table->string('subject')->nullable();
            $table->text('body')->nullable();
            $table->json('payload')->nullable();
            $table->enum('status', ['pending', 'sent', 'failed', 'escalated'])->default('pending'); // pending/sent/failed/escalated
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->foreign('project_id')->references('id')->on('projects')->onDelete('cascade');
            $table->foreign('subscriber_id')->references('id')->on('subscribers')->onDelete('set null');
            $table->foreign('alert_rule_id')->references('id')->on('alert_rules')->onDelete('set null');

            $table->index(['project_id', 'status']);
            $table->index('subscriber_id');
        });
    }

    public function down()
    {
        Schema::dropIfExists('notifications');
    }
}
