<?php
/**************************************************************************
 *                                                                        *
 *  Listing Assistant - DraftStatuses Enum                                *
 *  Constants for listing draft lifecycle statuses.                       *
 *                                                                        *
 **************************************************************************/

namespace Tygh\Enum\Addons\ListingAssistant;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

class DraftStatuses
{
    const DRAFT              = 'draft';
    const READY              = 'ready';
    const EXPORTED           = 'exported';
    const PUBLISHED_EXTERNAL = 'published_external';
    const ABANDONED          = 'abandoned';

    /**
     * Get all valid status constants.
     *
     * @return array
     */
    public static function getAll()
    {
        return [
            self::DRAFT,
            self::READY,
            self::EXPORTED,
            self::PUBLISHED_EXTERNAL,
            self::ABANDONED,
        ];
    }

    /**
     * Get status display names.
     *
     * @return array Keyed by status constant.
     */
    public static function getNames()
    {
        return [
            self::DRAFT              => 'Draft',
            self::READY              => 'Ready',
            self::EXPORTED           => 'Exported',
            self::PUBLISHED_EXTERNAL => 'Published (External)',
            self::ABANDONED          => 'Abandoned',
        ];
    }

    /**
     * Check if a status value is valid.
     *
     * @param string $status Status to check.
     *
     * @return bool
     */
    public static function isValid($status)
    {
        return in_array($status, self::getAll(), true);
    }
}
