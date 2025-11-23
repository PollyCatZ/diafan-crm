<?php

namespace Wms\Crm\Updates;

use October\Rain\Database\Schema\Blueprint;
use October\Rain\Database\Updates\Migration;
use October\Rain\Support\Facades\Schema;

class CreatePartnerPaymentOrdersTable extends Migration
{
    private $table = 'wms_crm_partner_payment_orders';

    public function up(): void
    {
        Schema::create($this->table, function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->increments('id');
            $table->string('document_number');
            $table->unsignedInteger('partner_id')->index();
            $table->unsignedInteger('company_id')->index();
            $table->decimal('amount',14,2)->default(0);
            $table->string('partner_inn');
            $table->string('company_inn');
            $table->date('document_created_at');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists($this->table);
    }
}
