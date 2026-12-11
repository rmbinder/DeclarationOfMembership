{* Löschprotokoll: Löschungen von Antragsdaten ohne personenbezogene Daten der Antragsteller *}
<div class="pdm-deletion-log">
    <div class="card admidio-field-group mb-4">
        <div class="card-header d-flex align-items-center gap-2">
            <i class="bi bi-journal-x" aria-hidden="true"></i>{$l10n->get('PLG_DECLARATION_OF_MEMBERSHIP_DELETION_LOG')}
            <span class="badge text-bg-primary rounded-pill">{$pdmLogTotal}</span>
        </div>
        <div class="card-body">
            <p class="text-body-secondary small">{$pdmLogDesc}</p>
            {if count($pdmLogRows) == 0}
                <p class="mb-0">{$l10n->get('PLG_DECLARATION_OF_MEMBERSHIP_LOG_EMPTY')}</p>
            {else}
                <div class="table-responsive">
                    <table class="table table-hover table-sm align-middle mb-0">
                        <caption class="visually-hidden">{$l10n->get('PLG_DECLARATION_OF_MEMBERSHIP_DELETION_LOG')}</caption>
                        <thead>
                            <tr>
                                {foreach $pdmLogColumns as $columnId => $label}
                                    <th scope="col" class="{if $columnId eq 'received' || $columnId eq 'decided' || $columnId eq 'paper' || $columnId eq 'trigger'}d-none d-md-table-cell{/if}">{$label}</th>
                                {/foreach}
                            </tr>
                        </thead>
                        <tbody>
                            {foreach $pdmLogRows as $row}
                                <tr>
                                    {foreach $pdmLogColumns as $columnId => $label}
                                        {if $columnId eq 'time'}
                                            <th scope="row" class="fw-normal text-nowrap">{$row[$columnId]|escape:'html'}</th>
                                        {else}
                                            <td class="{if $columnId eq 'received' || $columnId eq 'decided' || $columnId eq 'paper' || $columnId eq 'trigger'}d-none d-md-table-cell{/if}">{$row[$columnId]|escape:'html'}</td>
                                        {/if}
                                    {/foreach}
                                </tr>
                            {/foreach}
                        </tbody>
                    </table>
                </div>
            {/if}
        </div>
    </div>
</div>
