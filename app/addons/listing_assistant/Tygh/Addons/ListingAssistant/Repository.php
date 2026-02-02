<?php
/**************************************************************************
 *                                                                        *
 *  Listing Assistant - Repository                                        *
 *  Database access layer for drafts and assets.                          *
 *                                                                        *
 **************************************************************************/

namespace Tygh\Addons\ListingAssistant;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

class Repository
{
    /**
     * Insert a new listing draft.
     *
     * @param array $data Draft data.
     *
     * @return int The new listing_draft_id.
     */
    public function createDraft(array $data)
    {
        $data['created_at'] = TIME;
        $data['updated_at'] = TIME;

        if (isset($data['title_candidates']) && is_array($data['title_candidates'])) {
            $data['title_candidates'] = json_encode($data['title_candidates']);
        }
        if (isset($data['tags']) && is_array($data['tags'])) {
            $data['tags'] = json_encode($data['tags']);
        }
        if (isset($data['options_variants']) && is_array($data['options_variants'])) {
            $data['options_variants'] = json_encode($data['options_variants']);
        }
        if (isset($data['image_assets']) && is_array($data['image_assets'])) {
            $data['image_assets'] = json_encode($data['image_assets']);
        }
        if (isset($data['image_sequence']) && is_array($data['image_sequence'])) {
            $data['image_sequence'] = json_encode($data['image_sequence']);
        }
        if (isset($data['compliance_report']) && is_array($data['compliance_report'])) {
            $data['compliance_report'] = json_encode($data['compliance_report']);
        }
        if (isset($data['seo_keywords']) && is_array($data['seo_keywords'])) {
            $data['seo_keywords'] = json_encode($data['seo_keywords']);
        }
        if (isset($data['bullet_points']) && is_array($data['bullet_points'])) {
            $data['bullet_points'] = json_encode($data['bullet_points']);
        }

        $draft_id = db_query("INSERT INTO ?:pod_listing_drafts ?e", $data);

        return (int) $draft_id;
    }

    /**
     * Get a single draft by ID.
     *
     * @param int $draft_id Listing draft ID.
     *
     * @return array|null
     */
    public function getDraft($draft_id)
    {
        $draft = db_get_row(
            "SELECT * FROM ?:pod_listing_drafts WHERE listing_draft_id = ?i",
            $draft_id
        );

        if (empty($draft)) {
            return null;
        }

        return $this->decodeDraftJsonFields($draft);
    }

    /**
     * Get drafts list with filters and pagination.
     *
     * @param array $params Filtering parameters:
     *   - merchant_id (int)
     *   - channel (string)
     *   - status (string)
     *   - page (int)
     *   - items_per_page (int)
     *   - sort_by (string)
     *   - sort_order (string)
     *
     * @return array ['drafts' => array, 'params' => array]
     */
    public function getDrafts(array $params = [])
    {
        $default_params = [
            'page' => 1,
            'items_per_page' => 20,
            'sort_by' => 'updated_at',
            'sort_order' => 'desc',
        ];

        $params = array_merge($default_params, $params);

        $condition = '';

        if (!empty($params['merchant_id'])) {
            $condition .= db_quote(" AND merchant_id = ?i", $params['merchant_id']);
        }

        if (!empty($params['channel'])) {
            $condition .= db_quote(" AND channel = ?s", $params['channel']);
        }

        if (!empty($params['status'])) {
            $condition .= db_quote(" AND status = ?s", $params['status']);
        }

        if (!empty($params['sellable_product_id'])) {
            $condition .= db_quote(" AND sellable_product_id = ?i", $params['sellable_product_id']);
        }

        $sort_by = in_array($params['sort_by'], ['created_at', 'updated_at', 'status', 'channel'])
            ? $params['sort_by']
            : 'updated_at';
        $sort_order = strtoupper($params['sort_order']) === 'ASC' ? 'ASC' : 'DESC';

        $total = db_get_field(
            "SELECT COUNT(*) FROM ?:pod_listing_drafts WHERE 1 ?p",
            $condition
        );

        $limit = '';
        if (!empty($params['items_per_page'])) {
            $offset = ($params['page'] - 1) * $params['items_per_page'];
            $limit = db_quote(" LIMIT ?i, ?i", $offset, $params['items_per_page']);
        }

        $drafts = db_get_array(
            "SELECT * FROM ?:pod_listing_drafts WHERE 1 ?p ORDER BY {$sort_by} {$sort_order} ?p",
            $condition,
            $limit
        );

        foreach ($drafts as &$draft) {
            $draft = $this->decodeDraftJsonFields($draft);
        }
        unset($draft);

        $params['total_items'] = (int) $total;

        return [
            'drafts' => $drafts,
            'params' => $params,
        ];
    }

    /**
     * Update a draft.
     *
     * @param int   $draft_id Draft ID.
     * @param array $data     Fields to update.
     *
     * @return bool
     */
    public function updateDraft($draft_id, array $data)
    {
        $data['updated_at'] = TIME;

        $json_fields = [
            'title_candidates', 'tags', 'options_variants', 'image_assets',
            'image_sequence', 'compliance_report', 'seo_keywords', 'bullet_points',
        ];

        foreach ($json_fields as $field) {
            if (isset($data[$field]) && is_array($data[$field])) {
                $data[$field] = json_encode($data[$field]);
            }
        }

        db_query(
            "UPDATE ?:pod_listing_drafts SET ?u WHERE listing_draft_id = ?i",
            $data,
            $draft_id
        );

        return true;
    }

    /**
     * Delete a draft and its associated assets.
     *
     * @param int $draft_id Draft ID.
     *
     * @return bool
     */
    public function deleteDraft($draft_id)
    {
        db_query("DELETE FROM ?:pod_listing_assets WHERE listing_draft_id = ?i", $draft_id);
        db_query("DELETE FROM ?:pod_listing_drafts WHERE listing_draft_id = ?i", $draft_id);

        return true;
    }

    /**
     * Create a listing asset record.
     *
     * @param array $data Asset data.
     *
     * @return int The new asset_id.
     */
    public function createAsset(array $data)
    {
        $data['created_at'] = TIME;

        if (isset($data['metadata_json']) && is_array($data['metadata_json'])) {
            $data['metadata_json'] = json_encode($data['metadata_json']);
        }

        return (int) db_query("INSERT INTO ?:pod_listing_assets ?e", $data);
    }

    /**
     * Get assets for a draft.
     *
     * @param int    $draft_id   Draft ID.
     * @param string $asset_type Optional type filter.
     *
     * @return array
     */
    public function getAssets($draft_id, $asset_type = '')
    {
        $condition = db_quote(" AND listing_draft_id = ?i", $draft_id);

        if (!empty($asset_type)) {
            $condition .= db_quote(" AND asset_type = ?s", $asset_type);
        }

        $assets = db_get_array(
            "SELECT * FROM ?:pod_listing_assets WHERE 1 ?p ORDER BY position ASC",
            $condition
        );

        foreach ($assets as &$asset) {
            if (!empty($asset['metadata_json']) && is_string($asset['metadata_json'])) {
                $asset['metadata_json'] = json_decode($asset['metadata_json'], true);
            }
        }
        unset($asset);

        return $assets;
    }

    /**
     * Delete an asset by ID.
     *
     * @param int $asset_id Asset ID.
     *
     * @return bool
     */
    public function deleteAsset($asset_id)
    {
        db_query("DELETE FROM ?:pod_listing_assets WHERE asset_id = ?i", $asset_id);

        return true;
    }

    /**
     * Decode JSON fields in a draft row.
     *
     * @param array $draft Raw draft row from database.
     *
     * @return array
     */
    protected function decodeDraftJsonFields(array $draft)
    {
        $json_fields = [
            'title_candidates', 'tags', 'options_variants', 'image_assets',
            'image_sequence', 'compliance_report', 'seo_keywords', 'bullet_points',
        ];

        foreach ($json_fields as $field) {
            if (!empty($draft[$field]) && is_string($draft[$field])) {
                $decoded = json_decode($draft[$field], true);
                $draft[$field] = ($decoded !== null) ? $decoded : [];
            } elseif (empty($draft[$field])) {
                $draft[$field] = [];
            }
        }

        return $draft;
    }
}
