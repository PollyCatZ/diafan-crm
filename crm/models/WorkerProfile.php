<?php namespace Wms\Crm\Models;

use Carbon\Carbon;
use Model;
use October\Rain\Database\Traits\Validation;
use Wms\Crm\Classes\FullTextSearch;

/**
 * Model
 */
class WorkerProfile extends Model
{
    use Validation, FullTextSearch;
	
	/**
	 * The columns of the full text index
	 */
	protected $searchable = [
		'note',
		'nearest_underground_station',
	];

    /**
     * @var string The database table used by the model.
     */
    public $table = 'wms_crm_worker_profiles';

    /**
     * @var array Validation rules
     */
    public $rules = [
    ];
	
	public $guarded = [];
	
	public $belongsTo = [
		'worker' => [Worker::class]
	];
	
	public static $form_fields = [
		'birthday',
		'registration_address',
		'nearest_underground_station',
		'passport_data',
		'profile_note',
		'bank_card'
	];
	
	public function age()
	{
		$now = Carbon::now();
		$date = Carbon::parse($this->birthday);
		return ($now->diff($date))->y;
	}
}
