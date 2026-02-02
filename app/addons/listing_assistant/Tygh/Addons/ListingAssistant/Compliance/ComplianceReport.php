<?php
/**************************************************************************
 *                                                                        *
 *  Listing Assistant - ComplianceReport                                  *
 *  Value object representing a compliance check result.                  *
 *                                                                        *
 **************************************************************************/

namespace Tygh\Addons\ListingAssistant\Compliance;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

class ComplianceReport
{
    /** @var bool Overall pass/fail status. */
    protected $passed;

    /**
     * @var array Array of rule results. Each entry:
     *   [
     *     'rule'     => string,  // Rule identifier
     *     'passed'   => bool,    // Whether this rule passed
     *     'message'  => string,  // Human-readable message
     *     'source'   => string,  // Rule source (e.g. "etsy_policy", "shopify_guidelines")
     *     'severity' => string,  // error, warning, info
     *   ]
     */
    protected $rules;

    /**
     * @param bool  $passed Overall pass status.
     * @param array $rules  Array of rule check results.
     */
    public function __construct($passed, array $rules = [])
    {
        $this->passed = (bool) $passed;
        $this->rules = $rules;
    }

    /**
     * Whether the overall compliance check passed.
     *
     * @return bool
     */
    public function isPassed()
    {
        return $this->passed;
    }

    /**
     * Get all rule results.
     *
     * @return array
     */
    public function getRules()
    {
        return $this->rules;
    }

    /**
     * Get only failed rules.
     *
     * @return array
     */
    public function getFailedRules()
    {
        return array_filter($this->rules, function ($rule) {
            return !$rule['passed'];
        });
    }

    /**
     * Get rules by severity.
     *
     * @param string $severity Severity level: error, warning, info.
     *
     * @return array
     */
    public function getRulesBySeverity($severity)
    {
        return array_filter($this->rules, function ($rule) use ($severity) {
            return $rule['severity'] === $severity;
        });
    }

    /**
     * Convert to array representation.
     *
     * @return array
     */
    public function toArray()
    {
        return [
            'passed' => $this->passed,
            'rules'  => $this->rules,
            'summary' => [
                'total'    => count($this->rules),
                'passed'   => count(array_filter($this->rules, function ($r) { return $r['passed']; })),
                'failed'   => count(array_filter($this->rules, function ($r) { return !$r['passed']; })),
                'errors'   => count($this->getRulesBySeverity('error')),
                'warnings' => count($this->getRulesBySeverity('warning')),
            ],
        ];
    }

    /**
     * Convert to JSON string.
     *
     * @return string
     */
    public function toJson()
    {
        return json_encode($this->toArray(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }
}
