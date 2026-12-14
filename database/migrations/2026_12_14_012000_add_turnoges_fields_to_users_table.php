<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->boolean('is_active')->default(true)->after('password');
            $table->boolean('two_factor_email_enabled')->default(false)->after('two_factor_confirmed_at');
            $table->timestamp('rgpd_accepted_at')->nullable()->after('two_factor_email_enabled');
            $table->timestamp('anonymized_at')->nullable()->after('rgpd_accepted_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn([
                'is_active',
                'two_factor_email_enabled',
                'rgpd_accepted_at',
                'anonymized_at',
            ]);
        });
    }
};
