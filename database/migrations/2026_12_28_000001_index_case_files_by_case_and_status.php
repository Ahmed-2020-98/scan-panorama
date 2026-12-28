<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * "Files of this case that are ready" runs once per case. Without this index SQLite
     * picks the storage_status index and walks every ready file for each case.
     */
    public function up(): void
    {
        Schema::table('case_files', fn (Blueprint $table) => $table->index(['medical_case_id', 'storage_status', 'type']));
    }

    public function down(): void
    {
        Schema::table('case_files', fn (Blueprint $table) => $table->dropIndex(['medical_case_id', 'storage_status', 'type']));
    }
};
