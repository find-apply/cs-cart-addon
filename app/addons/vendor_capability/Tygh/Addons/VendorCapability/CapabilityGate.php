<?php

namespace Tygh\Addons\VendorCapability;

use Tygh\Registry;

/**
 * CapabilityGate — three-layer security enforcement.
 *
 * Layer 2 (Controller/Route): checks capability before allowing dispatch.
 * Called at controller entry points and via fn_vc_gate() helper.
 */
class CapabilityGate
{
    /** @var CapabilityService */
    protected $service;

    public function __construct(CapabilityService $service)
    {
        $this->service = $service;
    }

    /**
     * Require a capability for a specific company.
     *
     * @param int    $company_id
     * @param string $cap         'can_sell' or 'can_fulfill'
     * @param array  $options     'redirect' => bool, 'notify' => bool
     * @return bool  True if capability is present
     */
    public function requireForCompany(int $company_id, string $cap, array $options = []): bool
    {
        if (!$this->isGateEnabled()) {
            return true;
        }

        if ($this->service->has($company_id, $cap)) {
            return true;
        }

        $this->deny($options);
        return false;
    }

    /**
     * Require a capability for the currently logged-in vendor.
     *
     * @param string $cap
     * @param array  $options
     * @return bool
     */
    public function requireCurrent(string $cap, array $options = []): bool
    {
        if (!$this->isGateEnabled()) {
            return true;
        }

        $company_id = $this->getCurrentCompanyId();
        if ($company_id <= 0) {
            // Admin or non-vendor context — gates don't apply
            return true;
        }

        return $this->requireForCompany($company_id, $cap, $options);
    }

    /**
     * Require that the given company matches the expected company.
     *
     * Used to enforce actor identity — e.g., seller can only see their own orders.
     *
     * @param int   $company_id
     * @param int   $expected_company_id
     * @param array $options
     * @return bool
     */
    public function requireActorMatch(int $company_id, int $expected_company_id, array $options = []): bool
    {
        if (!$this->isGateEnabled()) {
            return true;
        }

        if ($company_id === $expected_company_id) {
            return true;
        }

        $this->deny($options);
        return false;
    }

    /**
     * Handle a denied gate — set notification and/or redirect.
     *
     * @param array $options
     */
    protected function deny(array $options = []): void
    {
        $notify = $options['notify'] ?? true;
        $redirect = $options['redirect'] ?? false;

        if ($notify) {
            fn_set_notification('E', __('error'), __('access_denied'));
        }

        if ($redirect) {
            fn_redirect(fn_url(''));
        }
    }

    /**
     * Check if capability gates are enabled via addon settings.
     *
     * @return bool
     */
    protected function isGateEnabled(): bool
    {
        return Registry::get('addons.vendor_capability.enable_capability_gates') === 'Y';
    }

    /**
     * Get the company_id of the currently authenticated vendor.
     *
     * @return int  0 if admin or no vendor context
     */
    protected function getCurrentCompanyId(): int
    {
        if (fn_allowed_for('MULTIVENDOR')) {
            return (int) Registry::get('runtime.company_id');
        }

        return 0;
    }
}
