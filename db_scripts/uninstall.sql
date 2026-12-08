-- Beitrittserklärung: wird beim Entfernen unter Administration → Erweiterungen ausgeführt.
-- Löscht die Einstellungen dieses Plugins („PDM__…“, alle Organisationen).
-- Registrierungen, Kontakte und Mitglieder bleiben erhalten.

DELETE FROM %PREFIX%_plugin_preferences WHERE SUBSTRING(plp_name, 1, 5) = 'PDM__';
