-- Beitrittserklärung: wird beim Entfernen unter Administration → Erweiterungen ausgeführt.
-- Löscht die Einstellungen dieses Plugins („PDM__…“, alle Organisationen) und die Liste der unbestätigten Anträge.
-- Die unbestätigten Antragsteller selbst löscht vorher db_scripts/uninstall.php.
-- Registrierungen, Kontakte und Mitglieder bleiben erhalten.

DELETE FROM %PREFIX%_plugin_preferences WHERE SUBSTRING(plp_name, 1, 5) = 'PDM__';
DROP TABLE IF EXISTS %PREFIX%_plugin_pdm_applications;
