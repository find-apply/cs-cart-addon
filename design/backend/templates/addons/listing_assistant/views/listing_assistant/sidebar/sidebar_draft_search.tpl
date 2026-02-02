<div class="sidebar-row">
    <h6>{__("search")}</h6>

    <form action="{""|fn_url}" name="draft_search_form" method="get" class="cm-disable-empty-all">

        {capture name="simple_search"}
            <div class="sidebar-field">
                <label>{__("listing_assistant.draft_id")}</label>
                <input type="text" name="listing_draft_id" size="10" value="{$search.listing_draft_id}" />
            </div>
        {/capture}

        {capture name="advanced_search"}
            <div class="row-fluid">
                <div class="group form-horizontal">

                    <div class="control-group">
                        <label class="control-label">{__("listing_assistant.channel")}</label>
                        <div class="controls">
                            <select name="channel">
                                <option value="">--</option>
                                {foreach from=$channels item=ch_name key=ch_code}
                                    <option value="{$ch_code}" {if $search.channel == $ch_code}selected="selected"{/if}>{$ch_name}</option>
                                {/foreach}
                            </select>
                        </div>
                    </div>

                    <div class="control-group">
                        <label class="control-label">{__("status")}</label>
                        <div class="controls">
                            <select name="status">
                                <option value="">--</option>
                                {foreach from=$statuses item=st_name key=st_code}
                                    <option value="{$st_code}" {if $search.status == $st_code}selected="selected"{/if}>{$st_name}</option>
                                {/foreach}
                            </select>
                        </div>
                    </div>

                    <div class="control-group">
                        <label class="control-label">{__("listing_assistant.product_id")}</label>
                        <div class="controls">
                            <input type="text" name="sellable_product_id" size="10" value="{$search.sellable_product_id}" />
                        </div>
                    </div>

                </div>
            </div>
        {/capture}

        {include file="common/advanced_search.tpl"
            simple_search=$smarty.capture.simple_search
            advanced_search=$smarty.capture.advanced_search
            dispatch="listing_assistant.manage"
            view_type="listing_assistant"
        }

    </form>
</div>
