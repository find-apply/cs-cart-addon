{*
 * title_variants.tpl — Display 5 AI-generated title candidates.
 * User can click to select one as the active title.
 *}

<div class="listing-assistant-title-variants" id="title_variants_block">

    {if $draft.title_candidates}
        <div class="well well-small">
            <p class="muted"><small>{__("listing_assistant.title_variants_hint")}</small></p>
            <table class="table table-condensed table-hover">
                <thead>
                    <tr>
                        <th width="20%">{__("listing_assistant.variant_type")}</th>
                        <th width="70%">{__("listing_assistant.title")}</th>
                        <th width="10%">&nbsp;</th>
                    </tr>
                </thead>
                <tbody>
                {foreach from=$draft.title_candidates item=candidate key=variant_key}
                    <tr{if $draft.selected_title == $candidate} class="success"{/if}>
                        <td>
                            <span class="label">{$variant_key|replace:"_":" "|capitalize}</span>
                        </td>
                        <td>
                            {$candidate|truncate:200}
                        </td>
                        <td class="right">
                            <a href="#" class="btn btn-mini cm-listing-select-title"
                               data-ca-title="{$candidate|escape:"htmlall"}"
                               title="{__("listing_assistant.use_this_title")}">
                                {__("listing_assistant.select")}
                            </a>
                        </td>
                    </tr>
                {/foreach}
                </tbody>
            </table>
        </div>
    {else}
        <p class="muted">{__("listing_assistant.no_titles_generated")}</p>
    {/if}

    {* Generate titles button *}
    {if $generations_remaining > 0}
        <form action="{""|fn_url}" method="post" name="generate_titles_form" class="form-inline">
            <input type="hidden" name="draft_id" value="{$draft.listing_draft_id}" />
            <input type="hidden" name="generation_type" value="titles" />
            <input type="submit" name="dispatch[listing_assistant.generate]" value="{__("listing_assistant.generate_titles")}" class="btn btn-primary" />
            <span class="muted"><small>{__("listing_assistant.generations_remaining", ["[count]" => $generations_remaining])}</small></span>
        </form>
    {else}
        <p class="text-warning">{__("listing_assistant.generation_limit_reached")}</p>
    {/if}

</div>

<script>
(function() {
    var links = document.querySelectorAll('.cm-listing-select-title');
    for (var i = 0; i < links.length; i++) {
        links[i].addEventListener('click', function(e) {
            e.preventDefault();
            var titleInput = document.getElementById('elm_selected_title');
            if (titleInput) {
                titleInput.value = this.getAttribute('data-ca-title');
            }
        });
    }
})();
</script>
