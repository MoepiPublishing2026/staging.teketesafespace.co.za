<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'role')) {
                $table->string('role')->default('admin');
            }
            if (! Schema::hasColumn('users', 'school_name')) {
                $table->string('school_name')->nullable();
            }
            if (! Schema::hasColumn('users', 'district_id')) {
                $table->unsignedBigInteger('district_id')->nullable();
            }
            if (! Schema::hasColumn('users', 'province_id')) {
                $table->unsignedBigInteger('province_id')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            foreach (['role', 'school_name', 'district_id', 'province_id'] as $column) {
                if (Schema::hasColumn('users', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
