<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone')->nullable()->after('email');
            $table->string('headline')->nullable()->after('phone');
            $table->text('bio')->nullable()->after('headline');
            $table->string('location')->nullable()->after('bio');
            $table->string('resume_path')->nullable()->after('location');
            $table->json('skills')->nullable()->after('resume_path');
        });

        Schema::table('companies', function (Blueprint $table) {
            $table->string('industry')->nullable()->after('description');
            $table->string('company_size')->nullable()->after('industry');
            $table->string('location')->nullable()->after('company_size');
            $table->string('phone')->nullable()->after('location');
            $table->string('email')->nullable()->after('phone');
            $table->unsignedInteger('founded_year')->nullable()->after('email');
        });

        Schema::create('saved_jobs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('job_posting_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'job_posting_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saved_jobs');

        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn(['industry', 'company_size', 'location', 'phone', 'email', 'founded_year']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['phone', 'headline', 'bio', 'location', 'resume_path', 'skills']);
        });
    }
};
