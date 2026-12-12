--100% independently queried
CREATE TABLE IF NOT EXISTS customer_profiles (
 user_id INTEGER PRIMARY KEY REFERENCES users(id),
 full_name TEXT NOT NULL,
 phone TEXT NOT NULL,
 birth_date TEXT
);
-- Only new, phone-arranged deliveries enter this table. Legacy prepaid deliveries stay in fulfilment.
CREATE TABLE IF NOT EXISTS delivery_requests (
 order_id INTEGER PRIMARY KEY REFERENCES orders(id),
 location TEXT NOT NULL DEFAULT '',
 fee INTEGER CHECK(fee IN (500,1000)),
 quoted_by INTEGER REFERENCES users(id),
 dispatched_at TEXT,
 received_at TEXT,
 collected_at TEXT,
 CHECK(dispatched_at IS NULL OR (fee IS NOT NULL)),
 CHECK(received_at IS NULL OR dispatched_at IS NOT NULL),
 CHECK(collected_at IS NULL OR received_at IS NOT NULL)
);
CREATE INDEX IF NOT EXISTS orders_paid_time ON orders(paid);
CREATE TABLE IF NOT EXISTS ready_calls (
 order_id INTEGER PRIMARY KEY REFERENCES orders(id),
 staff_id INTEGER NOT NULL REFERENCES users(id),
 called_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
