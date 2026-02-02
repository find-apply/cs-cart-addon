<?php
/*****************************************************************************
 *                                                                           *
 *  WebhookValidator — HMAC signature validation for incoming webhooks       *
 *                                                                           *
 *****************************************************************************/

namespace Tygh\Addons\MarketplaceGateway\Webhook;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

use Tygh\Enum\Addons\MarketplaceGateway\Platforms;
use Tygh\Registry;

class WebhookValidator
{
    /**
     * Validate the HMAC signature of an incoming webhook request.
     *
     * @param string $platform  Platform identifier (shopify, tiktok, etc.)
     * @param string $raw_body  The raw request body
     * @param array  $headers   HTTP request headers (normalized to lowercase keys)
     * @return bool True if HMAC is valid, false otherwise
     */
    public function validateHmac($platform, $raw_body, array $headers)
    {
        switch ($platform) {
            case Platforms::SHOPIFY:
                return $this->validateShopifyHmac($raw_body, $headers);

            case Platforms::TIKTOK:
                return $this->validateTiktokHmac($raw_body, $headers);

            default:
                // Unknown platforms fail validation by default
                return false;
        }
    }

    /**
     * Validate Shopify webhook HMAC-SHA256 signature.
     *
     * Shopify sends the HMAC as a Base64-encoded SHA-256 hash of the raw body
     * in the X-Shopify-Hmac-Sha256 header.
     *
     * @param string $raw_body
     * @param array  $headers
     * @return bool
     */
    protected function validateShopifyHmac($raw_body, array $headers)
    {
        $secret = $this->getSecret(Platforms::SHOPIFY);
        if (empty($secret)) {
            return false;
        }

        $header_key = 'x-shopify-hmac-sha256';
        $received_hmac = $this->getHeader($headers, $header_key);
        if (empty($received_hmac)) {
            return false;
        }

        $computed_hmac = base64_encode(
            hash_hmac('sha256', $raw_body, $secret, true)
        );

        return hash_equals($computed_hmac, $received_hmac);
    }

    /**
     * Validate TikTok Shop webhook HMAC signature.
     *
     * TikTok sends the HMAC as a hex-encoded SHA-256 hash of the raw body
     * in the X-TikTok-Hmac header.
     *
     * @param string $raw_body
     * @param array  $headers
     * @return bool
     */
    protected function validateTiktokHmac($raw_body, array $headers)
    {
        $secret = $this->getSecret(Platforms::TIKTOK);
        if (empty($secret)) {
            return false;
        }

        $header_key = 'x-tiktok-hmac';
        $received_hmac = $this->getHeader($headers, $header_key);
        if (empty($received_hmac)) {
            return false;
        }

        $computed_hmac = hash_hmac('sha256', $raw_body, $secret);

        return hash_equals($computed_hmac, $received_hmac);
    }

    /**
     * Retrieve the HMAC secret for a given platform from addon settings.
     *
     * @param string $platform
     * @return string
     */
    protected function getSecret($platform)
    {
        $setting_key = 'hmac_secret_' . $platform;

        return (string) Registry::get('addons.marketplace_gateway.' . $setting_key);
    }

    /**
     * Get a header value from the headers array, case-insensitive.
     *
     * @param array  $headers
     * @param string $name Header name in lowercase
     * @return string|null
     */
    protected function getHeader(array $headers, $name)
    {
        $name = strtolower($name);

        foreach ($headers as $key => $value) {
            if (strtolower($key) === $name) {
                return is_array($value) ? reset($value) : $value;
            }
        }

        return null;
    }
}
