<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('empleado_extras', function (Blueprint $table) {
            $table->decimal('rem_bruta', 10, 2)->default(0)->after('total_dias')
                  ->comment('Remuneración Bruta = S.Tareo + Asig.Fam + Bono Regular');
        });
    }

    public function down(): void
    {
        Schema::table('empleado_extras', function (Blueprint $table) {
            $table->dropColumn('rem_bruta');
        });
    }
};
