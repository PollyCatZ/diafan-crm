<?php namespace Wms\Crm\Models;

use Model;
use RainLab\User\Models\User;
use Wms\Crm\Models\Company;

/**
 * Model
 */
class Subscription extends Model
{
    use \October\Rain\Database\Traits\Validation;
    
    use \October\Rain\Database\Traits\SoftDelete;

    protected $dates = ['deleted_at'];


    /**
     * @var string The database table used by the model.
     */
    public $table = 'wms_crm_company_subscriptions';

    /**
     * @var array Validation rules
     */
    public $rules = [
    ];
    
    public $guarded = [];

    public $belongsTo = [
        'company' => [Company::class],
    ];
	
	public $hasMany = [
		'user' => [User::class, 'key' => 'company_id', 'otherKey' => 'company_id']
	];
	
}
