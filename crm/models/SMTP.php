<?php namespace Wms\Crm\Models;

use Model;

/**
 * Model
 */
class SMTP extends Model
{
    use \October\Rain\Database\Traits\Validation;
    
    /*
     * Disable timestamps by default.
     * Remove this line if timestamps are defined in the database table.
     */
    public $timestamps = false;


    /**
     * @var string The database table used by the model.
     */
    public $table = 'wms_crm_company_smtp';

    /**
     * @var array Validation rules
     */
    public $rules = [
    ];
	
	public $guarded = [];
}
