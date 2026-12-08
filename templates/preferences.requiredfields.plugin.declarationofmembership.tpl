<form {foreach $attributes as $attribute}
        {$attribute@key}="{$attribute}"
    {/foreach}>
    {include 'sys-template-parts/form.input.tpl' data=$elements['adm_csrf_token']}

    {if count($pdmCategories) eq 0}
        <div class="alert alert-info" role="status">
            <i class="bi bi-info-circle-fill me-2" aria-hidden="true"></i>{$l10n->get('PLG_DECLARATION_OF_MEMBERSHIP_NO_FIELDS')}
        </div>
    {/if}

    {foreach $pdmCategories as $category}
        <fieldset class="border rounded-3 p-3 mb-3">
            <legend class="float-none w-auto px-2 fs-6 fw-semibold mb-0">{$category.name}</legend>
            {include 'sys-template-parts/form.multiline.tpl' data=$elements[$category.pre]}
            {if $category.login}
                {include 'sys-template-parts/form.checkbox.tpl' data=$elements['usr_login_name_rqd']}
                {include 'sys-template-parts/form.multiline.tpl' data=$elements['usr_login_name_fieldtext']}
                <hr class="my-2">
            {/if}
            {foreach $category.fields as $usfId}
                {include 'sys-template-parts/form.checkbox.tpl' data=$elements["rqd_{$usfId}"]}
                {include 'sys-template-parts/form.multiline.tpl' data=$elements["fieldtext_{$usfId}"]}
            {/foreach}
            {include 'sys-template-parts/form.multiline.tpl' data=$elements[$category.post]}
        </fieldset>
    {/foreach}

    {include 'sys-template-parts/form.button.tpl' data=$elements['adm_button_save_pdm_requiredfields']}
    <div class="form-alert" style="display: none;">&nbsp;</div>
</form>
{$javascript}
