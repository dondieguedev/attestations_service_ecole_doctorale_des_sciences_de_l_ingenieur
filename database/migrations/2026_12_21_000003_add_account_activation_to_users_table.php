<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('activated_at')->nullable()->after('email_verified_at');
            $table->string('activation_token_hash', 64)->nullable()->after('activated_at');
            $table->timestamp('activation_expires_at')->nullable()->after('activation_token_hash');
        });

        DB::table('users')->whereNull('activated_at')->update(['activated_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['activated_at', 'activation_token_hash', 'activation_expires_at']);
        });
    }
};
