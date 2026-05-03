<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateWebhookSourcesTable extends Migration
{
    public function up()
    {
        Schema::create('webhook_sources', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('project_id');
            $table->string('source_key');
            $table->enum('source_type', ['github', 'stripe', 'monitoring', 'custom'])->nullable(); // github/stripe/monitoring/custom
            $table->string('name')->nullable();
            $table->string('signing_secret')->nullable();
            $table->json('event_mappings')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->foreign('project_id')->references('id')->on('projects')->onDelete('cascade');
            $table->unique(['project_id', 'source_key']);
            $table->index(['project_id', 'is_active']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('webhook_sources');
    }
}
