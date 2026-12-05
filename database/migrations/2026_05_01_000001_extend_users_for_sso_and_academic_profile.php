<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambah kolom identitas SSO dan profil akademik pada tabel users.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('sso_sub', 64)->nullable()->unique()->after('id');
            $table->string('role', 30)->default('mahasiswa')->index()->after('email');
            $table->string('nim', 32)->nullable()->unique()->after('role');
            $table->string('nip', 32)->nullable()->unique()->after('nim');
            $table->unsignedSmallInteger('angkatan')->nullable()->after('nip');
            $table->string('expertise', 150)->nullable()->after('angkatan');
            $table->string('faculty', 150)->default('Kampus UPI di Cibiru')->after('expertise');
            $table->string('study_program', 150)->default('Rekayasa Perangkat Lunak S1')->after('faculty');
            $table->string('password')->nullable()->change();
        });
    }

    /**
     * Kembalikan skema users ke kondisi awal.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'sso_sub',
                'role',
                'nim',
                'nip',
                'angkatan',
                'expertise',
                'faculty',
                'study_program',
            ]);
        });
    }
};
