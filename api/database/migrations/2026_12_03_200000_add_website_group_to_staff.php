<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // The teachers page groups staff as senior / school / other (T3.1).
    public function up(): void
    {
        Schema::table('staff', function (Blueprint $table) {
            $table->string('website_group', 20)->nullable()->after('show_on_website');
        });
    }

    public function down(): void
    {
        Schema::table('staff', function (Blueprint $table) {
            $table->dropColumn('website_group');
        });
    }
};
