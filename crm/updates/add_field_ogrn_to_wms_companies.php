<?php namespace Wms\Crm\Updates;

use Schema;
use October\Rain\Database\Schema\Blueprint;
use October\Rain\Database\Updates\Migration;

class AddOgrnToCompanies extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('wms_crm_companies', 'ogrn')) {
            Schema::table('wms_crm_companies', function (Blueprint $table) {
                $table->string('ogrn')->nullable();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('wms_crm_companies');
    }
}