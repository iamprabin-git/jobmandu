<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_postings', function (Blueprint $table) {
            $table->string('job_level')->nullable()->after('employment_type');
            $table->string('education')->nullable()->after('job_level');
            $table->string('experience')->nullable()->after('education');
            $table->string('desired_candidate')->nullable()->after('experience');
            $table->string('work_shift')->nullable()->after('desired_candidate');
            $table->integer('no_of_openings')->nullable()->after('work_shift');
            $table->string('category')->nullable()->after('no_of_openings');
            $table->json('required_skills')->nullable()->after('category');
        });
    }

    public function down(): void
    {
        Schema::table('job_postings', function (Blueprint $table) {
            $table->dropColumn([
                'job_level',
                'education',
                'experience',
                'desired_candidate',
                'work_shift',
                'no_of_openings',
                'category',
                'required_skills',
            ]);
        });
    }
};
