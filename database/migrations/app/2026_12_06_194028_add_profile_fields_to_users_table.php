<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('nim_nip')->nullable()->unique()->after('email');
            $table->string('organisasi_unit')->nullable()->after('nim_nip');
            $table->string('no_hp')->nullable()->after('organisasi_unit');
            $table->enum('role', ['mahasiswa', 'pihak_kampus'])->default('mahasiswa')->after('no_hp');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['nim_nip', 'organisasi_unit', 'no_hp', 'role']);
        });
    }
};