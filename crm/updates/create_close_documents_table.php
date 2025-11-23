<?php namespace Wms\Crm\Updates;

use Schema;
use October\Rain\Database\Schema\Blueprint;
use October\Rain\Database\Updates\Migration;

class CreateCloseDocumentsTable extends Migration
{
    public function up()
    {
        Schema::create('wms_crm_close_documents', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->increments('id');
            $table->unsignedInteger('partner_id');
            $table->unsignedInteger('number');
            $table->string('name');
            $table->string('link');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('wms_crm_close_documents');
    }
}
