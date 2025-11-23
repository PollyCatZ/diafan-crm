<?php namespace Wms\Crm\Models;

use Model;

/**
 * Model
 */
class OrderReview extends Model
{
    use \October\Rain\Database\Traits\Validation;
    

    /**
     * @var string The database table used by the model.
     */
    public $table = 'wms_crm_order_reviews';

    /**
     * @var array Validation rules
     */
    public $rules = [
    ];
    
    public $guarded = [];
    
    public $belongsTo = [
        'order' => Order::class,
    ];
}
