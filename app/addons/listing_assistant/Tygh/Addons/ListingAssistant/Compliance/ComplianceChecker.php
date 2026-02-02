<?php
/**************************************************************************
 *                                                                        *
 *  Listing Assistant - ComplianceChecker                                 *
 *  Validates listing drafts against platform-specific rules.             *
 *                                                                        *
 **************************************************************************/

namespace Tygh\Addons\ListingAssistant\Compliance;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

class ComplianceChecker
{
    /** @var PlatformRules */
    protected $platform_rules;

    /**
     * @param PlatformRules $platform_rules
     */
    public function __construct(PlatformRules $platform_rules)
    {
        $this->platform_rules = $platform_rules;
    }

    /**
     * Run compliance checks on a draft against channel rules.
     *
     * Checks: prohibited words, field completeness, image specs,
     * title length, description length.
     *
     * @param array  $draft_data Draft data array.
     * @param string $channel    Target sales channel.
     *
     * @return ComplianceReport
     */
    public function check(array $draft_data, $channel)
    {
        $rules = $this->platform_rules->getRules($channel);
        $source = isset($rules['source']) ? $rules['source'] : 'general_guidelines';
        $results = [];

        // 1. Title required check
        if (!empty($rules['title_required'])) {
            $has_title = !empty($draft_data['selected_title']);
            $results[] = [
                'rule'     => 'title_required',
                'passed'   => $has_title,
                'message'  => $has_title
                    ? 'Title is present'
                    : 'Title is required but missing',
                'source'   => $source,
                'severity' => $has_title ? 'info' : 'error',
            ];
        }

        // 2. Title length check
        if (!empty($rules['title_max_length']) && !empty($draft_data['selected_title'])) {
            $title_len = mb_strlen($draft_data['selected_title']);
            $max = $rules['title_max_length'];
            $passed = $title_len <= $max;
            $results[] = [
                'rule'     => 'title_length',
                'passed'   => $passed,
                'message'  => $passed
                    ? "Title length ({$title_len}) is within the {$max} character limit"
                    : "Title length ({$title_len}) exceeds the {$max} character limit",
                'source'   => $source,
                'severity' => $passed ? 'info' : 'error',
            ];
        }

        // 3. Description required check
        if (!empty($rules['description_required'])) {
            $has_desc = !empty($draft_data['description']);
            $results[] = [
                'rule'     => 'description_required',
                'passed'   => $has_desc,
                'message'  => $has_desc
                    ? 'Description is present'
                    : 'Description is required but missing',
                'source'   => $source,
                'severity' => $has_desc ? 'info' : 'error',
            ];
        }

        // 4. Description minimum length check
        if (!empty($rules['description_min_length']) && !empty($draft_data['description'])) {
            $desc_len = mb_strlen(strip_tags($draft_data['description']));
            $min = $rules['description_min_length'];
            $passed = $desc_len >= $min;
            $results[] = [
                'rule'     => 'description_min_length',
                'passed'   => $passed,
                'message'  => $passed
                    ? "Description length ({$desc_len}) meets the minimum of {$min} characters"
                    : "Description length ({$desc_len}) is below the minimum of {$min} characters",
                'source'   => $source,
                'severity' => $passed ? 'info' : 'warning',
            ];
        }

        // 5. Image count check
        if (isset($rules['min_images'])) {
            $image_count = 0;
            if (!empty($draft_data['image_assets']) && is_array($draft_data['image_assets'])) {
                $image_count = count($draft_data['image_assets']);
            }

            $min_images = $rules['min_images'];
            $passed = $image_count >= $min_images;
            $results[] = [
                'rule'     => 'min_images',
                'passed'   => $passed,
                'message'  => $passed
                    ? "Image count ({$image_count}) meets the minimum of {$min_images}"
                    : "Image count ({$image_count}) is below the minimum of {$min_images}",
                'source'   => $source,
                'severity' => $passed ? 'info' : ($min_images > 0 ? 'error' : 'warning'),
            ];
        }

        if (isset($rules['max_images'])) {
            $image_count = 0;
            if (!empty($draft_data['image_assets']) && is_array($draft_data['image_assets'])) {
                $image_count = count($draft_data['image_assets']);
            }

            $max_images = $rules['max_images'];
            $passed = $image_count <= $max_images;
            $results[] = [
                'rule'     => 'max_images',
                'passed'   => $passed,
                'message'  => $passed
                    ? "Image count ({$image_count}) is within the {$max_images} limit"
                    : "Image count ({$image_count}) exceeds the {$max_images} limit",
                'source'   => $source,
                'severity' => $passed ? 'info' : 'warning',
            ];
        }

        // 6. Tag count check
        if (isset($rules['max_tags']) && !empty($draft_data['tags']) && is_array($draft_data['tags'])) {
            $tag_count = count($draft_data['tags']);
            $max_tags = $rules['max_tags'];
            $passed = $tag_count <= $max_tags;
            $results[] = [
                'rule'     => 'max_tags',
                'passed'   => $passed,
                'message'  => $passed
                    ? "Tag count ({$tag_count}) is within the {$max_tags} limit"
                    : "Tag count ({$tag_count}) exceeds the {$max_tags} limit",
                'source'   => $source,
                'severity' => $passed ? 'info' : 'error',
            ];
        }

        // 7. Tag individual length check (Etsy specific)
        if (isset($rules['tag_max_length']) && !empty($draft_data['tags']) && is_array($draft_data['tags'])) {
            $max_tag_len = $rules['tag_max_length'];
            $long_tags = [];
            foreach ($draft_data['tags'] as $tag) {
                if (mb_strlen($tag) > $max_tag_len) {
                    $long_tags[] = $tag;
                }
            }
            $passed = empty($long_tags);
            $results[] = [
                'rule'     => 'tag_length',
                'passed'   => $passed,
                'message'  => $passed
                    ? "All tags are within the {$max_tag_len} character limit"
                    : count($long_tags) . " tag(s) exceed the {$max_tag_len} character limit: " . implode(', ', array_slice($long_tags, 0, 3)),
                'source'   => $source,
                'severity' => $passed ? 'info' : 'warning',
            ];
        }

        // 8. Prohibited words check (title)
        if (!empty($rules['prohibited_words']) && !empty($draft_data['selected_title'])) {
            $found = $this->findProhibitedWords($draft_data['selected_title'], $rules['prohibited_words']);
            $passed = empty($found);
            $results[] = [
                'rule'     => 'prohibited_words_title',
                'passed'   => $passed,
                'message'  => $passed
                    ? 'No prohibited words found in title'
                    : 'Prohibited words found in title: ' . implode(', ', $found),
                'source'   => $source,
                'severity' => $passed ? 'info' : 'error',
            ];
        }

        // 9. Prohibited words check (description)
        if (!empty($rules['prohibited_words']) && !empty($draft_data['description'])) {
            $found = $this->findProhibitedWords($draft_data['description'], $rules['prohibited_words']);
            $passed = empty($found);
            $results[] = [
                'rule'     => 'prohibited_words_description',
                'passed'   => $passed,
                'message'  => $passed
                    ? 'No prohibited words found in description'
                    : 'Prohibited words found in description: ' . implode(', ', $found),
                'source'   => $source,
                'severity' => $passed ? 'info' : 'error',
            ];
        }

        // 10. Field completeness check
        $completeness = $this->checkFieldCompleteness($draft_data);
        $results[] = [
            'rule'     => 'field_completeness',
            'passed'   => $completeness['percentage'] >= 70,
            'message'  => "Listing is {$completeness['percentage']}% complete. Missing fields: "
                . (!empty($completeness['missing']) ? implode(', ', $completeness['missing']) : 'none'),
            'source'   => $source,
            'severity' => $completeness['percentage'] >= 70 ? 'info' : 'warning',
        ];

        // Determine overall pass status
        $overall_passed = true;
        foreach ($results as $result) {
            if (!$result['passed'] && $result['severity'] === 'error') {
                $overall_passed = false;
                break;
            }
        }

        return new ComplianceReport($overall_passed, $results);
    }

    /**
     * Find prohibited words in text.
     *
     * @param string $text             Text to search.
     * @param array  $prohibited_words List of prohibited words/phrases.
     *
     * @return array Found prohibited words.
     */
    protected function findProhibitedWords($text, array $prohibited_words)
    {
        $found = [];
        $text_lower = mb_strtolower($text);

        foreach ($prohibited_words as $word) {
            if (mb_strpos($text_lower, mb_strtolower($word)) !== false) {
                $found[] = $word;
            }
        }

        return $found;
    }

    /**
     * Check completeness of listing draft fields.
     *
     * @param array $draft_data Draft data.
     *
     * @return array ['percentage' => int, 'missing' => array]
     */
    protected function checkFieldCompleteness(array $draft_data)
    {
        $fields = [
            'selected_title' => 'Title',
            'description'    => 'Description',
            'tags'           => 'Tags',
            'image_assets'   => 'Images',
            'seo_keywords'   => 'SEO Keywords',
            'bullet_points'  => 'Bullet Points',
        ];

        $total = count($fields);
        $filled = 0;
        $missing = [];

        foreach ($fields as $key => $label) {
            if (!empty($draft_data[$key])) {
                if (is_array($draft_data[$key]) && count($draft_data[$key]) > 0) {
                    $filled++;
                } elseif (is_string($draft_data[$key]) && strlen(trim($draft_data[$key])) > 0) {
                    $filled++;
                } else {
                    $missing[] = $label;
                }
            } else {
                $missing[] = $label;
            }
        }

        $percentage = $total > 0 ? (int) round(($filled / $total) * 100) : 0;

        return [
            'percentage' => $percentage,
            'missing'    => $missing,
        ];
    }
}
