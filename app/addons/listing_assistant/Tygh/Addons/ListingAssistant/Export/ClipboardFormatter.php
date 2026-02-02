<?php
/**************************************************************************
 *                                                                        *
 *  Listing Assistant - ClipboardFormatter                                *
 *  Formats listing draft fields for clipboard copy operations.           *
 *                                                                        *
 **************************************************************************/

namespace Tygh\Addons\ListingAssistant\Export;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

class ClipboardFormatter
{
    /**
     * Format a single field or all fields for clipboard copy.
     *
     * @param string $field_name Field name to format, or 'all' for complete listing.
     * @param mixed  $value      Field value or full draft data array.
     *
     * @return string Formatted plain text suitable for clipboard.
     */
    public function formatField($field_name, $value)
    {
        if ($field_name === 'all' && is_array($value)) {
            return $this->formatAll($value);
        }

        switch ($field_name) {
            case 'title':
            case 'selected_title':
                return $this->formatTitle($value);

            case 'description':
                return $this->formatDescription($value);

            case 'tags':
                return $this->formatTags($value);

            case 'bullet_points':
                return $this->formatBulletPoints($value);

            case 'seo_keywords':
                return $this->formatSeoKeywords($value);

            default:
                return is_array($value) ? json_encode($value, JSON_PRETTY_PRINT) : (string) $value;
        }
    }

    /**
     * Format the complete draft as plain text.
     *
     * @param array $draft Full draft data.
     *
     * @return string
     */
    protected function formatAll(array $draft)
    {
        $parts = [];

        $parts[] = "=== LISTING DRAFT ===";
        $parts[] = "";

        if (!empty($draft['selected_title'])) {
            $parts[] = "TITLE:";
            $parts[] = $draft['selected_title'];
            $parts[] = "";
        }

        if (!empty($draft['description'])) {
            $parts[] = "DESCRIPTION:";
            $parts[] = $this->formatDescription($draft['description']);
            $parts[] = "";
        }

        if (!empty($draft['tags']) && is_array($draft['tags'])) {
            $parts[] = "TAGS:";
            $parts[] = $this->formatTags($draft['tags']);
            $parts[] = "";
        }

        if (!empty($draft['bullet_points']) && is_array($draft['bullet_points'])) {
            $parts[] = "BULLET POINTS:";
            $parts[] = $this->formatBulletPoints($draft['bullet_points']);
            $parts[] = "";
        }

        if (!empty($draft['seo_keywords']) && is_array($draft['seo_keywords'])) {
            $parts[] = "SEO KEYWORDS:";
            $parts[] = $this->formatSeoKeywords($draft['seo_keywords']);
            $parts[] = "";
        }

        if (!empty($draft['channel'])) {
            $parts[] = "CHANNEL: " . strtoupper($draft['channel']);
        }

        if (!empty($draft['status'])) {
            $parts[] = "STATUS: " . strtoupper($draft['status']);
        }

        $parts[] = "";
        $parts[] = "=== END LISTING DRAFT ===";

        return implode("\n", $parts);
    }

    /**
     * Format title for clipboard.
     *
     * @param mixed $value Title string.
     *
     * @return string
     */
    protected function formatTitle($value)
    {
        return trim((string) $value);
    }

    /**
     * Format description: strip HTML, preserve structure.
     *
     * @param mixed $value HTML description.
     *
     * @return string Plain text description.
     */
    protected function formatDescription($value)
    {
        $text = (string) $value;

        // Convert HTML line breaks and block elements to newlines
        $text = preg_replace('/<br\s*\/?>/i', "\n", $text);
        $text = preg_replace('/<\/(p|div|h[1-6]|li)>/i', "\n", $text);
        $text = preg_replace('/<(h[1-6])[^>]*>/i', "\n--- ", $text);
        $text = preg_replace('/<li[^>]*>/i', "  - ", $text);

        // Strip remaining HTML tags
        $text = strip_tags($text);

        // Clean up whitespace
        $text = preg_replace('/\n{3,}/', "\n\n", $text);
        $text = preg_replace('/[ \t]+/', ' ', $text);

        return trim($text);
    }

    /**
     * Format tags as comma-separated list.
     *
     * @param mixed $value Tags array.
     *
     * @return string
     */
    protected function formatTags($value)
    {
        if (!is_array($value)) {
            return (string) $value;
        }

        return implode(', ', $value);
    }

    /**
     * Format bullet points as a list.
     *
     * @param mixed $value Bullet points array.
     *
     * @return string
     */
    protected function formatBulletPoints($value)
    {
        if (!is_array($value)) {
            return (string) $value;
        }

        $lines = [];
        foreach ($value as $point) {
            $lines[] = "- " . trim($point);
        }

        return implode("\n", $lines);
    }

    /**
     * Format SEO keywords as comma-separated list.
     *
     * @param mixed $value Keywords array.
     *
     * @return string
     */
    protected function formatSeoKeywords($value)
    {
        if (!is_array($value)) {
            return (string) $value;
        }

        return implode(', ', $value);
    }
}
