<?php namespace Wms\Crm\Models;

use Model;

/**
 * Model
 */
class Service extends Model
{
    use \October\Rain\Database\Traits\Validation;
    
    use \October\Rain\Database\Traits\SoftDelete;

    protected $dates = ['deleted_at'];


    /**
     * @var string The database table used by the model.
     */
    public $table = 'wms_crm_services';

    /**
     * @var array Validation rules
     */
    public $rules = [
    ];
	
	public $guarded = [];
}
