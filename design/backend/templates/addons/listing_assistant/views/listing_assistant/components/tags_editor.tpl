{*
 * tags_editor.tpl — Tag list with add/remove capability.
 *}

<div class="listing-assistant-tags-editor" id="tags_editor_block">

    <div class="control-group">
        <label for="elm_tags" class="control-label">{__("listing_assistant.tags")}:</label>
        <div class="controls">
            <textarea name="draft_data[tags]" id="elm_tags" rows="4" cols="55"
                      class="input-text-large">{if $draft.tags}{foreach from=$draft.tags item=tag name=tags_loop}{$tag}{if !$smarty.foreach.tags_loop.last}, {/if}{/foreach}{/if}</textarea>
            <p class="muted"><small>{__("listing_assistant.tags_hint")}</small></p>
            {include file="addons/listing_assistant/views/listing_assistant/components/copy_button.tpl"
                copy_target="elm_tags" copy_label=__("listing_assistant.copy_tags")}
        </div>
    </div>

    {* Display current tags as badges *}
    {if $draft.tags}
        <div class="control-group">
            <label class="control-label">{__("listing_assistant.current_tags")}:</label>
            <div class="controls">
                {foreach from=$draft.tags item=tag}
                    <span class="label label-info" style="margin: 2px; display: inline-block;">{$tag}</span>
                {/foreach}
                <p class="muted" style="margin-top: 5px;">
                    <small>{__("listing_assistant.tag_count")}: {$draft.tags|count}
                    {if $draft.channel == "etsy"} / 13 max{elseif $draft.channel == "shopify"} / 50 max{/if}
                    </small>
                </p>
            </div>
        </div>
    {/if}

    {* Generate tags button *}
    {if $generations_remaining > 0}
        <form action="{""|fn_url}" method="post" name="generate_tags_form" class="form-inline">
            <input type="hidden" name="draft_id" value="{$draft.listing_draft_id}" />
            <input type="hidden" name="generation_type" value="tags" />
            <input type="submit" name="dispatch[listing_assistant.generate]" value="{__("listing_assistant.generate_tags")}" class="btn" />
        </form>
    {/if}

</div>
