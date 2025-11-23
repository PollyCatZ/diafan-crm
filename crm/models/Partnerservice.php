<?php namespace Wms\Crm\Models;

use Model;

/**
 * Model
 */
class Partnerservice extends Model
{
    use \October\Rain\Database\Traits\Validation;


    /**
     * @var string The database table used by the model.
     */
    public $table = 'wms_crm_partner_services';

    /**
     * @var array Validation rules
     */
    public $rules = [
    ];
    
    public $guarded = [];
}
