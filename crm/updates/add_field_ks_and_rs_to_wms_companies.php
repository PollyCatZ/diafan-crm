<?php namespace Wms\Crm\Updates;

use Schema;
use October\Rain\Database\Schema\Blueprint;
use October\Rain\Database\Updates\Migration;

class AddKsAndRsToCompanies extends Migration
{
    public function up()
    {
        if (!Schema::hasColumns('wms_crm_companies', ['ks','rs'])) {
            Schema::table('wms_crm_companies', function (Blueprint $table) {
                $table->string('ks')->nullable();
                $table->string('rs')->nullable();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('wms_crm_companies');
    }
}