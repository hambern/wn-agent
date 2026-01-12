<?php namespace Hambern\Agent\Facades;

use Winter\Storm\Support\Facade;

class Agent extends Facade
{
    protected static function getFacadeAccessor()
    {
        return 'hambern.agent';
    }
}
