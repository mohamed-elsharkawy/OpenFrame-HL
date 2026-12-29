-- ---------------------------------------------------------------------------
-- OpenFrame HL 2.1 - migration 2026-12-11
-- Aligns the `system` flag in `opf_modules` with the `system` value declared
-- in each module's info.php (info.php is the definition of a system module).
--
-- Additive/data-only and safe to re-run. Run it with:
--
--     mysql -u root -p openframe_hl < migrations/2026-12-11_sync_module_system_flags.sql
-- ---------------------------------------------------------------------------

-- System modules (cannot be disabled from App Modules).
UPDATE `opf_modules`
   SET `system` = 1, `updated_at` = NOW()
 WHERE `slug` IN ('appmodules', 'data_export', 'departments', 'landing', 'login', 'otp', 'system_settings');

-- Every other module is a regular module.
UPDATE `opf_modules`
   SET `system` = 0, `updated_at` = NOW()
 WHERE `slug` NOT IN ('appmodules', 'data_export', 'departments', 'landing', 'login', 'otp', 'system_settings');
