<?php
/**************************************************************************
 *                                                                        *
 *  Listing Assistant - ResponseParser                                    *
 *  Parses structured LLM output into usable data structures.             *
 *                                                                        *
 **************************************************************************/

namespace Tygh\Addons\ListingAssistant\Ai;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

class ResponseParser
{
    /**
     * Parse LLM response into 5 title variants.
     *
     * Expected format:
     *   SEO_OPTIMIZED: ...
     *   CONVERSION_FOCUSED: ...
     *   PLATFORM_NATIVE: ...
     *   SHORT: ...
     *   LONG: ...
     *
     * @param string $response Raw LLM response text.
     *
     * @return array Keyed array of title variants.
     */
    public function parseTitles($response)
    {
        $titles = [];
        $mapping = [
            'SEO_OPTIMIZED'     => 'seo_optimized',
            'CONVERSION_FOCUSED'=> 'conversion_focused',
            'PLATFORM_NATIVE'   => 'platform_native',
            'SHORT'             => 'short',
            'LONG'              => 'long',
        ];

        $lines = preg_split('/\r?\n/', $response);

        foreach ($lines as $line) {
            $line = trim($line);
            if (empty($line)) {
                continue;
            }

            foreach ($mapping as $label => $key) {
                // Match patterns like "SEO_OPTIMIZED: Title text" or "1. SEO_OPTIMIZED: Title text"
                $pattern = '/^(?:\d+[\.\)]\s*)?(' . preg_quote($label, '/') . ')\s*[:]\s*(.+)$/i';
                if (preg_match($pattern, $line, $matches)) {
                    $title = trim($matches[2], '"\'');
                    $titles[$key] = $title;
                    break;
                }
            }
        }

        // Fill missing variants with empty strings
        foreach ($mapping as $label => $key) {
            if (!isset($titles[$key])) {
                $titles[$key] = '';
            }
        }

        return $titles;
    }

    /**
     * Parse LLM response into a clean description string.
     *
     * @param string $response Raw LLM response text.
     *
     * @return string Cleaned HTML description.
     */
    public function parseDescription($response)
    {
        $description = trim($response);

        // Remove markdown code block wrappers if present
        $description = preg_replace('/^```html?\s*/i', '', $description);
        $description = preg_replace('/\s*```\s*$/', '', $description);

        // Convert markdown-style headers to HTML if not already HTML
        if (strpos($description, '<') === false) {
            $description = $this->markdownToBasicHtml($description);
        }

        // Clean up any double spacing or excessive whitespace
        $description = preg_replace('/\n{3,}/', "\n\n", $description);

        return trim($description);
    }

    /**
     * Parse LLM response into a list of tags.
     *
     * @param string $response Raw LLM response text.
     *
     * @return array Array of tag strings.
     */
    public function parseTags($response)
    {
        $tags = [];
        $lines = preg_split('/\r?\n/', $response);

        foreach ($lines as $line) {
            $line = trim($line);

            // Skip empty lines
            if (empty($line)) {
                continue;
            }

            // Remove common list prefixes: "1. ", "- ", "* ", "#"
            $line = preg_replace('/^(?:\d+[\.\)]\s*|[-*]\s*|#\s*)/', '', $line);
            $line = trim($line, '"\'');

            // Skip header-like lines
            if (preg_match('/^(tags?|output|result|here are)/i', $line)) {
                continue;
            }

            // Handle comma-separated tags on a single line
            if (strpos($line, ',') !== false) {
                $parts = explode(',', $line);
                foreach ($parts as $part) {
                    $part = trim($part, " \t\n\r\"'");
                    if (!empty($part) && mb_strlen($part) >= 2) {
                        $tags[] = $part;
                    }
                }
            } else {
                $line = trim($line);
                if (!empty($line) && mb_strlen($line) >= 2) {
                    $tags[] = $line;
                }
            }
        }

        return array_values(array_unique($tags));
    }

    /**
     * Parse LLM response into category path suggestions.
     *
     * @param string $response Raw LLM response text.
     *
     * @return array Array of category path strings.
     */
    public function parseCategories($response)
    {
        $categories = [];
        $lines = preg_split('/\r?\n/', $response);

        foreach ($lines as $line) {
            $line = trim($line);

            if (empty($line)) {
                continue;
            }

            // Remove numbering and bullet prefixes
            $line = preg_replace('/^(?:\d+[\.\)]\s*|[-*]\s*)/', '', $line);
            $line = trim($line, '"\'');

            // A category path should contain " > " separator
            if (strpos($line, '>') !== false) {
                $categories[] = trim($line);
            }
        }

        return array_values(array_unique($categories));
    }

    /**
     * Convert basic markdown formatting to HTML.
     *
     * @param string $text Markdown text.
     *
     * @return string HTML text.
     */
    protected function markdownToBasicHtml($text)
    {
        // Headers
        $text = preg_replace('/^### (.+)$/m', '<h4>$1</h4>', $text);
        $text = preg_replace('/^## (.+)$/m', '<h3>$1</h3>', $text);
        $text = preg_replace('/^# (.+)$/m', '<h2>$1</h2>', $text);

        // Bold
        $text = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $text);

        // Italic
        $text = preg_replace('/\*(.+?)\*/', '<em>$1</em>', $text);

        // Bullet lists
        $lines = explode("\n", $text);
        $in_list = false;
        $result = [];

        foreach ($lines as $line) {
            if (preg_match('/^[-*]\s+(.+)$/', trim($line), $m)) {
                if (!$in_list) {
                    $result[] = '<ul>';
                    $in_list = true;
                }
                $result[] = '  <li>' . $m[1] . '</li>';
            } else {
                if ($in_list) {
                    $result[] = '</ul>';
                    $in_list = false;
                }
                if (!empty(trim($line)) && strpos($line, '<h') !== 0) {
                    $result[] = '<p>' . trim($line) . '</p>';
                } else {
                    $result[] = $line;
                }
            }
        }

        if ($in_list) {
            $result[] = '</ul>';
        }

        return implode("\n", $result);
    }
}
