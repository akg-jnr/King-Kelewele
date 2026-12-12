--100% independently queried
CREATE TABLE IF NOT EXISTS customer_preferences (
 user_id INTEGER PRIMARY KEY REFERENCES users(id) ON DELETE CASCADE,
 method TEXT NOT NULL CHECK(method IN ('pickup','delivery')),
 contact TEXT NOT NULL CHECK(contact IN ('saved','ask'))
);
