{capture name="mainbox"}

<form action="{""|fn_url}" method="post" name="create_draft_form" class="form-edit form-horizontal">

    <fieldset>
        {include file="common/subheader.tpl" title=__("listing_assistant.new_draft") target="#acc_new_draft"}

        <div id="acc_new_draft" class="in collapse">

            <div class="control-group">
                <label for="elm_channel" class="control-label cm-required">{__("listing_assistant.target_channel")}:</label>
                <div class="controls">
                    <select name="channel" id="elm_channel">
                        <option value="">-- {__("listing_assistant.select_channel")} --</option>
                        {foreach from=$channels item=channel_name key=channel_code}
                            <option value="{$channel_code}">{$channel_name}</option>
                        {/foreach}
                    </select>
                </div>
            </div>

            <div class="control-group">
                <label for="elm_product_id" class="control-label cm-required">{__("listing_assistant.source_product")}:</label>
                <div class="controls">
                    <select name="product_id" id="elm_product_id">
                        <option value="">-- {__("listing_assistant.select_product")} --</option>
                        {foreach from=$products item=product}
                            <option value="{$product.product_id}">
                                #{$product.product_id} &mdash; {$product.product|truncate:80}
                            </option>
                        {/foreach}
                    </select>
                </div>
            </div>

        </div>
    </fieldset>

    {capture name="buttons"}
        {include file="buttons/save_cancel.tpl"
            but_text=__("listing_assistant.create_and_generate")
            but_name="dispatch[listing_assistant.create]"
            but_role="submit-link"
            but_target_form="create_draft_form"
            save=false
        }
    {/capture}

</form>

{/capture}

{include file="common/mainbox.tpl"
    title=__("listing_assistant.create_listing_draft")
    content=$smarty.capture.mainbox
    buttons=$smarty.capture.buttons
}
