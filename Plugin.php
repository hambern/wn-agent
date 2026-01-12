<?php namespace Hambern\Agent;

use System\Classes\PluginBase;

class Plugin extends PluginBase
{
    public function boot()
    {
        $this->app->singleton('hambern.agent', function ($app) {
            return new \Hambern\Agent\Classes\AgentManager($app);
        });

        $alias = \Illuminate\Foundation\AliasLoader::getInstance();
        $alias->alias('Agent', \Hambern\Agent\Facades\Agent::class);
    }

    public function registerSettings()
    {
        return [
            'settings' => [
                'label'       => 'AI Agent',
                'description' => 'Configure AI providers and settings.',
                'category'    => 'Agent',
                'icon'        => 'icon-robot',
                'class'       => 'Hambern\Agent\Models\Settings',
                'order'       => 500,
                'keywords'    => 'ai agent openai',
                'permissions' => ['hambern.agent.access_settings']
            ]
        ];
    }
}
