<?php namespace Wms\Crm\Updates;

use Schema;
use October\Rain\Database\Schema\Blueprint;
use October\Rain\Database\Updates\Migration;

class AddNewFieldCityToWmsCrmPartnerField extends Migration
{
    public function up()
    {
        Schema::table('wms_crm_companies', function (Blueprint $table) {
            $table->string('city')->nullable();
        });
    }

    public function down()
    {
        Schema::table('wms_crm_companies', function (Blueprint $table) {
            $table->dropColumn('city');
        });
    }
}
