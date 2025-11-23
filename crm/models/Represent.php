<?php namespace Wms\Crm\Models;

use Model;

/**
 * Model
 */
class Represent extends Model
{
    use \October\Rain\Database\Traits\Validation;

    use \October\Rain\Database\Traits\SoftDelete;

    protected $dates = ['deleted_at'];


    /**
     * @var string The database table used by the model.
     */
    public $table = 'wms_crm_represents';

    /**
     * @var array Validation rules
     */
    public $rules = [
    ];

    public $guarded = [];

    public $belongsTo = [
      'partner' => Partner::class
    ];
}
