<?php

namespace Wms\Crm\Models;

use Model;
use October\Rain\Database\Traits\SoftDelete;

/**
 * PartnerPaymentOrder Model
 */
class PartnerPaymentOrder extends Model
{
    use SoftDelete;
    
    public const TABLE = 'wms_crm_partner_payment_orders';

    public $table = self::TABLE;

    public $rules = [];
    public $attributeNames = [];

    public $hasOne = [];
    public $hasMany = [];
    public $belongsTo = [];
    public $belongsToMany = [];
    public $morphTo = [];
    public $morphOne = [];
    public $morphMany = [];
    public $morphToMany = [];
    public $morphedByMany = [];
    public $attachOne = [];
    public $attachMany = [];

    protected $guarded = ['*'];

    protected $fillable = [];

    protected $dates = ['deleted_at'];
}
