-- 100% independently queried. 
PRAGMA foreign_keys=ON;
CREATE TABLE users(id INTEGER PRIMARY KEY,email TEXT UNIQUE NOT NULL,hash TEXT NOT NULL,role TEXT CHECK(role IN ('customer','staff','owner')));
CREATE TABLE menu(id INTEGER PRIMARY KEY,name TEXT UNIQUE NOT NULL,description TEXT,price INTEGER CHECK(price BETWEEN 1 AND 1000000),active INTEGER CHECK(active IN(0,1)));
CREATE TABLE branches(id INTEGER PRIMARY KEY,name TEXT UNIQUE,address TEXT,opens TEXT,closes TEXT,active INTEGER CHECK(active IN(0,1)));
CREATE TABLE deals(id INTEGER PRIMARY KEY,title TEXT,start TEXT,finish TEXT,percent INTEGER CHECK(percent BETWEEN 1 AND 80),CHECK(start<=finish));
CREATE TABLE orders(id INTEGER PRIMARY KEY,ref TEXT UNIQUE NOT NULL,user INTEGER REFERENCES users,phone TEXT,branch TEXT,items TEXT,total INTEGER CHECK(total>0),status TEXT CHECK(status IN('Pending','Paid','Preparing','Ready','Collected')),created TEXT DEFAULT CURRENT_TIMESTAMP,paid TEXT);
CREATE TABLE reviews(id INTEGER PRIMARY KEY,order_id INTEGER UNIQUE REFERENCES orders,rating INTEGER CHECK(rating BETWEEN 1 AND 5),body TEXT,visible INTEGER DEFAULT 0);
CREATE TABLE attempts(ip TEXT,stamp INTEGER);
CREATE INDEX shopper ON orders(user,id);
INSERT INTO menu VALUES
(1,'Kelewele','Spicy fried plantain',2000,1),
(2,'Pork · full pack','Full serving of pork',5000,1),
(3,'Gizzard','Spicy gizzard',2000,1),
(4,'Sausage','Spicy sausage',1500,1),
(5,'Pork · side','Side portion of pork',3000,1),
(6,'Extra kelewele','Add to a serving of kelewele',500,1),
(7,'King Combo','Kelewele, one protein and a drink',5000,1),
(8,'Drink · 250 ml','Choose your flavour',1000,1),
(9,'Drink · 350 ml','Choose your flavour',1200,1),
(10,'Drink · 500 ml','Choose your flavour',1500,1);
INSERT INTO branches VALUES(1,'Berekuso','Ashesi University main gate, Berekuso, Ghana','11:00','22:00',1);
INSERT INTO menu VALUES(11,'Sausage · option 2','Spicy sausage',2000,1);
