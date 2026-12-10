/*
 * DeclarationOfMembership (declarationofmembership): legt beim Installieren unter
 * Administration -> Erweiterungen die Tabellen an.
 *
 * Admidio führt diese Datei bei jeder neuen Installation aus, vor den Update-Schritten, die dann
 * nicht laufen (zur Übernahme einer Version 3.x siehe UpdateStepsCode::isTakeOver()).
 * Geschrieben in der MySQL-Schreibweise von Admidio (wie install/db_scripts/db.sql), die Admidio
 * für PostgreSQL selbst umsetzt (die automatisch hochgezählte ID wird serial, unsigned entfällt,
 * die Tabellenoptionen am Ende fallen weg).
 * IF NOT EXISTS: Die Tabelle ..._plugin_preferences teilen sich mehrere Plugins, sie kann schon
 * bestehen. Außerdem darf ein abgebrochener Installationsversuch wiederholt werden.
 */

CREATE TABLE IF NOT EXISTS %PREFIX%_plugin_preferences
(
    plp_id                  integer unsigned    NOT NULL    AUTO_INCREMENT,
    plp_org_id              integer unsigned    NOT NULL,
    plp_name                varchar(255)        NOT NULL,
    plp_value               text,
    PRIMARY KEY (plp_id)
)
ENGINE = InnoDB
DEFAULT CHARSET = utf8mb4
COLLATE = utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS %PREFIX%_plugin_pdm_applications
(
    pda_id                  integer unsigned    NOT NULL    AUTO_INCREMENT,
    pda_org_id              integer unsigned    NOT NULL,
    pda_usr_id              integer unsigned    NOT NULL,
    pda_token               varchar(100)        NOT NULL,
    pda_timestamp           timestamp           NOT NULL    DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (pda_id)
)
ENGINE = InnoDB
DEFAULT CHARSET = utf8mb4
COLLATE = utf8mb4_unicode_ci;

/* Obergrenze für Anträge: nur Prüfsummen der IP-Adressen und Zeitpunkte der letzten Stunde */
CREATE TABLE IF NOT EXISTS %PREFIX%_plugin_pdm_rate_limit
(
    prl_hash                varchar(64)         NOT NULL,
    prl_timestamp           timestamp           NOT NULL    DEFAULT CURRENT_TIMESTAMP
)
ENGINE = InnoDB
DEFAULT CHARSET = utf8mb4
COLLATE = utf8mb4_unicode_ci;
