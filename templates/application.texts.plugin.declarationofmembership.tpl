{* Übersicht der Texte des Antragsverfahrens: Vorschau, Bearbeiten und Zurücksetzen auf den Standardtext *}
<p>{$l10n->get('PLG_DECLARATION_OF_MEMBERSHIP_APPLICATION_TEXTS_INFO')}</p>
{foreach $pdmTextCards as $card}
    <section class="card admidio-field-group mb-4" aria-labelledby="pdm_text_{$card.key}">
        <div class="card-header d-flex flex-wrap align-items-center gap-2">
            <h2 class="h6 mb-0" id="pdm_text_{$card.key}">{$card.title}</h2>
            {if $card.custom}
                <span class="badge text-bg-primary">{$l10n->get('PLG_DECLARATION_OF_MEMBERSHIP_TEXT_CUSTOM')}</span>
            {else}
                <span class="badge text-bg-secondary">{$l10n->get('PLG_DECLARATION_OF_MEMBERSHIP_TEXT_DEFAULT')}</span>
            {/if}
        </div>
        <div class="card-body">
            <p class="text-body-secondary small">{$card.desc}</p>
            {if isset($card.subject)}
                <p><strong>{$l10n->get('SYS_SUBJECT')}:</strong> {$card.subject|escape:'html'}</p>
            {/if}
            <div class="pdm-text-preview border rounded p-2 mb-3">{$card.preview}</div>
            <div class="d-flex flex-wrap gap-2">
                <a class="btn btn-primary" href="{$card.editUrl|escape:'html'}"><i class="bi bi-pencil-square me-1" aria-hidden="true"></i>{$l10n->get('SYS_EDIT')}</a>
                {if $card.custom}
                    <form class="pdm-text-reset" method="post" action="{$card.resetUrl|escape:'html'}">
                        <input type="hidden" name="adm_csrf_token" value="{$pdmResetToken|escape:'html'}">
                        <button type="submit" class="btn btn-outline-secondary"><i class="bi bi-arrow-counterclockwise me-1" aria-hidden="true"></i>{$l10n->get('PLG_DECLARATION_OF_MEMBERSHIP_TEXT_RESET')}</button>
                    </form>
                {/if}
            </div>
        </div>
    </section>
{/foreach}
