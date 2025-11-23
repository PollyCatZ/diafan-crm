<?php namespace Wms\Crm\Models;

use Model;

/**
 * Model
 */
class Partner extends Model
{
    use \October\Rain\Database\Traits\Validation;

    use \October\Rain\Database\Traits\SoftDelete;

    protected $dates = ['deleted_at'];


    /**
     * @var string The database table used by the model.
     */
    public $table = 'wms_crm_partners';

    /**
     * @var array Validation rules
     */
    public $rules = [
    ];

    public $guarded = [];

    public $hasMany = [
        'represents' => Represent::class,
        'services' => Partnerservice::class,
        'orderDetails' => OrderDetails::class,
    ];

    public $belongsTo = [
        'company' => Company::class,
    ];

    public $attachOne = [
        'doc' => 'System\Models\File',
        'pdf' => 'System\Models\File',
        'pdf_with_signature' => 'System\Models\File',
        'doc_with_signature' => 'System\Models\File',
    ];

    public function getTotalSumm()
    {
        return $this->orderDetails->sum('min_amount');
    }
}
