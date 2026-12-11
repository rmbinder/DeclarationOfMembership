{* Bereich unter Einstellungen → Erweiterungen und Seite modules/preferences.php: eine Karte je Formular *}
<div class="pdm-preferences" data-required-fields-url="{$pdmRequiredFieldsUrl}">
    {foreach $pdmCards as $card}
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
