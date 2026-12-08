{* Bereich unter Einstellungen → Erweiterungen und Seite modules/preferences.php: eine Karte je Formular *}
<div class="pdm-preferences">
    {foreach $pdmCards as $card}
        <div class="card admidio-tabbed-field-group" id="pdm_card_{$card.id}">
            <div class="card-header"><i class="bi {$card.icon} me-1" aria-hidden="true"></i>{$card.title}</div>
            <div class="card-body">
                {if $card.desc neq ''}
                    <p class="text-body-secondary small">{$card.desc}</p>
                {/if}
                {$card.html}
            </div>
        </div>
    {/foreach}
</div>
