<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('login', 30)->unique()->after('id');
            $table->string('sobrenome', 100)->nullable()->after('name');
            $table->string('email')->nullable()->change();
            $table->boolean('ativo')->default(true)->after('password');
            $table->boolean('admin')->default(false)->after('ativo');
            $table->timestamp('ultimo_acesso')->nullable()->after('admin');
            $table->string('ip', 45)->nullable()->after('ultimo_acesso');
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropColumn(['login', 'sobrenome', 'ativo', 'admin', 'ultimo_acesso', 'ip']);
        });
    }
};
