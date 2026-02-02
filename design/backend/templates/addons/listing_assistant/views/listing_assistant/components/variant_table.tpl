{*
 * variant_table.tpl — Variant matrix editor.
 * Displays derived variants from the product's option combinations.
 *}

<div class="listing-assistant-variant-table" id="variant_table_block">

    {if $draft.options_variants && $draft.options_variants.variants}

        {if $draft.options_variants.options}
            <div class="well well-small">
                <strong>{__("listing_assistant.option_dimensions")}:</strong>
                {foreach from=$draft.options_variants.options item=option name=opt_loop}
                    <span class="label">{$option.name}</span>{if !$smarty.foreach.opt_loop.last} &times; {/if}
                {/foreach}
                &mdash;
                <span class="muted">{$draft.options_variants.total_combinations|default:0} {__("listing_assistant.combinations")}</span>
            </div>
        {/if}

        <table class="table table-condensed table-striped">
            <thead>
                <tr>
                    <th width="5%">#</th>
                    <th width="30%">{__("listing_assistant.variant_combination")}</th>
                    <th width="25%">{__("listing_assistant.sku_suffix")}</th>
                    <th width="20%">{__("listing_assistant.price")}</th>
                    <th width="20%">{__("listing_assistant.stock")}</th>
                </tr>
            </thead>
            <tbody>
            {foreach from=$draft.options_variants.variants item=variant key=idx}
                <tr>
                    <td>{$idx + 1}</td>
                    <td>
                        {if $variant.combination}
                            {foreach from=$variant.combination item=val key=dim name=combo_loop}
                                <span class="label label-info">{$dim}: {$val}</span>{if !$smarty.foreach.combo_loop.last} {/if}
                            {/foreach}
                        {else}
                            {$variant.label|default:"--"}
                        {/if}
                    </td>
                    <td><code>{$variant.sku_suffix|default:"--"}</code></td>
                    <td>{$variant.price|default:"--"}</td>
                    <td>{$variant.stock|default:"--"}</td>
                </tr>
            {/foreach}
            </tbody>
        </table>

    {else}
        <p class="muted">{__("listing_assistant.no_variants_derived")}</p>
    {/if}

    {* Derive variants button *}
    {if $generations_remaining > 0}
        <form action="{""|fn_url}" method="post" name="derive_variants_form" class="form-inline">
            <input type="hidden" name="draft_id" value="{$draft.listing_draft_id}" />
            <input type="hidden" name="generation_type" value="variants" />
            <input type="submit" name="dispatch[listing_assistant.generate]" value="{__("listing_assistant.derive_variants")}" class="btn" />
        </form>
    {/if}

</div>
