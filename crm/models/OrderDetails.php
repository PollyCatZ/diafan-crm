<?php namespace Wms\Crm\Models;

use Model;

/**
 * Model
 */
class OrderDetails extends Model
{
    use \October\Rain\Database\Traits\Validation;

    use \October\Rain\Database\Traits\SoftDelete;

    protected $dates = ['deleted_at'];

	public static $form_fields = [
		'order_note',
		'payment_note',
		'service_id',
		'email',
		'requires',
		'for_worker',
		'for_client',
		'min_amount',
		'min_hours',
		'brigadier_id',
		'workers',
		'send_client',
		'send_sms',
		'is_transport',
		'partner_id',
		'is_telegram'
	];



	public function setMinAmountAttribute($value)
	{
		$this->attributes['min_amount'] = (int) $value;
	}

	public function setMinHoursAttribute($value)
	{
		$this->attributes['min_hours'] = (int) $value;
	}

    /**
     * @var string The database table used by the model.
     */
    public $table = 'wms_crm_order_details';

	/**
	 * @var array Validation rules
	 */
	public $rules = [];

	public $guarded = [];

	public $belongsTo = [
		'order' => Order::class,
		'brigadier' => Worker::class,
		'partner' => Partner::class,
	];

	public $hasMany = [
	    'orders' => Order::class
    ];

	public $jsonable = ['requires'];

    public function left()
    {
        $amount = 0;

        if ($this->order->payment_type != \Wms\Crm\Components\Order::ORDER_PAYMENT_CASH) {
            $amount = $this->min_amount;
        }

        $this->order->payments->map(function ($payment) use (&$amount) {
            $amount -= $payment->amount;
        });

        return abs($amount);
    }
}
