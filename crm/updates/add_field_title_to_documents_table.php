<?php namespace Wms\Crm\Updates;

use Schema;
use October\Rain\Database\Schema\Blueprint;
use October\Rain\Database\Updates\Migration;

class AddedSingleFieldOrderIdToDocumentsTable extends Migration
{
    public function up()
    {
        Schema::table('wms_crm_documents', function (Blueprint $table) {
            $table->string('title');
        });
    }

    public function down()
    {
        Schema::dropIfExists('wms_crm_documents');
    }
}
