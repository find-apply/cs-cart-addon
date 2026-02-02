<?php
/*****************************************************************************
 *                                                                           *
 *  AddressNormalizer — Converts platform-specific address formats           *
 *  to the CS-Cart standard address structure.                               *
 *                                                                           *
 *****************************************************************************/

namespace Tygh\Addons\MarketplaceGateway\Webhook;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

use Tygh\Enum\Addons\MarketplaceGateway\Platforms;

class AddressNormalizer
{
    /**
     * Normalize a platform-specific address to CS-Cart's standard format.
     *
     * CS-Cart address format:
     *   firstname, lastname, address, address_2, city, county,
     *   state, country, zipcode, phone
     *
     * @param string $platform Platform identifier
     * @param array  $address  Platform-specific address data
     * @return array Normalized address in CS-Cart format
     */
    public function normalize($platform, array $address)
    {
        switch ($platform) {
            case Platforms::SHOPIFY:
                return $this->normalizeShopify($address);

            case Platforms::TIKTOK:
                return $this->normalizeTiktok($address);

            case Platforms::ETSY:
                return $this->normalizeEtsy($address);

            case Platforms::WOOCOMMERCE:
                return $this->normalizeWoocommerce($address);

            default:
                return $this->normalizeGeneric($address);
        }
    }

    /**
     * Normalize Shopify address format.
     *
     * Shopify fields: first_name, last_name, address1, address2,
     * city, province, province_code, country_code, zip, phone
     *
     * @param array $address
     * @return array
     */
    protected function normalizeShopify(array $address)
    {
        return [
            'firstname' => !empty($address['first_name']) ? trim($address['first_name']) : '',
            'lastname'  => !empty($address['last_name']) ? trim($address['last_name']) : '',
            'address'   => !empty($address['address1']) ? trim($address['address1']) : '',
            'address_2' => !empty($address['address2']) ? trim($address['address2']) : '',
            'city'      => !empty($address['city']) ? trim($address['city']) : '',
            'county'    => '',
            'state'     => !empty($address['province_code']) ? trim($address['province_code']) : '',
            'country'   => !empty($address['country_code']) ? strtoupper(trim($address['country_code'])) : '',
            'zipcode'   => !empty($address['zip']) ? trim($address['zip']) : '',
            'phone'     => !empty($address['phone']) ? trim($address['phone']) : '',
        ];
    }

    /**
     * Normalize TikTok Shop address format.
     *
     * TikTok fields: name, phone_number, address_line1, address_line2,
     * city, state, zipcode, country, district
     *
     * @param array $address
     * @return array
     */
    protected function normalizeTiktok(array $address)
    {
        $name_parts = $this->splitName(!empty($address['name']) ? $address['name'] : '');

        return [
            'firstname' => $name_parts['firstname'],
            'lastname'  => $name_parts['lastname'],
            'address'   => !empty($address['address_line1']) ? trim($address['address_line1']) : '',
            'address_2' => !empty($address['address_line2']) ? trim($address['address_line2']) : '',
            'city'      => !empty($address['city']) ? trim($address['city']) : '',
            'county'    => !empty($address['district']) ? trim($address['district']) : '',
            'state'     => !empty($address['state']) ? trim($address['state']) : '',
            'country'   => !empty($address['country']) ? strtoupper(trim($address['country'])) : '',
            'zipcode'   => !empty($address['zipcode']) ? trim($address['zipcode']) : '',
            'phone'     => !empty($address['phone_number']) ? trim($address['phone_number']) : '',
        ];
    }

    /**
     * Normalize Etsy address format.
     *
     * Etsy fields: name, first_line, second_line, city, state, zip,
     * country_iso
     *
     * @param array $address
     * @return array
     */
    protected function normalizeEtsy(array $address)
    {
        $name_parts = $this->splitName(!empty($address['name']) ? $address['name'] : '');

        return [
            'firstname' => $name_parts['firstname'],
            'lastname'  => $name_parts['lastname'],
            'address'   => !empty($address['first_line']) ? trim($address['first_line']) : '',
            'address_2' => !empty($address['second_line']) ? trim($address['second_line']) : '',
            'city'      => !empty($address['city']) ? trim($address['city']) : '',
            'county'    => '',
            'state'     => !empty($address['state']) ? trim($address['state']) : '',
            'country'   => !empty($address['country_iso']) ? strtoupper(trim($address['country_iso'])) : '',
            'zipcode'   => !empty($address['zip']) ? trim($address['zip']) : '',
            'phone'     => '',
        ];
    }

    /**
     * Normalize WooCommerce address format.
     *
     * WooCommerce fields: first_name, last_name, address_1, address_2,
     * city, state, postcode, country, phone
     *
     * @param array $address
     * @return array
     */
    protected function normalizeWoocommerce(array $address)
    {
        return [
            'firstname' => !empty($address['first_name']) ? trim($address['first_name']) : '',
            'lastname'  => !empty($address['last_name']) ? trim($address['last_name']) : '',
            'address'   => !empty($address['address_1']) ? trim($address['address_1']) : '',
            'address_2' => !empty($address['address_2']) ? trim($address['address_2']) : '',
            'city'      => !empty($address['city']) ? trim($address['city']) : '',
            'county'    => '',
            'state'     => !empty($address['state']) ? trim($address['state']) : '',
            'country'   => !empty($address['country']) ? strtoupper(trim($address['country'])) : '',
            'zipcode'   => !empty($address['postcode']) ? trim($address['postcode']) : '',
            'phone'     => !empty($address['phone']) ? trim($address['phone']) : '',
        ];
    }

    /**
     * Generic address normalizer for unknown platforms.
     *
     * @param array $address
     * @return array
     */
    protected function normalizeGeneric(array $address)
    {
        return [
            'firstname' => !empty($address['firstname']) ? trim($address['firstname']) : (!empty($address['first_name']) ? trim($address['first_name']) : ''),
            'lastname'  => !empty($address['lastname']) ? trim($address['lastname']) : (!empty($address['last_name']) ? trim($address['last_name']) : ''),
            'address'   => !empty($address['address']) ? trim($address['address']) : (!empty($address['address1']) ? trim($address['address1']) : ''),
            'address_2' => !empty($address['address_2']) ? trim($address['address_2']) : (!empty($address['address2']) ? trim($address['address2']) : ''),
            'city'      => !empty($address['city']) ? trim($address['city']) : '',
            'county'    => !empty($address['county']) ? trim($address['county']) : '',
            'state'     => !empty($address['state']) ? trim($address['state']) : '',
            'country'   => !empty($address['country']) ? strtoupper(trim($address['country'])) : '',
            'zipcode'   => !empty($address['zipcode']) ? trim($address['zipcode']) : (!empty($address['zip']) ? trim($address['zip']) : ''),
            'phone'     => !empty($address['phone']) ? trim($address['phone']) : '',
        ];
    }

    /**
     * Split a full name string into firstname and lastname.
     *
     * @param string $full_name
     * @return array ['firstname' => string, 'lastname' => string]
     */
    protected function splitName($full_name)
    {
        $full_name = trim($full_name);

        if (empty($full_name)) {
            return ['firstname' => '', 'lastname' => ''];
        }

        $parts = preg_split('/\s+/', $full_name, 2);

        return [
            'firstname' => $parts[0],
            'lastname'  => isset($parts[1]) ? $parts[1] : '',
        ];
    }
}
