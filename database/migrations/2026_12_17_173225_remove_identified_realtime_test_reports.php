<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach ([
            5 => '[UJI] Kiko Uji Realtime Produksi',
            6 => '[UJI] Momo Uji Realtime 2',
            7 => 'Nala Uji Realtime',
        ] as $id => $title) {
            DB::table('animals')->where('id', $id)->where('title', $title)->delete();
        }
    }

    public function down(): void
    {
        // Removed test submissions should not be recreated on rollback.
    }
};
