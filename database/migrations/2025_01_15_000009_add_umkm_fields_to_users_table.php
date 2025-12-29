<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('company_name')->nullable()->after('name');
            $table->string('subdomain')->unique()->nullable()->after('company_name');
            $table->text('company_description')->nullable()->after('subdomain');
            $table->string('phone')->nullable()->after('company_description');
            $table->string('website')->nullable()->after('phone');
            $table->string('logo_path')->nullable()->after('website');
            $table->enum('plan_type', ['free', 'basic', 'premium'])->default('free')->after('logo_path');
            $table->bigInteger('storage_used')->default(0)->after('plan_type'); // in bytes
            $table->bigInteger('storage_limit')->default(524288000)->after('storage_used'); // 500MB default
            $table->boolean('is_active')->default(true)->after('storage_limit');
            $table->timestamp('last_login_at')->nullable()->after('is_active');
            $table->json('preferences')->nullable()->after('last_login_at'); // UI preferences, notifications, etc.
            $table->string('timezone')->default('Asia/Jakarta')->after('preferences');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'company_name',
                'subdomain',
                'company_description',
                'phone',
                'website',
                'logo_path',
                'plan_type',
                'storage_used',
                'storage_limit',
                'is_active',
                'last_login_at',
                'preferences',
                'timezone'
            ]);
        });
    }
};
