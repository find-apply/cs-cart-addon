<?php

namespace Tygh\Addons\PlatformCore;

use Tygh\Registry;

/**
 * POD Platform configuration helper.
 */
class Config
{
    /**
     * Get the current POD mode (phase1 or phase2).
     *
     * @return string
     */
    public function getMode(): string
    {
        return Registry::get('addons.platform_core.pod_mode') ?: 'phase1';
    }

    /**
     * Check if currently in Phase-2 mode.
     *
     * @return bool
     */
    public function isPhase2(): bool
    {
        return $this->getMode() === 'phase2';
    }

    /**
     * Check if debug logging is enabled.
     *
     * @return bool
     */
    public function isDebugEnabled(): bool
    {
        return Registry::get('addons.platform_core.debug_logging') === 'Y';
    }

    /**
     * Check if a specific POD addon is active.
     *
     * @param string $addon_id
     * @return bool
     */
    public function isAddonActive(string $addon_id): bool
    {
        $status = Registry::get('addons.' . $addon_id . '.status');
        return $status === 'A' || $status === 'active';
    }
}
