<form {foreach $attributes as $attribute}
        {$attribute@key}="{$attribute}"
    {/foreach}>
    {include 'sys-template-parts/form.input.tpl' data=$elements['adm_csrf_token']}
    {include 'sys-template-parts/form.multiline.tpl' data=$elements['main_pretext']}

    {foreach $pdmCategories as $category}
        <fieldset class="border rounded-3 p-3 mb-3">
            <legend class="float-none w-auto px-2 fs-6 fw-semibold mb-0">{$category.name}</legend>
            <p class="small text-body-secondary mb-2">{$category.note}</p>
            {if $category.basic}
                {include 'sys-template-parts/form.checkbox.tpl' data=$elements['usr_login_name']}
                <hr class="my-2">
            {/if}
            {foreach $category.fields as $fieldId}
                {include 'sys-template-parts/form.checkbox.tpl' data=$elements[$fieldId]}
            {/foreach}
        </fieldset>
    {/foreach}

    {include 'sys-template-parts/form.multiline.tpl' data=$elements['main_posttext']}
    {include 'sys-template-parts/form.button.tpl' data=$elements['adm_button_save_pdm_displayedfields']}
    <div class="form-alert" style="display: none;">&nbsp;</div>
</form>
{$javascript}
