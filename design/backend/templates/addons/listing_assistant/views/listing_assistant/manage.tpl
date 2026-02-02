{capture name="mainbox"}

<form action="{""|fn_url}" method="post" name="manage_drafts_form" id="manage_drafts_form">
    <input type="hidden" name="result_ids" value="pagination_contents" />

    {include file="common/pagination.tpl" save_current_page=true save_current_url=true div_id=$smarty.request.content_id}

    {if $drafts}
        {capture name="drafts_table"}
            <div class="table-responsive-wrapper longtap-selection">
                <table width="100%" class="table table-middle table-responsive table--relative">
                    <thead>
                        <tr>
                            <th width="5%" class="left mobile-hide">
                                <input type="checkbox" class="checkbox cm-check-items" name="check_all" value="Y" />
                            </th>
                            <th width="5%">{__("id")}</th>
                            <th width="25%">{__("listing_assistant.title")}</th>
                            <th width="15%">{__("listing_assistant.channel")}</th>
                            <th width="15%">{__("listing_assistant.product")}</th>
                            <th width="10%">{__("listing_assistant.generations")}</th>
                            <th width="12%">{__("listing_assistant.updated")}</th>
                            <th width="5%">&nbsp;</th>
                            <th width="8%" class="right">{__("status")}</th>
                        </tr>
                    </thead>
                    <tbody>
                    {foreach from=$drafts item=draft}
                        <tr class="cm-row-status-{$draft.status|lower} cm-longtap-target"
                            data-ca-longtap-action="setCheckBox"
                            data-ca-longtap-target="input.cm-item"
                            data-ca-id="{$draft.listing_draft_id}"
                        >
                            <td width="5%" class="left mobile-hide">
                                <input type="checkbox" name="draft_ids[]" value="{$draft.listing_draft_id}" class="checkbox cm-item hide" />
                            </td>

                            <td width="5%" data-th="{__("id")}">
                                #{$draft.listing_draft_id}
                            </td>

                            <td width="25%" data-th="{__("listing_assistant.title")}">
                                <a href="{"listing_assistant.edit?draft_id=`$draft.listing_draft_id`"|fn_url}">
                                    {if $draft.selected_title}
                                        {$draft.selected_title|truncate:60}
                                    {else}
                                        <span class="muted">{__("listing_assistant.no_title_yet")}</span>
                                    {/if}
                                </a>
                            </td>

                            <td width="15%" data-th="{__("listing_assistant.channel")}">
                                {if $channels[$draft.channel]}
                                    <span class="label label-info">{$channels[$draft.channel]}</span>
                                {else}
                                    {$draft.channel}
                                {/if}
                            </td>

                            <td width="15%" data-th="{__("listing_assistant.product")}">
                                #{$draft.sellable_product_id}
                            </td>

                            <td width="10%" data-th="{__("listing_assistant.generations")}">
                                {$draft.generation_count|default:0}
                            </td>

                            <td width="12%" data-th="{__("listing_assistant.updated")}">
                                {if $draft.updated_at > 0}
                                    {$draft.updated_at|date_format:"`$settings.Appearance.date_format` `$settings.Appearance.time_format`"}
                                {else}
                                    &mdash;
                                {/if}
                            </td>

                            <td width="5%" class="nowrap" data-th="{__("tools")}">
                                <div class="hidden-tools">
                                    {capture name="tools_list"}
                                        <li>{btn type="list" text=__("edit") href="listing_assistant.edit?draft_id=`$draft.listing_draft_id`"}</li>
                                        <li>{btn type="list" text=__("listing_assistant.export") href="listing_assistant.edit?draft_id=`$draft.listing_draft_id`&selected_section=export"}</li>
                                        <li class="divider"></li>
                                        <li>{btn type="list" class="cm-confirm" text=__("delete") href="listing_assistant.delete?draft_id=`$draft.listing_draft_id`" method="POST"}</li>
                                    {/capture}
                                    {dropdown content=$smarty.capture.tools_list}
                                </div>
                            </td>

                            <td width="8%" class="right" data-th="{__("status")}">
                                {if $statuses[$draft.status]}
                                    {if $draft.status == "draft"}
                                        <span class="label">{$statuses[$draft.status]}</span>
                                    {elseif $draft.status == "ready"}
                                        <span class="label label-success">{$statuses[$draft.status]}</span>
                                    {elseif $draft.status == "exported"}
                                        <span class="label label-info">{$statuses[$draft.status]}</span>
                                    {elseif $draft.status == "published_external"}
                                        <span class="label label-success">{$statuses[$draft.status]}</span>
                                    {elseif $draft.status == "abandoned"}
                                        <span class="label label-important">{$statuses[$draft.status]}</span>
                                    {else}
                                        <span class="label">{$statuses[$draft.status]}</span>
                                    {/if}
                                {/if}
                            </td>
                        </tr>
                    {/foreach}
                    </tbody>
                </table>
            </div>
        {/capture}

        {include file="common/context_menu_wrapper.tpl"
            form="manage_drafts_form"
            object="listing_assistant_drafts"
            items=$smarty.capture.drafts_table
        }
    {else}
        <p class="no-items">{__("no_data")}</p>
    {/if}

    {include file="common/pagination.tpl"}
</form>

{/capture}

{capture name="sidebar"}
    {include file="addons/listing_assistant/views/listing_assistant/sidebar/sidebar_draft_search.tpl" dispatch="listing_assistant.manage"}
{/capture}

{capture name="buttons"}
    {include file="buttons/button.tpl" but_text=__("listing_assistant.create_draft") but_href="listing_assistant.add" but_role="action" but_meta="btn-primary"}
{/capture}

{include file="common/mainbox.tpl"
    title=__("listing_assistant.listing_drafts")
    content=$smarty.capture.mainbox
    buttons=$smarty.capture.buttons
    sidebar=$smarty.capture.sidebar
}
