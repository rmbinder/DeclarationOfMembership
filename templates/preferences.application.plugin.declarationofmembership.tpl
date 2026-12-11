<form {foreach $attributes as $attribute}
        {$attribute@key}="{$attribute}"
    {/foreach}>
    {include 'sys-template-parts/form.input.tpl' data=$elements['adm_csrf_token']}
    {include 'sys-template-parts/form.checkbox.tpl' data=$elements['application_active']}
    {include 'sys-template-parts/form.custom-content.tpl' data=$elements['application_status']}
    {include 'sys-template-parts/form.select.tpl' data=$elements['applicant_role']}
    {include 'sys-template-parts/form.select.tpl' data=$elements['member_role']}
    {include 'sys-template-parts/form.radio.tpl' data=$elements['optin']}
    {include 'sys-template-parts/form.input.tpl' data=$elements['optin_days']}
    {include 'sys-template-parts/form.radio.tpl' data=$elements['delete_refused']}
    {include 'sys-template-parts/form.radio.tpl' data=$elements['send_login']}
    {include 'sys-template-parts/form.radio.tpl' data=$elements['resolution']}
    {include 'sys-template-parts/form.custom-content.tpl' data=$elements['application_texts_link']}
    {include 'sys-template-parts/form.button.tpl' data=$elements['adm_button_save_pdm_application']}
    <div class="form-alert" style="display: none;">&nbsp;</div>
</form>
{$javascript}
