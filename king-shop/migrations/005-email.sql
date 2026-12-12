--100% independently queried.
CREATE TABLE IF NOT EXISTS email_changes (
 user_id INTEGER PRIMARY KEY REFERENCES users(id) ON DELETE CASCADE,
 email TEXT NOT NULL, digest TEXT UNIQUE NOT NULL, expires INTEGER NOT NULL
);
CREATE TRIGGER IF NOT EXISTS expire_email_change AFTER UPDATE OF hash,email ON users
BEGIN
 DELETE FROM email_changes WHERE user_id=NEW.id;
END;

CREATE TABLE IF NOT EXISTS receipt_queue (
 order_id INTEGER PRIMARY KEY REFERENCES orders(id) ON DELETE CASCADE,
 retry_after INTEGER NOT NULL DEFAULT 0
);
-- Queue only new payments. Replayed callbacks and old orders must not trigger mail.
CREATE TRIGGER IF NOT EXISTS queue_receipt AFTER UPDATE OF status ON orders
WHEN OLD.status='Pending' AND NEW.status='Paid'
BEGIN
 INSERT OR IGNORE INTO receipt_queue(order_id) VALUES(NEW.id);
END;
