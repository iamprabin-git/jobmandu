<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->text('company_notes')->nullable()->after('resume_path');
            $table->timestamp('interview_date')->nullable()->after('company_notes');
            $table->string('interview_location')->nullable()->after('interview_date');
            $table->text('rejection_reason')->nullable()->after('interview_location');
            $table->timestamp('status_changed_at')->nullable()->after('rejection_reason');
            $table->string('status_changed_by')->nullable()->after('status_changed_at');
        });
    }

    public function down(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->dropColumn([
                'company_notes',
                'interview_date',
                'interview_location',
                'rejection_reason',
                'status_changed_at',
                'status_changed_by',
            ]);
        });
    }
};
