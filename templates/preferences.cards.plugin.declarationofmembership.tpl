{* Bereich unter Einstellungen → Erweiterungen und Seite modules/preferences.php: Karten nach Zweck gebündelt,
   eine Karte je Formular. Gruppen mit mehreren Karten erhalten eine Überschrift. *}
<div class="pdm-preferences" data-required-fields-url="{$pdmRequiredFieldsUrl}">
    <div class="alert alert-info d-flex align-items-start" role="note">
        <i class="bi bi-building me-2 mt-1" aria-hidden="true"></i><div>{$pdmOrgNote}</div>
    </div>
    {foreach $pdmGroups as $group}
        <section class="pdm-preferences-group mb-4" id="{$group.id}"{if $group.showHeading} aria-labelledby="{$group.id}_heading"{/if}>
            {if $group.showHeading}
                <h2 class="h5 mb-3 pb-2 border-bottom" id="{$group.id}_heading"><i class="bi {$group.icon} me-2" aria-hidden="true"></i>{$group.title}</h2>
            {/if}
            {foreach $group.cards as $card}
                <div class="card admidio-tabbed-field-group" id="pdm_card_{$card.id}">
                    <div class="card-header"><i class="bi {$card.icon} me-1" aria-hidden="true"></i>{$card.title}</div>
                    <div class="card-body">
                        {if $card.desc neq ''}
                            <p class="text-body-secondary small">{$card.desc}</p>
                        {/if}
                        <div class="pdm-card-content">{$card.html}</div>
                    </div>
                </div>
            {/foreach}
        </section>
    {/foreach}
</div>
{literal}
<script>
    // Nach dem Speichern der Anzeigefelder die Karte „Pflichtfelder und Infotexte“ neu laden,
    // damit dort sofort die gewählten Felder erscheinen (ohne die Seite neu zu laden)
    $(document).off("ajaxSuccess.pdm").on("ajaxSuccess.pdm", function (event, xhr, settings, data) {
        if (!settings.url || settings.url.indexOf("panel=DisplayedFields") === -1) {
            return;
        }
        var result = data;
        if (typeof result === "string") {
            try { result = JSON.parse(result); } catch (e) { return; }
        }
        var url = $(".pdm-preferences").data("required-fields-url");
        if (!result || result.status !== "success" || !url) {
            return;
        }
        $.get(url, function (html) {
            $("#pdm_card_required_fields .pdm-card-content").html(html);
        });
    });
</script>
{/literal}
