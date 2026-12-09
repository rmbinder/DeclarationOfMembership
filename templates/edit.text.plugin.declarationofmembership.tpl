{* Bearbeiten eines Textes (automatische Antwortmail, Texte des Antragsverfahrens) *}
<form {foreach $attributes as $attribute}
        {$attribute@key}="{$attribute}"
    {/foreach}>
    {include 'sys-template-parts/form.input.tpl' data=$elements['adm_csrf_token']}

    {if $pdmTextDescription neq ''}<p>{$pdmTextDescription}</p>{/if}
    {if $pdmTextInfo neq ''}<p class="text-body-secondary small">{$pdmTextInfo}</p>{/if}

    {if isset($elements['msg_subject'])}
        {include 'sys-template-parts/form.input.tpl' data=$elements['msg_subject']}
    {/if}
    {include 'sys-template-parts/form.editor.tpl' data=$elements['msg_body']}

    {include 'sys-template-parts/form.button.tpl' data=$elements['adm_button_save']}
    <div class="form-alert" style="display: none;">&nbsp;</div>
</form>
