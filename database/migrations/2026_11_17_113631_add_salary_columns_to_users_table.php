<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            if (! Schema::hasColumn('users', 'gaji_pokok')) {
                $table->decimal('gaji_pokok', 15, 2)->default(0)->after('role');
            }
            if (! Schema::hasColumn('users', 'uang_harian')) {
                $table->decimal('uang_harian', 15, 2)->default(0)->after('gaji_pokok');
            }
            if (! Schema::hasColumn('users', 'bonus_produksi')) {
                $table->decimal('bonus_produksi', 15, 2)->default(0)->after('uang_harian');
            }
            if (! Schema::hasColumn('users', 'tunjangan_kesehatan_keluarga')) {
                $table->decimal('tunjangan_kesehatan_keluarga', 15, 2)->default(0)->after('bonus_produksi');
            }
            if (! Schema::hasColumn('users', 'tunjangan_bpjs')) {
                $table->decimal('tunjangan_bpjs', 15, 2)->default(0)->after('tunjangan_kesehatan_keluarga');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $columnsToDrop = [];
            foreach (['gaji_pokok', 'uang_harian', 'bonus_produksi', 'tunjangan_kesehatan_keluarga', 'tunjangan_bpjs'] as $col) {
                if (Schema::hasColumn('users', $col)) {
                    $columnsToDrop[] = $col;
                }
            }

            if (! empty($columnsToDrop)) {
                $table->dropColumn($columnsToDrop);
            }
        });
    }
};
