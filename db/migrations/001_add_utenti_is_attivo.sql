-- Run once on databases created before this change.
-- Users involved in sales are now deactivated instead of deleted.
USE marketplace_universitario;
ALTER TABLE utenti ADD COLUMN is_attivo BOOLEAN DEFAULT TRUE AFTER isAdmin;
