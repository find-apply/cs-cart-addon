<?php

namespace Tygh\Addons\PlatformCore;

use Tygh\Registry;

/**
 * HookDispatcher — Mediator that dispatches POD platform events
 * to downstream addons in priority order.
 *
 * Checks addon status before calling, ensuring disabled addons are skipped.
 */
class HookDispatcher
{
    /**
     * Registered listeners: event_name => [ [addon_id, callable], ... ]
     *
     * @var array<string, array>
     */
    protected $listeners = [];

    /**
     * Addon call order (by priority).
     */
    protected static $addonOrder = [
        'vendor_capability',
        'marketplace_gateway',
        'order_pipeline',
        'distributor_wallet',
        'pod_designer',
        'pod_rendering',
        'pod_production',
        'factory_sfc',
        'exception_risk',
        'listing_assistant',
    ];

    /**
     * Dispatch an event to all registered downstream addons.
     *
     * @param string $event   Event name (e.g., 'order_placed', 'order_status_changed')
     * @param array  $payload Event data
     */
    public function dispatch(string $event, array $payload = []): void
    {
        $this->log("Dispatching event: {$event}");

        // Call addon-specific handlers in priority order
        foreach (self::$addonOrder as $addon_id) {
            if (!$this->isAddonActive($addon_id)) {
                continue;
            }

            $fn = 'fn_' . $addon_id . '_pod_event_' . $event;
            if (function_exists($fn)) {
                $this->log("  -> {$fn}()");
                call_user_func($fn, $payload);
            }
        }

        // Call registered listeners
        if (!empty($this->listeners[$event])) {
            foreach ($this->listeners[$event] as $listener) {
                if ($this->isAddonActive($listener['addon_id'])) {
                    $this->log("  -> listener: {$listener['addon_id']}");
                    call_user_func($listener['callable'], $payload);
                }
            }
        }
    }

    /**
     * Register a listener for a specific event.
     *
     * @param string   $event
     * @param string   $addon_id
     * @param callable $callable
     */
    public function on(string $event, string $addon_id, callable $callable): void
    {
        $this->listeners[$event][] = [
            'addon_id' => $addon_id,
            'callable' => $callable,
        ];
    }

    /**
     * Check if an addon is installed and active.
     *
     * @param string $addon_id
     * @return bool
     */
    protected function isAddonActive(string $addon_id): bool
    {
        $status = Registry::get('addons.' . $addon_id . '.status');
        return $status === 'A' || $status === 'active';
    }

    /**
     * Log a debug message if debug_logging is enabled.
     *
     * @param string $message
     */
    protected function log(string $message): void
    {
        if (Registry::get('addons.platform_core.debug_logging') !== 'Y') {
            return;
        }

        fn_log_event('general', 'runtime', [
            'message' => '[POD Platform] ' . $message,
        ]);
    }
}
