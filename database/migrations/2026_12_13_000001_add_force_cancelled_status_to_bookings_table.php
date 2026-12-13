<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambahkan status 'force_cancelled' pada enum bookings.status dan kolom
     * alasan pembatalan oleh pihak kampus. Data lama tidak dihapus.
     */
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->enum('status', ['pending', 'revisi', 'approved', 'rejected', 'expired', 'force_cancelled'])
                ->default('pending')
                ->change();

            $table->text('cancel_reason')->nullable()->after('admin_note');
        });
    }

    public function down(): void
    {
        // Kembalikan data yang dibatalkan ke status 'expired' agar aman saat enum dipersempit.
        DB::table('bookings')
            ->where('status', 'force_cancelled')
            ->update(['status' => 'expired']);

        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn('cancel_reason');
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->enum('status', ['pending', 'revisi', 'approved', 'rejected', 'expired'])
                ->default('pending')
                ->change();
        });
    }
};
