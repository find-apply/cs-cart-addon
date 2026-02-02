<?php

namespace Tygh\Addons\VendorCapability;

use Pimple\Container;
use Pimple\ServiceProviderInterface;
use Tygh\Application;
use Tygh\Tygh;

class ServiceProvider implements ServiceProviderInterface
{
    /**
     * @param Container $pimple
     */
    public function register(Container $pimple)
    {
        $pimple['addons.vendor_capability.service'] = static function (Application $app) {
            return new CapabilityService();
        };

        $pimple['addons.vendor_capability.gate'] = static function (Application $app) {
            return new CapabilityGate(
                $app['addons.vendor_capability.service']
            );
        };

        $pimple['addons.vendor_capability.backfill'] = static function (Application $app) {
            return new BackfillService(
                $app['addons.vendor_capability.service']
            );
        };
    }
}
