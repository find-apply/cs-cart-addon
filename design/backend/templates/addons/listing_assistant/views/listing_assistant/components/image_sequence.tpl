{*
 * image_sequence.tpl — Image ordering and recommendations.
 * Allows reordering product images for listing export.
 *}

<div class="listing-assistant-image-sequence" id="image_sequence_block">

    {if $draft.image_assets}

        <p class="muted"><small>{__("listing_assistant.image_sequence_hint")}</small></p>

        <div class="control-group">
            <label class="control-label">{__("listing_assistant.image_order")}:</label>
            <div class="controls">
                <table class="table table-condensed">
                    <thead>
                        <tr>
                            <th width="10%">{__("listing_assistant.position")}</th>
                            <th width="15%">{__("listing_assistant.preview")}</th>
                            <th width="35%">{__("listing_assistant.image_url")}</th>
                            <th width="20%">{__("listing_assistant.image_type")}</th>
                            <th width="20%">{__("listing_assistant.recommendation")}</th>
                        </tr>
                    </thead>
                    <tbody>
                    {foreach from=$draft.image_assets item=image key=pos}
                        <tr>
                            <td>
                                <input type="text" name="draft_data[image_sequence][{$pos}]" value="{$pos + 1}"
                                       class="input-mini" size="3" />
                            </td>
                            <td>
                                {if $image.url}
                                    <img src="{$image.url}" alt="" style="max-width: 60px; max-height: 60px;" />
                                {else}
                                    <span class="muted">--</span>
                                {/if}
                            </td>
                            <td>
                                <span class="muted" title="{$image.url|default:""}">{$image.url|default:"--"|truncate:50}</span>
                            </td>
                            <td>
                                {if $image.type}
                                    <span class="label">{$image.type|replace:"_":" "|capitalize}</span>
                                {else}
                                    --
                                {/if}
                            </td>
                            <td>
                                {if $pos == 0}
                                    <span class="text-success">{__("listing_assistant.hero_image")}</span>
                                {elseif $image.type == "dimension_chart"}
                                    <span class="text-info">{__("listing_assistant.place_last")}</span>
                                {else}
                                    --
                                {/if}
                            </td>
                        </tr>
                    {/foreach}
                    </tbody>
                </table>
            </div>
        </div>

        {* Platform-specific recommendations *}
        <div class="well well-small">
            <strong>{__("listing_assistant.platform_image_guidelines")}:</strong>
            <ul class="unstyled" style="margin-top: 5px;">
                {if $draft.channel == "etsy"}
                    <li>&bull; Etsy: Max 10 images. First image is the listing thumbnail. Minimum 2000px on longest side recommended.</li>
                {elseif $draft.channel == "shopify"}
                    <li>&bull; Shopify: No hard image limit. First image is featured. Max 20MB per image, 4472x4472px.</li>
                {elseif $draft.channel == "woocommerce"}
                    <li>&bull; WooCommerce: First image is the product image. Remaining go to the gallery. 800x800px minimum.</li>
                {/if}
            </ul>
        </div>

    {else}
        <p class="muted">{__("listing_assistant.no_images_available")}</p>
        <p class="muted"><small>{__("listing_assistant.images_from_product_hint")}</small></p>
    {/if}

</div>
