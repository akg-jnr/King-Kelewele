-- 100% independently queried. 
CREATE TABLE IF NOT EXISTS sign_in_codes (
 user_id INTEGER PRIMARY KEY REFERENCES users(id) ON DELETE CASCADE,
 sms TEXT,
 revision TEXT NOT NULL
);
