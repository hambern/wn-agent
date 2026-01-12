<?php namespace Hambern\Agent\Classes;

use Illuminate\Support\Manager;
use Hambern\Agent\Classes\Drivers\OpenAiDriver;

class AgentManager extends Manager
{
    public function getDefaultDriver()
    {
        return Models\Settings::get('default_driver', 'openai');
    }

    public function createOpenAiDriver()
    {
        return new OpenAiDriver();
    }

    public function createGeminiDriver()
    {
        return new Drivers\GeminiDriver();
    }
}
