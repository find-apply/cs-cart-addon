{*
 * copy_button.tpl — One-click clipboard copy component.
 *
 * Parameters:
 *   $copy_target  — ID of the input/textarea element to copy from
 *   $copy_label   — Button label text (optional, defaults to "Copy")
 *}

{if !$copy_label}
    {assign var="copy_label" value=__("listing_assistant.copy")}
{/if}

<button type="button" class="btn btn-mini cm-listing-copy-btn" data-ca-copy-target="{$copy_target}"
        title="{$copy_label}" style="margin-left: 5px;">
    <i class="icon-copy"></i> {$copy_label}
</button>

{* Only include the script once per page *}
{if !$smarty.capture.copy_script_loaded}
{capture name="copy_script_loaded"}1{/capture}
<script>
(function() {
    document.addEventListener('click', function(e) {
        var btn = e.target.closest('.cm-listing-copy-btn');
        if (!btn) return;

        e.preventDefault();
        var targetId = btn.getAttribute('data-ca-copy-target');
        var el = document.getElementById(targetId);
        if (!el) return;

        var text = el.value || el.textContent || el.innerText || '';

        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(function() {
                btn.innerHTML = '<i class="icon-ok"></i> Copied!';
                setTimeout(function() {
                    btn.innerHTML = '<i class="icon-copy"></i> ' + btn.getAttribute('title');
                }, 2000);
            });
        } else {
            el.select && el.select();
            document.execCommand('copy');
            btn.innerHTML = '<i class="icon-ok"></i> Copied!';
            setTimeout(function() {
                btn.innerHTML = '<i class="icon-copy"></i> ' + btn.getAttribute('title');
            }, 2000);
        }
    });
})();
</script>
{/if}
