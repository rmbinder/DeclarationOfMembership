{* Karte „Rollen und Berechtigungen“: alle Rollenauswahlen des Plugins an einer Stelle *}
<form {foreach $attributes as $attribute}
        {$attribute@key}="{$attribute}"
    {/foreach}>
    {include 'sys-template-parts/form.input.tpl' data=$elements['adm_csrf_token']}

    <h3 class="h6 fw-semibold border-bottom pb-2 mb-3"><i class="bi bi-person-check me-1" aria-hidden="true"></i>{$pdmHeadingApplication}</h3>
    {include 'sys-template-parts/form.select.tpl' data=$elements['applicant_role']}
    <div class="row mb-3">
        <div class="col-sm-9 offset-sm-3">
            <div class="alert alert-info small mb-2" role="note">
                <i class="bi bi-info-circle-fill me-1" aria-hidden="true"></i>{$pdmApplicantRoleHint}
            </div>
            {$pdmRoleLinks}
        </div>
    </div>
    {include 'sys-template-parts/form.select.tpl' data=$elements['member_role']}
    {if $pdmRoleLinks neq ''}
        <div class="row mb-3 mt-n2"><div class="col-sm-9 offset-sm-3">{$pdmRoleLinks}</div></div>
    {/if}

    {if $pdmIsAdministrator}
        <h3 class="h6 fw-semibold border-bottom pb-2 mb-3 mt-4"><i class="bi bi-key me-1" aria-hidden="true"></i>{$pdmHeadingAccess}</h3>
        {include 'sys-template-parts/form.select.tpl' data=$elements['access_applications']}
        {if $pdmRoleLinks neq ''}
            <div class="row mb-3 mt-n2"><div class="col-sm-9 offset-sm-3">{$pdmRoleLinks}</div></div>
        {/if}
        {include 'sys-template-parts/form.select.tpl' data=$elements['access_privacy']}
        {if $pdmRoleLinks neq ''}
            <div class="row mb-3 mt-n2"><div class="col-sm-9 offset-sm-3">{$pdmRoleLinks}</div></div>
        {/if}
        {include 'sys-template-parts/form.select.tpl' data=$elements['access_preferences']}
        {if $pdmRoleLinks neq ''}
            <div class="row mb-3 mt-n2"><div class="col-sm-9 offset-sm-3">{$pdmRoleLinks}</div></div>
        {/if}
    {/if}

    <h3 class="h6 fw-semibold border-bottom pb-2 mb-3 mt-4"><i class="bi bi-menu-button-wide me-1" aria-hidden="true"></i>{$pdmHeadingMenu}</h3>
    {include 'sys-template-parts/form.radio.tpl' data=$elements['menu_visibility']}
    {include 'sys-template-parts/form.select.tpl' data=$elements['menu_roles']}
    {if $pdmRoleLinks neq ''}
        <div class="row mb-3 mt-n2"><div class="col-sm-9 offset-sm-3">{$pdmRoleLinks}</div></div>
    {/if}

    {if $pdmRoleLinksNote neq ''}
        <p class="text-body-secondary small mb-3"><i class="bi bi-exclamation-circle me-1" aria-hidden="true"></i>{$pdmRoleLinksNote}</p>
    {/if}
    {include 'sys-template-parts/form.button.tpl' data=$elements['adm_button_save_pdm_roles']}
    <div class="form-alert" style="display: none;">&nbsp;</div>
</form>
{$javascript}
