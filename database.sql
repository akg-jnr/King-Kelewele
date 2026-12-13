-- 100% independently queried.
PRAGMA foreign_keys=ON;
BEGIN TRANSACTION;
CREATE TABLE users(id INTEGER PRIMARY KEY,email TEXT UNIQUE NOT NULL,hash TEXT NOT NULL,role TEXT CHECK(role IN ('customer','staff','owner')));
CREATE TABLE menu(id INTEGER PRIMARY KEY,name TEXT UNIQUE NOT NULL,description TEXT,price INTEGER CHECK(price BETWEEN 1 AND 1000000),active INTEGER CHECK(active IN(0,1)));
INSERT INTO menu VALUES(1,'Kelewele','Spicy fried plantain',2000,1);
INSERT INTO menu VALUES(2,'Pork · full pack','Full serving of pork',5000,1);
INSERT INTO menu VALUES(3,'Gizzard','Spicy gizzard',2000,1);
INSERT INTO menu VALUES(4,'Sausage','Spicy sausage',1500,1);
INSERT INTO menu VALUES(5,'Pork · side','Side portion of pork',3000,1);
INSERT INTO menu VALUES(6,'Extra kelewele','Add to a serving of kelewele',500,1);
INSERT INTO menu VALUES(7,'King Combo','Kelewele, one protein and a drink',5000,1);
INSERT INTO menu VALUES(8,'Drink · 250 ml','Choose your flavour',1000,1);
INSERT INTO menu VALUES(9,'Drink · 350 ml','Choose your flavour',1200,1);
INSERT INTO menu VALUES(10,'Drink · 500 ml','Choose your flavour',1500,1);
INSERT INTO menu VALUES(11,'Sausage · option 2','Spicy sausage',2000,1);
CREATE TABLE branches(id INTEGER PRIMARY KEY,name TEXT UNIQUE,address TEXT,opens TEXT,closes TEXT,active INTEGER CHECK(active IN(0,1)));
INSERT INTO branches VALUES(1,'Berekuso','Ashesi University main gate, Berekuso, Ghana','18:00','01:00',1);
CREATE TABLE deals(id INTEGER PRIMARY KEY,title TEXT,start TEXT,finish TEXT,percent INTEGER CHECK(percent BETWEEN 1 AND 80),CHECK(start<=finish));
CREATE TABLE orders(id INTEGER PRIMARY KEY,ref TEXT UNIQUE NOT NULL,user INTEGER REFERENCES users,phone TEXT,branch TEXT,items TEXT,total INTEGER CHECK(total>0),status TEXT CHECK(status IN('Pending','Paid','Preparing','Ready','Collected')),created TEXT DEFAULT CURRENT_TIMESTAMP,paid TEXT);
CREATE TABLE reviews(id INTEGER PRIMARY KEY,order_id INTEGER UNIQUE REFERENCES orders,rating INTEGER CHECK(rating BETWEEN 1 AND 5),body TEXT,visible INTEGER DEFAULT 0);
CREATE TABLE attempts(ip TEXT,stamp INTEGER);
CREATE TABLE zones(id INTEGER PRIMARY KEY, branch_id INTEGER NOT NULL REFERENCES branches(id),name TEXT NOT NULL,fee INTEGER NOT NULL CHECK(fee IN (500,1000)), UNIQUE(branch_id,name));
CREATE TABLE fulfilment(order_id INTEGER PRIMARY KEY REFERENCES orders(id),zone TEXT,fee INTEGER NOT NULL DEFAULT 0,address TEXT NOT NULL DEFAULT '',dispatched INTEGER NOT NULL DEFAULT 0);
CREATE TABLE ready_alerts(order_id INTEGER PRIMARY KEY REFERENCES orders(id), sent INTEGER NOT NULL DEFAULT 0);
CREATE TABLE weekly_hours(branch_id INTEGER REFERENCES branches(id),weekday INTEGER CHECK(weekday BETWEEN 1 AND 7),hours TEXT NOT NULL,PRIMARY KEY(branch_id,weekday));
CREATE TABLE account_tokens(user_id INTEGER REFERENCES users(id),purpose TEXT NOT NULL,digest TEXT UNIQUE NOT NULL,expires INTEGER NOT NULL,issued INTEGER NOT NULL,PRIMARY KEY(user_id,purpose));
CREATE TABLE verified_users(user_id INTEGER PRIMARY KEY REFERENCES users(id));
CREATE TABLE refunds(order_id INTEGER PRIMARY KEY REFERENCES orders(id),state TEXT NOT NULL,provider_id TEXT);
CREATE TABLE branch_menu(branch_id INTEGER REFERENCES branches(id),item_id INTEGER REFERENCES menu(id),available INTEGER CHECK(available IN(0,1)),PRIMARY KEY(branch_id,item_id));
CREATE TABLE branch_offers(deal_id INTEGER PRIMARY KEY REFERENCES deals(id),branch_id INTEGER REFERENCES branches(id));
CREATE TABLE privacy_policy(id INTEGER PRIMARY KEY CHECK(id=1),notice TEXT NOT NULL,days INTEGER NOT NULL CHECK(days>=1));
CREATE TABLE cancelled_payments(order_id INTEGER PRIMARY KEY REFERENCES orders(id),reason TEXT NOT NULL);
CREATE TABLE checkout_links(ref TEXT PRIMARY KEY,url TEXT NOT NULL);
CREATE TABLE completions(order_id INTEGER PRIMARY KEY REFERENCES orders(id),finished TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE shop_migrations(name TEXT PRIMARY KEY);
INSERT INTO shop_migrations VALUES('002-counter');
CREATE TABLE customer_profiles (
 user_id INTEGER PRIMARY KEY REFERENCES users(id),
 full_name TEXT NOT NULL,
 phone TEXT NOT NULL,
 birth_date TEXT
);
CREATE TABLE delivery_requests (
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
CREATE TABLE ready_calls (
 order_id INTEGER PRIMARY KEY REFERENCES orders(id),
 staff_id INTEGER NOT NULL REFERENCES users(id),
 called_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE customer_preferences (
 user_id INTEGER PRIMARY KEY REFERENCES users(id) ON DELETE CASCADE,
 method TEXT NOT NULL CHECK(method IN ('pickup','delivery')),
 contact TEXT NOT NULL CHECK(contact IN ('saved','ask'))
);
CREATE TABLE staff_access (
 user_id INTEGER PRIMARY KEY REFERENCES users(id) ON DELETE CASCADE,
 enabled INTEGER NOT NULL DEFAULT 1 CHECK(enabled IN (0,1)),
 generation INTEGER NOT NULL DEFAULT 0
);
CREATE TABLE email_changes (
 user_id INTEGER PRIMARY KEY REFERENCES users(id) ON DELETE CASCADE,
 email TEXT NOT NULL, digest TEXT UNIQUE NOT NULL, expires INTEGER NOT NULL
);
CREATE TABLE receipt_queue (
 order_id INTEGER PRIMARY KEY REFERENCES orders(id) ON DELETE CASCADE,
 retry_after INTEGER NOT NULL DEFAULT 0
);
CREATE TABLE sign_in_codes (
 user_id INTEGER PRIMARY KEY REFERENCES users(id) ON DELETE CASCADE,
 sms TEXT,
 revision TEXT NOT NULL
);
CREATE TRIGGER track_completion AFTER UPDATE OF status ON orders WHEN NEW.status='Collected' AND OLD.status<>'Collected' BEGIN INSERT OR IGNORE INTO completions(order_id) VALUES(NEW.id); END;
CREATE TRIGGER expire_email_change AFTER UPDATE OF hash,email ON users
BEGIN
 DELETE FROM email_changes WHERE user_id=NEW.id;
END;
CREATE TRIGGER queue_receipt AFTER UPDATE OF status ON orders
WHEN OLD.status='Pending' AND NEW.status='Paid'
BEGIN
 INSERT OR IGNORE INTO receipt_queue(order_id) VALUES(NEW.id);
END;
CREATE INDEX shopper ON orders(user,id);
CREATE INDEX orders_paid_time ON orders(paid);
COMMIT;
