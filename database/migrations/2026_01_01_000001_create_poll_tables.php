<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            $t->string('title')->unique();
            $t->timestamps();
        });
        Schema::create('polls', function (Blueprint $t) {
            $t->id();
            $t->foreignId('category_id')->constrained()->restrictOnDelete();
            $t->string('title')->index();
            $t->text('description');
            $t->enum('status', ['draft', 'published', 'closed'])->default('draft')->index();
            $t->dateTime('starts_at')->nullable();
            $t->dateTime('ends_at')->nullable();
            $t->softDeletes();
            $t->timestamps();
            $t->index(['deleted_at', 'created_at']);
        });
        Schema::create('questions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('poll_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('position');
            $t->enum('type', ['single', 'multiple', 'scale', 'text']);
            $t->string('text');
            $t->boolean('required')->default(true);
            foreach (['min_choices', 'max_choices', 'scale_max'] as $key) {
                $t->unsignedTinyInteger($key)->nullable();
            }
            $t->index(['poll_id', 'position']);
            $t->timestamps();
        });
        Schema::create('options', function (Blueprint $t) {
            $t->id();
            $t->foreignId('question_id')->constrained()->cascadeOnDelete();
            $t->unsignedTinyInteger('position');
            $t->string('text', 128);
            $t->boolean('is_other')->default(false);
            $t->unique(['question_id', 'text']);
            $t->unique(['question_id', 'position']);
            $t->timestamps();
        });
        Schema::create('links', function (Blueprint $t) {
            $t->id();
            $t->foreignId('poll_id')->constrained()->restrictOnDelete();
            $t->char('code', 10)->unique();
            $t->string('name', 64);
            $t->boolean('active')->default(true);
            $t->unsignedInteger('quota')->nullable();
            $t->dateTime('expires_at')->nullable();
            $t->unsignedBigInteger('visits')->default(0);
            $t->unsignedBigInteger('completed')->default(0);
            $t->softDeletes();
            $t->timestamps();
        });
        Schema::create('submissions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('link_id')->constrained()->restrictOnDelete();
            $t->char('browser', 64);
            $t->char('nonce', 64)->unique();
            $t->unique(['link_id', 'browser']);
            $t->string('ip', 45);
            $t->text('agent');
            $t->unsignedInteger('duration');
            $t->boolean('suspicious');
            $t->boolean('excluded')->default(false);
            $t->timestamps();
            $t->index(['link_id', 'excluded', 'created_at']);
            $t->index(['link_id', 'created_at']);
        });
        Schema::create('answers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('submission_id')->constrained()->cascadeOnDelete();
            $t->foreignId('question_id')->constrained()->restrictOnDelete();
            $t->string('prompt');
            $t->string('body', 500)->nullable();
            $t->unsignedTinyInteger('score')->nullable();
            $t->boolean('skipped');
            $t->unique(['submission_id', 'question_id']);
        });
        Schema::create('selections', function (Blueprint $t) {
            $t->foreignId('answer_id')->constrained()->cascadeOnDelete();
            $t->foreignId('option_id')->constrained()->restrictOnDelete();
            $t->string('label', 128);
            $t->string('other_text', 100)->nullable();
            $t->primary(['answer_id', 'option_id']);
        });
        Schema::create('api_tokens', function (Blueprint $t) {
            $t->id();
            $t->string('name', 64);
            $t->char('digest', 64)->unique();
            $t->timestamps();
        });
        Schema::create('audits', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->string('ip', 45);
            $t->string('action', 32);
            $t->string('entity', 48);
            $t->unsignedBigInteger('entity_id');
            $t->json('before');
            $t->json('after');
            $t->dateTime('created_at')->index();
            $t->index(['entity', 'entity_id']);
        });
    }

    public function down(): void
    {
        foreach (['audits', 'api_tokens', 'selections', 'answers', 'submissions', 'links', 'options', 'questions', 'polls', 'categories'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
