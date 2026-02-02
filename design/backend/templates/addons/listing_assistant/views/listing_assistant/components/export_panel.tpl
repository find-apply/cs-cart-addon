{*
 * export_panel.tpl — Export buttons for copy, ZIP, and CSV formats.
 *}

<div class="listing-assistant-export-panel" id="export_panel_block">

    <p class="muted"><small>{__("listing_assistant.export_hint")}</small></p>

    {* Export format buttons *}
    <div class="well">
        <form action="{""|fn_url}" method="post" name="export_form" class="form-horizontal">
            <input type="hidden" name="draft_id" value="{$draft.listing_draft_id}" />

            <div class="control-group">
                <label for="elm_export_format" class="control-label">{__("listing_assistant.export_format")}:</label>
                <div class="controls">
                    <select name="export_format" id="elm_export_format">
                        {foreach from=$export_formats item=format_name key=format_code}
                            <option value="{$format_code}">{$format_name}</option>
                        {/foreach}
                    </select>
                </div>
            </div>

            <div class="control-group">
                <div class="controls">
                    <input type="submit" name="dispatch[listing_assistant.export]" value="{__("listing_assistant.export_now")}" class="btn btn-primary" />
                </div>
            </div>
        </form>
    </div>

    {* Quick export buttons *}
    <div style="margin-top: 15px;">
        <h6>{__("listing_assistant.quick_export")}</h6>
        <div class="btn-group">
            <form action="{""|fn_url}" method="post" style="display: inline;">
                <input type="hidden" name="draft_id" value="{$draft.listing_draft_id}" />
                <input type="hidden" name="export_format" value="clipboard" />
                <button type="submit" name="dispatch[listing_assistant.export]" class="btn">
                    <i class="icon-copy"></i> {__("listing_assistant.copy_all")}
                </button>
            </form>

            <form action="{""|fn_url}" method="post" style="display: inline;">
                <input type="hidden" name="draft_id" value="{$draft.listing_draft_id}" />
                <input type="hidden" name="export_format" value="zip" />
                <button type="submit" name="dispatch[listing_assistant.export]" class="btn">
                    <i class="icon-download-alt"></i> {__("listing_assistant.download_zip")}
                </button>
            </form>
        </div>
    </div>

    {* Channel-specific CSV buttons *}
    <div style="margin-top: 15px;">
        <h6>{__("listing_assistant.csv_export")}</h6>
        <div class="btn-group">
            <form action="{""|fn_url}" method="post" style="display: inline;">
                <input type="hidden" name="draft_id" value="{$draft.listing_draft_id}" />
                <input type="hidden" name="export_format" value="csv_shopify" />
                <button type="submit" name="dispatch[listing_assistant.export]" class="btn btn-small">
                    <i class="icon-file"></i> Shopify CSV
                </button>
            </form>

            <form action="{""|fn_url}" method="post" style="display: inline;">
                <input type="hidden" name="draft_id" value="{$draft.listing_draft_id}" />
                <input type="hidden" name="export_format" value="csv_etsy" />
                <button type="submit" name="dispatch[listing_assistant.export]" class="btn btn-small">
                    <i class="icon-file"></i> Etsy CSV
                </button>
            </form>

            <form action="{""|fn_url}" method="post" style="display: inline;">
                <input type="hidden" name="draft_id" value="{$draft.listing_draft_id}" />
                <input type="hidden" name="export_format" value="csv_woo" />
                <button type="submit" name="dispatch[listing_assistant.export]" class="btn btn-small">
                    <i class="icon-file"></i> WooCommerce CSV
                </button>
            </form>
        </div>
    </div>

    {* Clipboard data display (if just exported) *}
    {if $clipboard_data}
        <div style="margin-top: 20px;">
            <h6>{__("listing_assistant.clipboard_content")}</h6>
            <textarea id="clipboard_output" rows="10" cols="70" class="input-text-large" readonly="readonly">{$clipboard_data|escape:"htmlall"}</textarea>
            {include file="addons/listing_assistant/views/listing_assistant/components/copy_button.tpl"
                copy_target="clipboard_output" copy_label=__("listing_assistant.copy_to_clipboard")}
        </div>
    {/if}

</div>
