<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('pin', 255)->nullable()->change();
        });

        Schema::table('products', function (Blueprint $table) {
            $table->string('foto')->nullable()->after('nama');
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->timestamp('voided_at')->nullable()->after('catatan');
            $table->string('void_reason')->nullable()->after('voided_at');
            $table->foreignId('voided_by')->nullable()->after('void_reason')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->dropConstrainedForeignId('voided_by');
            $table->dropColumn(['voided_at', 'void_reason']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('foto');
        });
    }
};
