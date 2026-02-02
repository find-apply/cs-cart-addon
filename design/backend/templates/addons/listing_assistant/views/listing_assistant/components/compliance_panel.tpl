{*
 * compliance_panel.tpl — Compliance report with rule sources.
 *}

<div class="listing-assistant-compliance-panel" id="compliance_panel_block">

    {if $draft.compliance_report && $draft.compliance_report.rules}

        {* Overall status *}
        <div class="alert {if $draft.compliance_report.passed}alert-success{else}alert-error{/if}">
            {if $draft.compliance_report.passed}
                <strong>{__("listing_assistant.compliance_passed")}</strong>
                &mdash; {__("listing_assistant.all_checks_ok")}
            {else}
                <strong>{__("listing_assistant.compliance_issues_found")}</strong>
                &mdash; {__("listing_assistant.review_issues_below")}
            {/if}
        </div>

        {* Rules table *}
        <table class="table table-condensed">
            <thead>
                <tr>
                    <th width="5%">&nbsp;</th>
                    <th width="25%">{__("listing_assistant.rule")}</th>
                    <th width="40%">{__("listing_assistant.message")}</th>
                    <th width="15%">{__("listing_assistant.source")}</th>
                    <th width="15%">{__("listing_assistant.severity")}</th>
                </tr>
            </thead>
            <tbody>
            {foreach from=$draft.compliance_report.rules item=rule}
                <tr class="{if $rule.passed}success{elseif $rule.severity == "error"}error{else}warning{/if}">
                    <td>
                        {if $rule.passed}
                            <span class="text-success">&#10003;</span>
                        {else}
                            <span class="text-error">&#10007;</span>
                        {/if}
                    </td>
                    <td>{$rule.rule|default:"--"|replace:"_":" "|capitalize}</td>
                    <td>{$rule.message|default:"--"}</td>
                    <td>
                        {if $rule.source}
                            <span class="label label-info">{$rule.source}</span>
                        {else}
                            <span class="muted">{__("listing_assistant.ai_recommendation")}</span>
                        {/if}
                    </td>
                    <td>
                        {if $rule.severity == "error"}
                            <span class="label label-important">{__("listing_assistant.error")}</span>
                        {elseif $rule.severity == "warning"}
                            <span class="label label-warning">{__("listing_assistant.warning")}</span>
                        {else}
                            <span class="label label-success">{__("listing_assistant.ok")}</span>
                        {/if}
                    </td>
                </tr>
            {/foreach}
            </tbody>
        </table>

        {* Summary *}
        {if $draft.compliance_report.summary}
            <div class="well well-small">
                <strong>{__("listing_assistant.summary")}:</strong>
                {__("listing_assistant.rules_passed")}: {$draft.compliance_report.summary.passed|default:0} /
                {$draft.compliance_report.summary.total|default:0}
                {if $draft.compliance_report.summary.errors > 0}
                    &mdash; <span class="text-error">{$draft.compliance_report.summary.errors} {__("listing_assistant.errors")}</span>
                {/if}
                {if $draft.compliance_report.summary.warnings > 0}
                    &mdash; <span class="text-warning">{$draft.compliance_report.summary.warnings} {__("listing_assistant.warnings")}</span>
                {/if}
            </div>
        {/if}

    {else}
        <p class="muted">{__("listing_assistant.no_compliance_report")}</p>
    {/if}

    {* Run compliance check button *}
    <form action="{""|fn_url}" method="post" name="compliance_form" class="form-inline" style="margin-top: 10px;">
        <input type="hidden" name="draft_id" value="{$draft.listing_draft_id}" />
        <input type="submit" name="dispatch[listing_assistant.compliance_check]" value="{__("listing_assistant.run_compliance_check")}" class="btn" />
        <span class="muted"><small>{__("listing_assistant.compliance_note")}</small></span>
    </form>

</div>
