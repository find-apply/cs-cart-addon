{*
 * description_editor.tpl — Sectioned description editor with AI regeneration.
 *}

<div class="listing-assistant-description-editor" id="description_editor_block">

    <div class="control-group">
        <label for="elm_description" class="control-label">{__("listing_assistant.description")}:</label>
        <div class="controls">
            <textarea name="draft_data[description]" id="elm_description" rows="12" cols="55"
                      class="input-text-large cm-wysiwyg">{$draft.description}</textarea>
            {include file="addons/listing_assistant/views/listing_assistant/components/copy_button.tpl"
                copy_target="elm_description" copy_label=__("listing_assistant.copy_description")}
        </div>
    </div>

    {* Bullet Points *}
    <div class="control-group">
        <label for="elm_bullet_points" class="control-label">{__("listing_assistant.bullet_points")}:</label>
        <div class="controls">
            <textarea name="draft_data[bullet_points]" id="elm_bullet_points" rows="6" cols="55"
                      class="input-text-large">{if $draft.bullet_points}{foreach from=$draft.bullet_points item=bp}&bull; {$bp}
{/foreach}{/if}</textarea>
            <p class="muted"><small>{__("listing_assistant.bullet_points_hint")}</small></p>
        </div>
    </div>

    {* Generate description button *}
    {if $generations_remaining > 0}
        <form action="{""|fn_url}" method="post" name="generate_desc_form" class="form-inline">
            <input type="hidden" name="draft_id" value="{$draft.listing_draft_id}" />
            <input type="hidden" name="generation_type" value="description" />
            <input type="submit" name="dispatch[listing_assistant.generate]" value="{__("listing_assistant.generate_description")}" class="btn" />
            <span class="muted"><small>{__("listing_assistant.ai_suggestion_note")}</small></span>
        </form>
    {/if}

</div>
