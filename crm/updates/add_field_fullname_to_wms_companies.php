<?php namespace Wms\Crm\Updates;

use Schema;
use October\Rain\Database\Schema\Blueprint;
use October\Rain\Database\Updates\Migration;

class FullNameRsToCompaniesTable extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('wms_crm_companies', 'full_name')) {
            Schema::table('wms_crm_companies', function (Blueprint $table) {
                $table->string('full_name')->nullable();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('wms_crm_companies');
    }
}