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

/* Verlauf der Anträge (Status, Papierantrag, Verweis auf das Dokument; keine Formulardaten), ab 4.0.0-beta.3 */
CREATE TABLE IF NOT EXISTS %PREFIX%_plugin_pdm_records
(
    pdr_id                  integer unsigned    NOT NULL    AUTO_INCREMENT,
    pdr_uuid                varchar(36)         NOT NULL,
    pdr_org_id              integer unsigned    NOT NULL,
    pdr_usr_id              integer unsigned    NULL        DEFAULT NULL,
    pdr_first_name          varchar(255)        NULL        DEFAULT NULL,
    pdr_last_name           varchar(255)        NULL        DEFAULT NULL,
    pdr_status              varchar(20)         NOT NULL    DEFAULT 'open',
    pdr_paper               boolean             NOT NULL    DEFAULT false,
    pdr_signed_date         date                NULL        DEFAULT NULL,
    pdr_entered_usr_id      integer unsigned    NULL        DEFAULT NULL,
    pdr_received            timestamp           NOT NULL    DEFAULT CURRENT_TIMESTAMP,
    pdr_decided             timestamp           NULL        DEFAULT NULL,
    pdr_decided_usr_id      integer unsigned    NULL        DEFAULT NULL,
    pdr_resolution_date     date                NULL        DEFAULT NULL,
    pdr_file                varchar(64)         NULL        DEFAULT NULL,
    pdr_file_type           varchar(50)         NULL        DEFAULT NULL,
    pdr_file_size           integer unsigned    NULL        DEFAULT NULL,
    PRIMARY KEY (pdr_id)
)
ENGINE = InnoDB
DEFAULT CHARSET = utf8mb4
COLLATE = utf8mb4_unicode_ci;

/* Löschprotokoll: Löschungen von Antragsdaten ohne personenbezogene Daten der Antragsteller, ab 4.0.0-beta.3 */
CREATE TABLE IF NOT EXISTS %PREFIX%_plugin_pdm_deletion_log
(
    pdl_id                  integer unsigned    NOT NULL    AUTO_INCREMENT,
    pdl_org_id              integer unsigned    NOT NULL,
    pdl_timestamp           timestamp           NOT NULL    DEFAULT CURRENT_TIMESTAMP,
    pdl_record_id           integer unsigned    NULL        DEFAULT NULL,
    pdl_status              varchar(20)         NOT NULL,
    pdl_received            varchar(7)          NULL        DEFAULT NULL,
    pdl_decided             varchar(7)          NULL        DEFAULT NULL,
    pdl_reason              varchar(30)         NOT NULL,
    pdl_period              varchar(10)         NULL        DEFAULT NULL,
    pdl_paper               boolean             NOT NULL    DEFAULT false,
    pdl_document            boolean             NOT NULL    DEFAULT false,
    pdl_trigger             varchar(20)         NOT NULL,
    PRIMARY KEY (pdl_id)
)
ENGINE = InnoDB
DEFAULT CHARSET = utf8mb4
COLLATE = utf8mb4_unicode_ci;
