<?php namespace Hambern\Agent\Models;

use Model;

class Settings extends Model
{
    public $implement = ['System.Behaviors.SettingsModel'];

    public $settingsCode = 'hambern_agent_settings';

    public $settingsFields = 'fields.yaml';
}
