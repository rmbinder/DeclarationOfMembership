{* Antragsliste: offene und noch nicht bestätigte Anträge mit den Aktionen aufnehmen, ablehnen und löschen;
   Reiter für das Archiv der angenommenen und der abgelehnten/gelöschten Anträge *}
<div class="pdm-applications">
    {if !$pdmEnabled}
        <div class="alert alert-warning" role="status"><i class="bi bi-info-circle-fill me-2" aria-hidden="true"></i>{$l10n->get('PLG_DECLARATION_OF_MEMBERSHIP_APPLICATION_DISABLED')}</div>
    {/if}
    {foreach $pdmConfigurationErrors as $error}
        <div class="alert alert-danger" role="alert"><i class="bi bi-exclamation-triangle-fill me-2" aria-hidden="true"></i>{$error}</div>
    {/foreach}

    {if $pdmReady}
        <ul class="nav nav-tabs mb-3" role="tablist">
            {foreach $pdmTabs as $tabId => $tab}
                <li class="nav-item">
                    <a class="nav-link d-flex align-items-center gap-2 focus-ring{if $tabId eq $pdmTab} active{/if}" href="{$tab.url}"
                        {if $tabId eq $pdmTab}aria-current="page"{/if}>
                        <i class="bi {$tab.icon}" aria-hidden="true"></i>{$tab.label}
                        <span class="badge {if $tabId eq $pdmTab}text-bg-primary{else}text-bg-secondary{/if} rounded-pill">{$tab.count}</span>
                    </a>
                </li>
            {/foreach}
        </ul>
    {/if}

    {if $pdmReady && $pdmTab neq 'open'}
        {* Archiv: angenommene bzw. abgelehnte/gelöschte Anträge *}
        <div class="card admidio-field-group mb-4">
            <div class="card-header d-flex align-items-center gap-2">
                <i class="bi {$pdmTabs[$pdmTab].icon}" aria-hidden="true"></i>{$pdmTabs[$pdmTab].label}
            </div>
            <div class="card-body">
                <p class="text-body-secondary small">{$pdmRetentionDesc}</p>
                {if count($pdmRecords) == 0}
                    <p class="mb-0">{$l10n->get('PLG_DECLARATION_OF_MEMBERSHIP_ARCHIVE_EMPTY')}</p>
                {else}
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <caption class="visually-hidden">{$pdmTabs[$pdmTab].label}</caption>
                            <thead>
                                <tr>
                                    <th scope="col">{$l10n->get('SYS_NAME')}</th>
                                    <th scope="col" class="d-none d-md-table-cell">{$l10n->get('PLG_DECLARATION_OF_MEMBERSHIP_APPLICATION_DATE')}</th>
                                    <th scope="col">{$l10n->get('PLG_DECLARATION_OF_MEMBERSHIP_DECIDED_ON')}</th>
                                    {if $pdmTab eq 'accepted' && $pdmResolution}
                                        <th scope="col">{$l10n->get('PLG_DECLARATION_OF_MEMBERSHIP_RESOLUTION_DATE')}</th>
                                    {/if}
                                    <th scope="col" class="d-none d-sm-table-cell">{$l10n->get('PLG_DECLARATION_OF_MEMBERSHIP_DELETION_ON')}</th>
                                    <th scope="col"><span class="visually-hidden">{$l10n->get('PLG_DECLARATION_OF_MEMBERSHIP_DOCUMENT')}</span></th>
                                </tr>
                            </thead>
                            <tbody>
                                {foreach $pdmRecords as $record}
                                    <tr>
                                        <th scope="row" class="fw-normal">
                                            {if $record.profileUrl neq ''}
                                                <a href="{$record.profileUrl|escape:'html'}">{$record.name|escape:'html'}</a>
                                            {else}
                                                {$record.name|escape:'html'}
                                            {/if}
                                            {if $record.paper}
                                                <div class="small text-body-secondary">
                                                    <span class="badge text-bg-info"><i class="bi bi-file-earmark-text me-1" aria-hidden="true"></i>{$l10n->get('PLG_DECLARATION_OF_MEMBERSHIP_PAPER_APPLICATION')}</span>
                                                    {if $record.signed neq ''}{$l10n->get('PLG_DECLARATION_OF_MEMBERSHIP_SIGNED_ON', [$record.signed])}{/if}
                                                    {if $record.enteredBy neq ''}<br>{$l10n->get('PLG_DECLARATION_OF_MEMBERSHIP_ENTERED_BY', [$record.enteredBy|escape:'html'])}{/if}
                                                </div>
                                            {/if}
                                            {if $record.status eq 'deleted'}
                                                <div><span class="badge text-bg-secondary">{$l10n->get('PLG_DECLARATION_OF_MEMBERSHIP_STATUS_DELETED')}</span></div>
                                            {/if}
                                            <div class="d-sm-none small text-body-secondary">
                                                {$l10n->get('PLG_DECLARATION_OF_MEMBERSHIP_DELETION_ON')}:
                                                {if $record.deletion neq ''}{$record.deletion}{else}{$l10n->get('PLG_DECLARATION_OF_MEMBERSHIP_DELETION_AFTER_MEMBERSHIP')}{/if}
                                            </div>
                                        </th>
                                        <td class="d-none d-md-table-cell">{$record.received}</td>
                                        <td>{$record.decided}</td>
                                        {if $pdmTab eq 'accepted' && $pdmResolution}
                                            <td>{$record.resolution}</td>
                                        {/if}
                                        <td class="d-none d-sm-table-cell">
                                            {if $record.deletion neq ''}{$record.deletion}{else}<span class="text-body-secondary">{$l10n->get('PLG_DECLARATION_OF_MEMBERSHIP_DELETION_AFTER_MEMBERSHIP')}</span>{/if}
                                        </td>
                                        <td class="text-end">
                                            {if $record.documentUrl neq ''}
                                                <a class="btn btn-sm btn-outline-primary text-nowrap" href="{$record.documentUrl|escape:'html'}" target="_blank" rel="noopener">
                                                    <i class="bi bi-file-earmark-richtext me-1" aria-hidden="true"></i>{$l10n->get('PLG_DECLARATION_OF_MEMBERSHIP_VIEW_DOCUMENT')}
                                                </a>
                                            {/if}
                                        </td>
                                    </tr>
                                {/foreach}
                            </tbody>
                        </table>
                    </div>
                {/if}
            </div>
        </div>
    {/if}

    {if $pdmReady && $pdmTab eq 'open'}
        {* offene Anträge *}
        <div class="card admidio-field-group mb-4">
            <div class="card-header d-flex align-items-center gap-2">
                <i class="bi bi-person-check" aria-hidden="true"></i>{$l10n->get('PLG_DECLARATION_OF_MEMBERSHIP_OPEN_APPLICATIONS')}
                <span class="badge text-bg-primary rounded-pill">{count($pdmApplicants)}</span>
            </div>
            <div class="card-body">
                {if count($pdmApplicants) == 0}
                    <p class="mb-0">{$l10n->get('PLG_DECLARATION_OF_MEMBERSHIP_NO_OPEN_APPLICATIONS')}</p>
                {else}
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <caption class="visually-hidden">{$l10n->get('PLG_DECLARATION_OF_MEMBERSHIP_OPEN_APPLICATIONS')}</caption>
                            <thead>
                                <tr>
                                    <th scope="col">{$l10n->get('SYS_NAME')}</th>
                                    <th scope="col" class="d-none d-md-table-cell">{$pdmEmailLabel}</th>
                                    <th scope="col">{$l10n->get('PLG_DECLARATION_OF_MEMBERSHIP_APPLICATION_DATE')}</th>
                                    <th scope="col"><span class="visually-hidden">{$l10n->get('PLG_DECLARATION_OF_MEMBERSHIP_ACTIONS')}</span></th>
                                </tr>
                            </thead>
                            <tbody>
                                {foreach $pdmApplicants as $applicant}
                                    <tr>
                                        <th scope="row" class="fw-normal">
                                            <a href="{$applicant.profileUrl|escape:'html'}">{$applicant.name|escape:'html'}</a>
                                            <div class="d-md-none small text-body-secondary text-break">{$applicant.email|escape:'html'}</div>
                                        </th>
                                        <td class="d-none d-md-table-cell text-break">{$applicant.email|escape:'html'}</td>
                                        <td>
                                            {$applicant.date}
                                            {if $applicant.paper}
                                                <div class="small text-body-secondary">
                                                    <span class="badge text-bg-info"><i class="bi bi-file-earmark-text me-1" aria-hidden="true"></i>{$l10n->get('PLG_DECLARATION_OF_MEMBERSHIP_PAPER_APPLICATION')}</span>
                                                    {if $applicant.signed neq ''}{$l10n->get('PLG_DECLARATION_OF_MEMBERSHIP_SIGNED_ON', [$applicant.signed])}{/if}
                                                </div>
                                            {/if}
                                            {if $applicant.longOpen}
                                                <div><span class="badge text-bg-warning"><i class="bi bi-hourglass-split me-1" aria-hidden="true"></i>{$l10n->get('PLG_DECLARATION_OF_MEMBERSHIP_LONG_OPEN')}</span></div>
                                            {/if}
                                        </td>
                                        <td>
                                            <div class="d-flex flex-column flex-md-row flex-wrap gap-2 justify-content-md-end">
                                                {if $applicant.documentUrl neq ''}
                                                    <a class="btn btn-sm btn-outline-primary text-nowrap" href="{$applicant.documentUrl|escape:'html'}" target="_blank" rel="noopener">
                                                        <i class="bi bi-file-earmark-richtext me-1" aria-hidden="true"></i>{$l10n->get('PLG_DECLARATION_OF_MEMBERSHIP_VIEW_DOCUMENT')}
                                                    </a>
                                                {/if}
                                                <form class="pdm-application-action d-flex flex-wrap align-items-center justify-content-md-end gap-2" method="post"
                                                    action="{$pdmActionForms.accept.action|escape:'html'}" data-confirm="{$applicant.acceptConfirm|escape:'html'}">
                                                    <input type="hidden" name="adm_csrf_token" value="{$pdmActionForms.accept.token|escape:'html'}">
                                                    <input type="hidden" name="user_uuid" value="{$applicant.uuid|escape:'html'}">
                                                    {if $pdmResolution}
                                                        <div class="d-flex align-items-center gap-1">
                                                            <label class="form-label small mb-0 text-nowrap" for="resolution_date_{$applicant.uuid|escape:'html'}">{$l10n->get('PLG_DECLARATION_OF_MEMBERSHIP_RESOLUTION_DATE')}</label>
                                                            <input type="date" class="form-control form-control-sm focus-ring w-auto" name="resolution_date" required
                                                                id="resolution_date_{$applicant.uuid|escape:'html'}" value="{$pdmToday}" max="{$pdmToday}">
                                                        </div>
                                                    {/if}
                                                    <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-check-lg me-1" aria-hidden="true"></i>{$l10n->get('PLG_DECLARATION_OF_MEMBERSHIP_ACCEPT')}</button>
                                                </form>
                                                <form class="pdm-application-action d-flex flex-wrap align-items-center justify-content-md-end gap-2" method="post"
                                                    action="{$pdmActionForms.refuse.action|escape:'html'}" data-confirm="{$applicant.refuseConfirm|escape:'html'}">
                                                    <input type="hidden" name="adm_csrf_token" value="{$pdmActionForms.refuse.token|escape:'html'}">
                                                    <input type="hidden" name="user_uuid" value="{$applicant.uuid|escape:'html'}">
                                                    <div class="form-check form-check-inline small mb-0 me-0">
                                                        <input class="form-check-input" type="checkbox" name="send_mail" value="1" checked id="send_mail_{$applicant.uuid|escape:'html'}">
                                                        <label class="form-check-label" for="send_mail_{$applicant.uuid|escape:'html'}">{$l10n->get('PLG_DECLARATION_OF_MEMBERSHIP_SEND_REFUSE_MAIL')}</label>
                                                    </div>
                                                    <button type="submit" class="btn btn-sm btn-outline-secondary"><i class="bi bi-x-lg me-1" aria-hidden="true"></i>{$l10n->get('PLG_DECLARATION_OF_MEMBERSHIP_REFUSE')}</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                {/foreach}
                            </tbody>
                        </table>
                    </div>
                {/if}
            </div>
        </div>

        {* noch nicht bestätigte Anträge *}
        {if $pdmShowUnconfirmed}
            <div class="card admidio-field-group mb-4">
                <div class="card-header d-flex align-items-center gap-2">
                    <i class="bi bi-hourglass-split" aria-hidden="true"></i>{$l10n->get('PLG_DECLARATION_OF_MEMBERSHIP_UNCONFIRMED_APPLICATIONS')}
                    <span class="badge text-bg-secondary rounded-pill">{count($pdmUnconfirmed)}</span>
                </div>
                <div class="card-body">
                    <p class="text-body-secondary small">{$pdmUnconfirmedDesc}</p>
                    {if count($pdmUnconfirmed) == 0}
                        <p class="mb-0">{$l10n->get('PLG_DECLARATION_OF_MEMBERSHIP_NO_UNCONFIRMED_APPLICATIONS')}</p>
                    {else}
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <caption class="visually-hidden">{$l10n->get('PLG_DECLARATION_OF_MEMBERSHIP_UNCONFIRMED_APPLICATIONS')}</caption>
                                <thead>
                                    <tr>
                                        <th scope="col">{$l10n->get('SYS_NAME')}</th>
                                        <th scope="col" class="d-none d-md-table-cell">{$pdmEmailLabel}</th>
                                        <th scope="col" class="d-none d-sm-table-cell">{$l10n->get('PLG_DECLARATION_OF_MEMBERSHIP_RECEIVED_ON')}</th>
                                        <th scope="col">{$l10n->get('PLG_DECLARATION_OF_MEMBERSHIP_VALID_UNTIL')}</th>
                                        <th scope="col"><span class="visually-hidden">{$l10n->get('PLG_DECLARATION_OF_MEMBERSHIP_ACTIONS')}</span></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {foreach $pdmUnconfirmed as $row}
                                        <tr>
                                            <th scope="row" class="fw-normal">
                                                {$row.name|escape:'html'}
                                                <div class="d-md-none small text-body-secondary text-break">{$row.email|escape:'html'}</div>
                                            </th>
                                            <td class="d-none d-md-table-cell text-break">{$row.email|escape:'html'}</td>
                                            <td class="d-none d-sm-table-cell">{$row.received}</td>
                                            <td>{$row.validUntil}</td>
                                            <td>
                                                <form class="pdm-application-action d-flex flex-wrap align-items-center justify-content-md-end gap-2" method="post"
                                                    action="{$pdmActionForms.delete_unconfirmed.action|escape:'html'}" data-confirm="{$row.deleteConfirm|escape:'html'}">
                                                    <input type="hidden" name="adm_csrf_token" value="{$pdmActionForms.delete_unconfirmed.token|escape:'html'}">
                                                    <input type="hidden" name="user_uuid" value="{$row.uuid|escape:'html'}">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash me-1" aria-hidden="true"></i>{$l10n->get('SYS_DELETE')}</button>
                                                </form>
                                            </td>
                                        </tr>
                                    {/foreach}
                                </tbody>
                            </table>
                        </div>
                    {/if}
                </div>
            </div>
        {/if}
    {/if}
</div>
