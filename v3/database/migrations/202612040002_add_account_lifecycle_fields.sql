ALTER TABLE users
    ADD COLUMN password_changed_at DATETIME NULL AFTER active,
    ADD COLUMN last_login_at DATETIME NULL AFTER password_changed_at;