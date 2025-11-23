<?php namespace Wms\Crm\Models;

use Model;
use System\Models\File;

/**
 * Document Model
 */
class Document extends Model
{
    use \October\Rain\Database\Traits\Validation;

    /**
     * @var string The database table used by the model.
     */
    public $table = 'wms_crm_documents';

    /**
     * @var array Guarded fields
     */
    protected $guarded = ['*'];

    /**
     * @var array Fillable fields
     */
    protected $fillable = [];

    /**
     * @var array Validation rules for attributes
     */
    public $rules = [];

    /**
     * @var array Attributes to be cast to native types
     */
    protected $casts = [];

    /**
     * @var array Attributes to be cast to JSON
     */
    protected $jsonable = [];

    /**
     * @var array Attributes to be appended to the API representation of the model (ex. toArray())
     */
    protected $appends = [];

    /**
     * @var array Attributes to be removed from the API representation of the model (ex. toArray())
     */
    protected $hidden = [];

    /**
     * @var array Attributes to be cast to Argon (Carbon) instances
     */
    protected $dates = [
        'created_at',
        'updated_at'
    ];

    /**
     * @var array Relations
     */
    public $hasOne = [];
    public $hasMany = [];
    public $belongsTo = [
        'order' => Order::class,
        'partner' => Partner::class,
    ];
    public $belongsToMany = [];
    public $morphTo = [];
    public $morphOne = [];
    public $morphMany = [];
    public $attachOne = [
        'docx' => File::class,
        'pdf' => File::class,
        'xlsx' => File::class,
    ];
    public $attachMany = [];

    public function getTypeText() {
        if ($this->type === 'pdf' || $this->type === 'docx') {
            return 'Документ №';
        }
        if ($this->type === 'docx') {
            return 'Документ №';
        }
        if ($this->type === 'akt') {
            return 'Акт сверки №';
        }
        if ($this->type === 'bill') {
            return 'Счёт №';
        }
        return '';
    }
}
