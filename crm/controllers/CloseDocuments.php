<?php namespace Wms\Crm\Controllers;

use BackendMenu;
use Backend\Classes\Controller;

/**
 * Close Documents Back-end Controller
 */
class CloseDocuments extends Controller
{
    public $implement = [
        'Backend.Behaviors.FormController',
        'Backend.Behaviors.ListController'
    ];

    public $formConfig = 'config_form.yaml';
    public $listConfig = 'config_list.yaml';

    public function __construct()
    {
        parent::__construct();

        BackendMenu::setContext('Wms.Crm', 'crm', 'closedocuments');
    }
}
