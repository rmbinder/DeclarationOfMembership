-- Beitrittserklärung: wird beim Entfernen unter Administration → Erweiterungen ausgeführt.
-- Löscht die Einstellungen dieses Plugins („PDM__…“, alle Organisationen), die Liste der unbestätigten Anträge
-- die Zählung für die Obergrenze, den Verlauf der Anträge und das Löschprotokoll (die Dokumente löscht db_scripts/uninstall.php). Die unbestätigten Antragsteller selbst löscht vorher db_scripts/uninstall.php.
-- Registrierungen, Kontakte und Mitglieder bleiben erhalten.

DELETE FROM %PREFIX%_plugin_preferences WHERE SUBSTRING(plp_name, 1, 5) = 'PDM__';
DROP TABLE IF EXISTS %PREFIX%_plugin_pdm_applications;
DROP TABLE IF EXISTS %PREFIX%_plugin_pdm_rate_limit;
DROP TABLE IF EXISTS %PREFIX%_plugin_pdm_records;
DROP TABLE IF EXISTS %PREFIX%_plugin_pdm_deletion_log;
