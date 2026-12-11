{* Formular der Beitrittserklärung (modules/index.php) *}
<form {foreach $attributes as $attribute}
        {$attribute@key}="{$attribute}"
    {/foreach}>
    {include 'sys-template-parts/form.input.tpl' data=$elements['adm_csrf_token']}

    {if $pdmPretext neq ''}
        <div class="pdm-text mb-4">{$pdmPretext}</div>
    {/if}

    {if !$pdmHasFields}
        <div class="alert alert-info d-flex align-items-start gap-2" role="status">
            <i class="bi bi-info-circle-fill flex-shrink-0 mt-1" aria-hidden="true"></i>
            <div>
                {$l10n->get('PLG_DECLARATION_OF_MEMBERSHIP_NO_FIELDS')}
                {if $pdmIsAuthorized}
                    <a class="alert-link" href="{$pdmPreferencesUrl}">{$l10n->get('SYS_SETTINGS')}</a>
                {/if}
            </div>
        </div>
    {else}
        <div class="admidio-form-required-notice"><span>{$l10n->get('SYS_REQUIRED_INPUT')}</span></div>
    {/if}

    {if isset($elements['pdm_signed_date'])}
        {* Papierantrag: Unterschriftsdatum und eingescannter Antrag *}
        <div class="card admidio-field-group">
            <div class="card-header"><i class="bi bi-file-earmark-text me-1" aria-hidden="true"></i>{$l10n->get('PLG_DECLARATION_OF_MEMBERSHIP_PAPER_APPLICATION')}</div>
            <div class="card-body">
                <p class="text-body-secondary small">{$l10n->get('PLG_DECLARATION_OF_MEMBERSHIP_PAPER_APPLICATION_DESC')}</p>
                {include 'sys-template-parts/form.input.tpl' data=$elements['pdm_signed_date']}
                {include 'sys-template-parts/form.file.tpl' data=$elements['pdm_document']}
            </div>
        </div>
    {/if}

    {foreach $pdmCategories as $category}
        <div class="card admidio-field-group">
            <div class="card-header">{$category.name}</div>
            <div class="card-body">
                {if $category.pre neq ''}
                    <div class="pdm-text mb-3">{$category.pre}</div>
                {/if}
                {foreach $category.fields as $field}
                    {if isset($elements[$field.id])}
                        {assign var="fieldData" value=$elements[$field.id]}
                        {if $fieldData.type eq 'checkbox'}
                            {include 'sys-template-parts/form.checkbox.tpl' data=$fieldData}
                        {elseif $fieldData.type eq 'multiline'}
                            {include 'sys-template-parts/form.multiline.tpl' data=$fieldData}
                        {elseif $fieldData.type eq 'radio'}
                            {include 'sys-template-parts/form.radio.tpl' data=$fieldData}
                        {elseif $fieldData.type eq 'select'}
                            {include 'sys-template-parts/form.select.tpl' data=$fieldData}
                        {else}
                            {include 'sys-template-parts/form.input.tpl' data=$fieldData}
                        {/if}
                    {/if}
                {/foreach}
                {if $category.post neq ''}
                    <div class="pdm-text mt-3">{$category.post}</div>
                {/if}
            </div>
        </div>
    {/foreach}

    {if isset($elements['adm_captcha_code'])}
        <div class="card admidio-field-group">
            <div class="card-header">{$l10n->get('SYS_CONFIRMATION_OF_INPUT')}</div>
            <div class="card-body">
                {include 'sys-template-parts/form.captcha.tpl' data=$elements['adm_captcha_code']}
            </div>
        </div>
    {/if}

    {if $pdmPosttext neq ''}
        <div class="pdm-text mb-4">{$pdmPosttext}</div>
    {/if}

    {$pdmSpamProtectionHtml}

    <div class="form-alert" style="display: none;">&nbsp;</div>

    {if isset($elements['adm_button_save'])}
        <div class="d-grid d-sm-block mt-3">
            {include 'sys-template-parts/form.button.tpl' data=$elements['adm_button_save']}
        </div>
    {/if}
</form>
