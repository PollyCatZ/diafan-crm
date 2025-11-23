<?php namespace Wms\Crm\Models;

use Model;

/**
 * Model
 */
class Address extends Model
{
    use \October\Rain\Database\Traits\Validation;
    

    /**
     * @var string The database table used by the model.
     */
    public $table = 'wms_crm_addresses';

    /**
     * @var array Validation rules
     */
    public $rules = [
	    'longitude' => '',
	    'latitude' => ''
    ];
    
    public static $form_fields = [
	    'locality',
	    'street',
	    'house',
	    'korpus',
		'building',
	    'room',
	    'note',
	    'latitude',
	    'longitude'
    ];
    
    public $guarded = [];
	
	public $hasMany = [
		'workers' => [Worker::class],
		'orders' => [Order::class],
	];
	
	public function getString($withNote = true)
	{
		$parts = [];
		if ($this->locality)
			$parts[] = $this->locality;
		if ($this->street)
			$parts[] = $this->street;
		if ($this->house)
			$parts[] = 'д'. $this->house;
		if ($this->korpus)
			$parts[] = 'к. '. $this->korpus;
		if ($this->building)
			$parts[] = 'стр. ' . $this->building;
		if ($this->room)
			$parts[] = 'кв.' . $this->room;
		if ($this->note && $withNote)
			$parts[] = '(' . $this->note . ')';
		return implode(', ', $parts);
	}
}
