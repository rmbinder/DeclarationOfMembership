{* Seite nach dem Absenden der Beitrittserklärung (modules/save.php) *}
<div class="card admidio-field-group">
    <div class="card-body">
        <div class="d-flex align-items-start gap-3 mb-4" role="status">
            <i class="bi bi-check-circle-fill text-success fs-2 flex-shrink-0" aria-hidden="true"></i>
            <div class="pdm-text">{$pdmSavedText}</div>
        </div>
        <div class="row g-3">
            <div class="col-12 col-md-6">
                <a class="btn btn-primary w-100 py-2" href="{$pdmExitUrl}">
                    <i class="bi bi-house-door me-1" aria-hidden="true"></i>{$l10n->get('PLG_DECLARATION_OF_MEMBERSHIP_EXIT')}
                </a>
                <div class="form-text">{$l10n->get('PLG_DECLARATION_OF_MEMBERSHIP_EXIT_DESC')}</div>
            </div>
            <div class="col-12 col-md-6">
                <a class="btn btn-outline-primary w-100 py-2" href="{$pdmContinueUrl}">
                    <i class="bi bi-person-plus me-1" aria-hidden="true"></i>{$l10n->get('PLG_DECLARATION_OF_MEMBERSHIP_CONTINUE')}
                </a>
                <div class="form-text">{$l10n->get('PLG_DECLARATION_OF_MEMBERSHIP_CONTINUE_DESC')}</div>
            </div>
        </div>
    </div>
</div>
