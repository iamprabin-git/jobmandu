<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('conversations', function (Blueprint $table) {
            $table->boolean('spam_by_seeker')->default(false)->after('archived_by_company');
            $table->boolean('spam_by_company')->default(false)->after('spam_by_seeker');
        });
    }

    public function down(): void
    {
        Schema::table('conversations', function (Blueprint $table) {
            $table->dropColumn(['spam_by_seeker', 'spam_by_company']);
        });
    }
};
