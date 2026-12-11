<form {foreach $attributes as $attribute}
        {$attribute@key}="{$attribute}"
    {/foreach}>
    {include 'sys-template-parts/form.input.tpl' data=$elements['adm_csrf_token']}
    {include 'sys-template-parts/form.input.tpl' data=$elements['max_upload_mb']}
    {include 'sys-template-parts/form.input.tpl' data=$elements['accepted_years']}
    {include 'sys-template-parts/form.input.tpl' data=$elements['refused_months']}
    {include 'sys-template-parts/form.input.tpl' data=$elements['log_years']}
    {if isset($elements['deletion_log_link'])}
        {include 'sys-template-parts/form.custom-content.tpl' data=$elements['deletion_log_link']}
    {/if}
    {include 'sys-template-parts/form.button.tpl' data=$elements['adm_button_save_pdm_records']}
    <div class="form-alert" style="display: none;">&nbsp;</div>
</form>
{$javascript}
