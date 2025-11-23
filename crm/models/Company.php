<?php namespace Wms\Crm\Models;

use Model;
use RainLab\User\Models\User;

/**
 * Model
 */
class Company extends Model
{
    use \October\Rain\Database\Traits\Validation;

    use \October\Rain\Database\Traits\SoftDelete;

    protected $dates = ['deleted_at'];


    /**
     * @var string The database table used by the model.
     */
    public $table = 'wms_crm_companies';

    /**
     * @var array Validation rules
     */
    public $rules = [
    ];

    public function getNameAttribute($value)
    {
    	return $this->user->name;
    }

    public $guarded = [];

    public $hasOne = [
    	'subscription' => Subscription::class,
	    'smtp' => SMTP::class,
	    'sms' => SmsLimit::class,
        'user' => User::class,
    ];

    public $hasMany = [
        'bets' => Bet::class,
	    'workers' => Worker::class,
        'partners' => Partner::class,
    ];

    public $attachOne = [
        'stamp' => 'System\Models\File',
        'signature' => 'System\Models\File',
    ];

    public function hasPartner($partner_id){
        $partner = $this->whereHas('partners', function($q) use ($partner_id){
            $q->where('id', $partner_id);
        })->count();

        if (!$partner){
            return false;
        } else {
            return true;
        }
    }
}
