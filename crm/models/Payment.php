<?php namespace Wms\Crm\Models;

use Model;

/**
 * Model
 */
class Payment extends Model
{
    use \October\Rain\Database\Traits\Validation;

    /**
     * @var string The database table used by the model.
     */
    public $table = 'wms_crm_payments';

    /**
     * @var array Validation rules
     */
    public $rules = [];

	public $guarded = [];
	
	public $belongsTo = [
		'order' => Order::class,
		'worker' => Worker::class
	];
}
