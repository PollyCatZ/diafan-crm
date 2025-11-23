<?php namespace Wms\Crm\Updates;

use Schema;
use October\Rain\Database\Schema\Blueprint;
use October\Rain\Database\Updates\Migration;

class FullNameRsToCompanies extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('wms_crm_partners', 'debt')) {
            Schema::table('wms_crm_partners', function (Blueprint $table) {
                $table->string('debt')->nullable();
                $table->string('down_payments')->nullable();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('wms_crm_partners');
    }
}