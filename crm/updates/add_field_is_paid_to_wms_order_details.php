<?php namespace Wms\Crm\Updates;

use Schema;
use October\Rain\Database\Schema\Blueprint;
use October\Rain\Database\Updates\Migration;

class MyCompanyBankTitleTable extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('wms_crm_order_details', 'is_paid')) {
            Schema::table('wms_crm_order_details', function (Blueprint $table) {
                $table->boolean('is_paid')->default(0);
            });
            \DB::table('wms_crm_order_details')->update(['is_paid' => 1]);
        }
    }

    public function down()
    {
        Schema::dropIfExists('wms_crm_order_details');
    }
}
