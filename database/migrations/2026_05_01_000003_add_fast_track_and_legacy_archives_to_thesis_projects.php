<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambahkan kolom penempatan fast-track & arsip migrasi mahasiswa angkatan berjalan.
     */
    public function up(): void
    {
        Schema::table('thesis_projects', function (Blueprint $table) {
            $table->string('fast_track_stage', 40)->nullable()->index()->after('current_stage');
            $table->text('fast_track_note')->nullable()->after('fast_track_stage');
            $table->json('legacy_archives')->nullable()->after('fast_track_note');
        });
    }

    public function down(): void
    {
        Schema::table('thesis_projects', function (Blueprint $table) {
            $table->dropColumn([
                'fast_track_stage',
                'fast_track_note',
                'legacy_archives',
            ]);
        });
    }
};
