<?php
/*****************************************************************************
 *                                                                           *
 *  WebhookResults — Processing result status constants                      *
 *                                                                           *
 *****************************************************************************/

namespace Tygh\Enum\Addons\MarketplaceGateway;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

class WebhookResults
{
    const SUCCESS          = 'success';
    const DUPLICATE        = 'duplicate';
    const INVALID_HMAC     = 'invalid_hmac';
    const PARSE_ERROR      = 'parse_error';
    const PROCESSING_ERROR = 'processing_error';

    /**
     * Returns all known result statuses.
     *
     * @return string[]
     */
    public static function getAll()
    {
        return [
            self::SUCCESS,
            self::DUPLICATE,
            self::INVALID_HMAC,
            self::PARSE_ERROR,
            self::PROCESSING_ERROR,
        ];
    }
}
