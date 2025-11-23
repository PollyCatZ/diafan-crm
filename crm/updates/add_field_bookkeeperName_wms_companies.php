<?php namespace Wms\Crm\Updates;

use Schema;
use October\Rain\Database\Schema\Blueprint;
use October\Rain\Database\Updates\Migration;

class AddFieldBookkeeperNameToCompaniesSettings extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('wms_crm_companies', 'bookkeeperName')) {
            Schema::table('wms_crm_companies', function (Blueprint $table) {
                $table->text('bookkeeperName')->nullable();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('wms_crm_companies');
    }
}
