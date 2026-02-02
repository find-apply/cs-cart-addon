<?php

namespace Tygh\Addons\PlatformCore;

use Pimple\Container;
use Pimple\ServiceProviderInterface;
use Tygh\Application;

class ServiceProvider implements ServiceProviderInterface
{
    public function register(Container $pimple)
    {
        $pimple['addons.platform_core.dispatcher'] = static function (Application $app) {
            return new HookDispatcher();
        };

        $pimple['addons.platform_core.config'] = static function (Application $app) {
            return new Config();
        };
    }
}
