<?php namespace Wms\Crm\Models;

use Carbon\Carbon;
use Model;
use October\Rain\Database\Traits\SoftDelete;
use October\Rain\Database\Traits\Validation;
use Wms\Crm\Classes\FullTextSearch;

/**
 * Model
 */
class Worker extends Model
{
    use Validation, FullTextSearch, SoftDelete;
    protected $dates = ['deleted_at'];

	/**
	 * The columns of the full text index
	 */
	protected $searchable = [
		'name',
		'surname',
		'patronymic',
		'phone'
	];

	public static $form_fields = [
		'surname',
		'name',
		'phone',
		'gender',
		'patronymic',
		'company_id',
        'reviews'
	];

    /**
     * @var string The database table used by the model.
     */
    public $table = 'wms_crm_workers';

    /**
     * @var array Validation rules
     */
    public $rules = [
    ];

	/**
	 * @var array
	 */
    public $guarded = [];

	/**
	 * @return array
	 */
	public static function getGenders()
	{
		return ['Мужской', 'Женский'];
	}

	/**
	 * @return string
	 */
	public function gender($short = false)
	{
		switch ($this->gender) {
			case 0: return !$short ? 'Мужской' : 'Муж.';
			case 1: return !$short ? 'Женский' : 'Жен.';
		}
	}

	public function getRank()
	{
		$this->load(['orders', 'details']);

		$now = Carbon::now();
		$weeks = Carbon::parse($this->created_at)->diffInWeeks($now);

		if ($weeks == 0) {
			$weeks = 1;
		}

		$orders = (count($this->orders) + count($this->details)) / $weeks;

		if ($now->diffInDays($this->created_at) <= 7) {
			return 0;
		}

		if ($orders >= 5) {
			return 1;
		}

		if ($orders >= 3) {
			return 2;
		}

		if ($orders >= 1) {
			return 3;
		}

		return 4;
	}

	public static function getRanks()
	{
		return [
			'Новички',
			'Активные',
			'Средние',
			'Низкие',
			'Не активные'
		];
	}

	public static function getRankTitle($id)
	{
		$titles = [
			'Новички',
			'Активные',
			'Средние',
			'Низкие',
			'Не активные'
		];

		return $titles[$id];
	}

	public function getRankImage()
	{
		$images = [
			'purple-corn.png',
			'teal-corn.png',
			'orange-corn.png',
			'red-corn.png',
			'grey-corn.png'
		];

		return $images[$this->getRank()];
	}

	/**
	 * @var array Relations
	 */
	public $hasOne = [
		'profile' => [WorkerProfile::class]
	];

	public $hasMany = [
		'plans' => Plan::class,
		'payments' => Payment::class,
		'details' => [
			OrderDetails::class,
			'key' => 'brigadier_id'
		]
	];

	public $belongsTo = [
		'address' => [Address::class],
	];

	public $belongsToMany = [
		'orders' => [
			Order::class,
			'table'    => 'wms_crm_order_workers',
			'otherKey' => 'order_id',
			'key' => 'worker_id'
		],
	];
}
