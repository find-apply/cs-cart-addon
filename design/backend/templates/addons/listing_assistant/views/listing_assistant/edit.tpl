{assign var="draft_id" value=$draft.listing_draft_id}

{capture name="mainbox"}
{capture name="tabsbox"}

{* ============================================================ *}
{* TAB: Content                                                  *}
{* ============================================================ *}
<div id="content_content">
    <form action="{""|fn_url}" method="post" name="draft_update_form" class="form-edit form-horizontal">
        <input type="hidden" name="draft_id" value="{$draft_id}" />

        {* --- Selected Title --- *}
        <fieldset>
            {include file="common/subheader.tpl" title=__("listing_assistant.selected_title") target="#acc_title"}
            <div id="acc_title" class="in collapse">
                <div class="control-group">
                    <label for="elm_selected_title" class="control-label">{__("listing_assistant.title")}:</label>
                    <div class="controls">
                        <input type="text" name="draft_data[selected_title]" id="elm_selected_title"
                               value="{$draft.selected_title}" class="input-text-large" maxlength="512" />
                        {include file="addons/listing_assistant/views/listing_assistant/components/copy_button.tpl"
                            copy_target="elm_selected_title" copy_label=__("listing_assistant.copy_title")}
                    </div>
                </div>

                {include file="addons/listing_assistant/views/listing_assistant/components/title_variants.tpl"}
            </div>
        </fieldset>

        {* --- Description --- *}
        <fieldset>
            {include file="common/subheader.tpl" title=__("listing_assistant.description") target="#acc_description"}
            <div id="acc_description" class="in collapse">
                {include file="addons/listing_assistant/views/listing_assistant/components/description_editor.tpl"}
            </div>
        </fieldset>

        {* --- Tags --- *}
        <fieldset>
            {include file="common/subheader.tpl" title=__("listing_assistant.tags") target="#acc_tags"}
            <div id="acc_tags" class="in collapse">
                {include file="addons/listing_assistant/views/listing_assistant/components/tags_editor.tpl"}
            </div>
        </fieldset>

        {* --- SEO Keywords --- *}
        <fieldset>
            {include file="common/subheader.tpl" title=__("listing_assistant.seo_keywords") target="#acc_seo"}
            <div id="acc_seo" class="collapse in">
                <div class="control-group">
                    <label for="elm_seo_keywords" class="control-label">{__("listing_assistant.keywords")}:</label>
                    <div class="controls">
                        <textarea name="draft_data[seo_keywords]" id="elm_seo_keywords" rows="3" cols="55"
                                  class="input-text-large">{if $draft.seo_keywords}{$draft.seo_keywords|json_encode}{/if}</textarea>
                    </div>
                </div>
            </div>
        </fieldset>

        {* --- Locale --- *}
        <fieldset>
            {include file="common/subheader.tpl" title=__("listing_assistant.locale") target="#acc_locale"}
            <div id="acc_locale" class="collapse in">
                <div class="control-group">
                    <label for="elm_locale" class="control-label">{__("listing_assistant.locale")}:</label>
                    <div class="controls">
                        <input type="text" name="draft_data[locale]" id="elm_locale"
                               value="{$draft.locale|default:"en"}" class="input-mini" maxlength="8" />
                    </div>
                </div>
            </div>
        </fieldset>

        {capture name="buttons"}
            {include file="buttons/save_cancel.tpl"
                but_name="dispatch[listing_assistant.update]"
                but_role="submit-link"
                but_target_form="draft_update_form"
                save=$draft_id
            }
        {/capture}
    </form>
</div>

{* ============================================================ *}
{* TAB: Variants                                                 *}
{* ============================================================ *}
<div id="content_variants">
    {include file="addons/listing_assistant/views/listing_assistant/components/variant_table.tpl"}
</div>

{* ============================================================ *}
{* TAB: Images                                                   *}
{* ============================================================ *}
<div id="content_images">
    {include file="addons/listing_assistant/views/listing_assistant/components/image_sequence.tpl"}
</div>

{* ============================================================ *}
{* TAB: Compliance                                               *}
{* ============================================================ *}
<div id="content_compliance">
    {include file="addons/listing_assistant/views/listing_assistant/components/compliance_panel.tpl"}
</div>

{* ============================================================ *}
{* TAB: Export                                                   *}
{* ============================================================ *}
<div id="content_export">
    {include file="addons/listing_assistant/views/listing_assistant/components/export_panel.tpl"}
</div>

{/capture}

{include file="common/tabsbox.tpl" content=$smarty.capture.tabsbox group_name=$runtime.controller active_tab=$smarty.request.selected_section track=true}

{/capture}

{* --- Sidebar: Draft Info --- *}
{capture name="sidebar"}
    <div class="sidebar-row">
        <h6>{__("listing_assistant.draft_info")}</h6>
        <ul class="unstyled">
            <li><strong>{__("id")}:</strong> #{$draft_id}</li>
            <li><strong>{__("listing_assistant.channel")}:</strong>
                {if $channels[$draft.channel]}{$channels[$draft.channel]}{else}{$draft.channel}{/if}
            </li>
            <li><strong>{__("status")}:</strong>
                {if $statuses[$draft.status]}{$statuses[$draft.status]}{else}{$draft.status}{/if}
            </li>
            <li><strong>{__("listing_assistant.product")}:</strong> #{$draft.sellable_product_id}</li>
            <li><strong>{__("listing_assistant.generations_used")}:</strong>
                {$draft.generation_count|default:0} / {$max_generations}
            </li>
            {if $draft.ai_model_used}
                <li><strong>{__("listing_assistant.ai_model")}:</strong> {$draft.ai_model_used}</li>
            {/if}
            {if $draft.created_at > 0}
                <li><strong>{__("created")}:</strong>
                    {$draft.created_at|date_format:"`$settings.Appearance.date_format`"}
                </li>
            {/if}
        </ul>
    </div>

    {* --- Status Transition --- *}
    <div class="sidebar-row">
        <h6>{__("listing_assistant.change_status")}</h6>
        <form action="{""|fn_url}" method="post" name="status_form" class="form-horizontal">
            <input type="hidden" name="draft_id" value="{$draft_id}" />
            <div class="control-group">
                <div class="controls">
                    <select name="status" id="elm_new_status">
                        {foreach from=$statuses item=st_name key=st_code}
                            <option value="{$st_code}" {if $draft.status == $st_code}selected="selected"{/if}>{$st_name}</option>
                        {/foreach}
                    </select>
                </div>
            </div>
            <div class="control-group">
                <div class="controls">
                    <input type="submit" name="dispatch[listing_assistant.update_status]" value="{__("listing_assistant.update_status")}" class="btn" />
                </div>
            </div>
        </form>
    </div>
{/capture}

{include file="common/mainbox.tpl"
    title="{__("listing_assistant.edit_draft")}: #{$draft_id}"
    content=$smarty.capture.mainbox
    buttons=$smarty.capture.buttons
    sidebar=$smarty.capture.sidebar
}
