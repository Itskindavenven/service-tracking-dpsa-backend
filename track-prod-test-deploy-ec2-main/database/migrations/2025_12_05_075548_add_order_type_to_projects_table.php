<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        Schema::table('projects', function (Blueprint $table) {
            if (!Schema::hasColumn('projects', 'order_type')) {
                $table->enum('order_type', ['custom', 'mdl'])
                    ->default('mdl')
                    ->after('client_id');
            }
        });
    }


    public function down()
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn('order_type');
        });
    }
};
