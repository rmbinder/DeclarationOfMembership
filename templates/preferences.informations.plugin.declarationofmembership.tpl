<dl class="row mb-3">
    <dt class="col-sm-3">{$l10n->get('PLG_DECLARATION_OF_MEMBERSHIP_PLUGIN_NAME')}</dt>
    <dd class="col-sm-9">{$pdmInfo.name}</dd>
    <dt class="col-sm-3">{$l10n->get('PLG_DECLARATION_OF_MEMBERSHIP_PLUGIN_VERSION')}</dt>
    <dd class="col-sm-9">{$pdmInfo.version}</dd>
    <dt class="col-sm-3">{$l10n->get('PLG_DECLARATION_OF_MEMBERSHIP_PLUGIN_DATE')}</dt>
    <dd class="col-sm-9">{$pdmInfo.stand}</dd>
</dl>
<div class="d-flex flex-wrap gap-2">
    <a class="btn btn-outline-secondary" href="{$pdmInfo.formUrl}">
        <i class="bi bi-person-fill-add me-1" aria-hidden="true"></i>{$l10n->get('PLG_DECLARATION_OF_MEMBERSHIP_OPEN_FORM')}
    </a>
</div>
