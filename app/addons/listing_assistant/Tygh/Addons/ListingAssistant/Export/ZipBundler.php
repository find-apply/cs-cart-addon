<?php
/**************************************************************************
 *                                                                        *
 *  Listing Assistant - ZipBundler                                        *
 *  Creates organized ZIP bundles from listing drafts.                    *
 *                                                                        *
 **************************************************************************/

namespace Tygh\Addons\ListingAssistant\Export;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

use Tygh\Tygh;
use Tygh\Addons\ListingAssistant\Repository;

class ZipBundler
{
    /**
     * Bundle a listing draft into a ZIP file.
     *
     * Creates an organized ZIP containing:
     *   - listing_data.json (structured data)
     *   - description.html (formatted description)
     *   - tags.txt (one tag per line)
     *   - images/ (directory of associated images)
     *
     * @param int $draft_id Listing draft ID.
     *
     * @return string File path to the created ZIP.
     *
     * @throws \RuntimeException If ZIP creation fails.
     */
    public function bundle($draft_id)
    {
        /** @var Repository $repository */
        $repository = Tygh::$app['addons.listing_assistant.repository'];

        $draft = $repository->getDraft($draft_id);

        if (empty($draft)) {
            throw new \RuntimeException('Draft not found: ' . $draft_id);
        }

        $assets = $repository->getAssets($draft_id);

        // Create temporary directory for the bundle
        $temp_dir = fn_get_cache_path(false) . 'listing_assistant/';
        fn_mkdir($temp_dir);

        $zip_filename = 'listing_draft_' . $draft_id . '_' . date('Ymd_His') . '.zip';
        $zip_path = $temp_dir . $zip_filename;

        $zip = new \ZipArchive();
        $result = $zip->open($zip_path, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);

        if ($result !== true) {
            throw new \RuntimeException('Failed to create ZIP file: ' . $zip_path);
        }

        // 1. Add listing_data.json
        $listing_data = $this->buildListingJson($draft);
        $zip->addFromString('listing_data.json', json_encode($listing_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        // 2. Add description.html
        if (!empty($draft['description'])) {
            $html = $this->wrapDescriptionHtml($draft['description'], $draft['selected_title']);
            $zip->addFromString('description.html', $html);
        }

        // 3. Add tags.txt
        if (!empty($draft['tags']) && is_array($draft['tags'])) {
            $tags_content = implode("\n", $draft['tags']);
            $zip->addFromString('tags.txt', $tags_content);
        }

        // 4. Add images
        if (!empty($assets)) {
            $zip->addEmptyDir('images');
            $image_index = 1;
            foreach ($assets as $asset) {
                if (!empty($asset['file_url'])) {
                    $ext = pathinfo($asset['file_url'], PATHINFO_EXTENSION) ?: 'jpg';
                    $image_name = sprintf('images/image_%02d.%s', $image_index, $ext);

                    // Try to read the file content
                    $content = $this->fetchImageContent($asset['file_url']);
                    if ($content !== false) {
                        $zip->addFromString($image_name, $content);
                        $image_index++;
                    }
                }
            }
        }

        // Also add images from the draft's image_assets field
        if (!empty($draft['image_assets']) && is_array($draft['image_assets'])) {
            if (empty($assets)) {
                $zip->addEmptyDir('images');
            }
            $image_index = count($assets) + 1;
            foreach ($draft['image_assets'] as $img) {
                $url = is_array($img) ? (isset($img['url']) ? $img['url'] : '') : $img;
                if (!empty($url)) {
                    $ext = pathinfo($url, PATHINFO_EXTENSION) ?: 'jpg';
                    $image_name = sprintf('images/image_%02d.%s', $image_index, $ext);
                    $content = $this->fetchImageContent($url);
                    if ($content !== false) {
                        $zip->addFromString($image_name, $content);
                        $image_index++;
                    }
                }
            }
        }

        $zip->close();

        return $zip_path;
    }

    /**
     * Build the structured JSON data for the listing.
     *
     * @param array $draft Draft data.
     *
     * @return array
     */
    protected function buildListingJson(array $draft)
    {
        return [
            'listing_draft_id' => $draft['listing_draft_id'],
            'channel'          => $draft['channel'],
            'locale'           => $draft['locale'],
            'title'            => $draft['selected_title'],
            'title_candidates' => $draft['title_candidates'],
            'description'      => strip_tags($draft['description']),
            'tags'             => $draft['tags'],
            'seo_keywords'     => $draft['seo_keywords'],
            'bullet_points'    => $draft['bullet_points'],
            'options_variants' => $draft['options_variants'],
            'status'           => $draft['status'],
            'ai_model_used'    => $draft['ai_model_used'],
            'exported_at'      => date('Y-m-d H:i:s'),
        ];
    }

    /**
     * Wrap description in a basic HTML document.
     *
     * @param string $description HTML description content.
     * @param string $title       Product title.
     *
     * @return string Full HTML document.
     */
    protected function wrapDescriptionHtml($description, $title)
    {
        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{$title}</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; max-width: 800px; margin: 0 auto; padding: 20px; color: #333; }
        h2, h3, h4 { color: #222; }
        ul { padding-left: 20px; }
        li { margin-bottom: 5px; }
    </style>
</head>
<body>
{$description}
</body>
</html>
HTML;
    }

    /**
     * Fetch image content from a URL or file path.
     *
     * @param string $url Image URL or path.
     *
     * @return string|false Image content or false on failure.
     */
    protected function fetchImageContent($url)
    {
        // If it is a local file path
        if (strpos($url, 'http') !== 0) {
            $local_path = rtrim(DIR_ROOT, '/') . '/' . ltrim($url, '/');
            if (file_exists($local_path)) {
                return file_get_contents($local_path);
            }
            return false;
        }

        // Remote URL
        $context = stream_context_create([
            'http' => [
                'timeout' => 10,
                'user_agent' => 'ListingAssistant/1.0',
            ],
        ]);

        $content = @file_get_contents($url, false, $context);

        return $content !== false ? $content : false;
    }
}
