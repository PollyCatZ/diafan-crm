<?php namespace Wms\Crm\Models;

use Model;

/**
 * Setting Model
 */
class Settings extends Model
{
	public $implement = ['System.Behaviors.SettingsModel'];
	
	// A unique code
	public $settingsCode = 'wms_crm_settings';
	
	// Reference to field configuration
	public $settingsFields = 'fields.yaml';
	
}
