<?php namespace Wms\Crm\Updates;

use Schema;
use October\Rain\Database\Schema\Blueprint;
use October\Rain\Database\Updates\Migration;

class MyCompanyBankTitle extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('wms_crm_companies', 'bank_title')) {
            Schema::table('wms_crm_companies', function (Blueprint $table) {
                $table->text('bank_title')->nullable();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('wms_crm_companies');
    }
}
