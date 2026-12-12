-- PetCorner : skema database (SQLite)
-- Dibuat otomatis saat aplikasi pertama kali dijalankan.

CREATE TABLE users (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    name        TEXT NOT NULL,
    email       TEXT NOT NULL UNIQUE,
    password    TEXT NOT NULL,
    role        TEXT NOT NULL DEFAULT 'user',        -- user | admin
    created_at  TEXT NOT NULL DEFAULT (datetime('now'))
);

-- Hewan peliharaan milik pengguna: dasar fitur rekomendasi produk
CREATE TABLE pets (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id     INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    name        TEXT NOT NULL,
    species     TEXT NOT NULL,                       -- kucing | anjing | ikan | burung | kelinci
    life_stage  TEXT NOT NULL DEFAULT 'dewasa',      -- anak | dewasa | senior
    created_at  TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE categories (
    id    INTEGER PRIMARY KEY AUTOINCREMENT,
    name  TEXT NOT NULL,
    icon  TEXT NOT NULL DEFAULT '📦'
);

CREATE TABLE products (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    category_id   INTEGER NOT NULL REFERENCES categories(id),
    name          TEXT NOT NULL,
    description   TEXT NOT NULL,
    price         INTEGER NOT NULL,
    stock         INTEGER NOT NULL DEFAULT 0,
    species       TEXT NOT NULL DEFAULT 'semua',     -- kucing | anjing | ikan | burung | kelinci | semua
    life_stage    TEXT NOT NULL DEFAULT 'semua',     -- anak | dewasa | senior | semua
    consume_days  INTEGER,                           -- lama habis per unit (hari); dipakai untuk pengingat beli ulang
    icon          TEXT NOT NULL DEFAULT '🐾',
    color         TEXT NOT NULL DEFAULT '#f97316',
    is_active     INTEGER NOT NULL DEFAULT 1,
    created_at    TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE shipping_rates (
    id    INTEGER PRIMARY KEY AUTOINCREMENT,
    city  TEXT NOT NULL UNIQUE,
    cost  INTEGER NOT NULL
);

CREATE TABLE orders (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id         INTEGER NOT NULL REFERENCES users(id),
    code            TEXT NOT NULL UNIQUE,
    subtotal        INTEGER NOT NULL,
    shipping_cost   INTEGER NOT NULL,
    total           INTEGER NOT NULL,
    status          TEXT NOT NULL DEFAULT 'pending', -- pending | paid | packed | shipped | done | cancelled
    payment_method  TEXT,
    recipient       TEXT NOT NULL,
    phone           TEXT NOT NULL,
    address         TEXT NOT NULL,
    city            TEXT NOT NULL,
    courier         TEXT NOT NULL,
    tracking_no     TEXT,
    created_at      TEXT NOT NULL DEFAULT (datetime('now')),
    paid_at         TEXT
);

CREATE TABLE order_items (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id    INTEGER NOT NULL REFERENCES orders(id) ON DELETE CASCADE,
    product_id  INTEGER NOT NULL REFERENCES products(id),
    name        TEXT NOT NULL,
    price       INTEGER NOT NULL,
    qty         INTEGER NOT NULL
);

CREATE TABLE reviews (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    product_id  INTEGER NOT NULL REFERENCES products(id) ON DELETE CASCADE,
    user_id     INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    rating      INTEGER NOT NULL CHECK (rating BETWEEN 1 AND 5),
    comment     TEXT NOT NULL,
    created_at  TEXT NOT NULL DEFAULT (datetime('now')),
    UNIQUE (product_id, user_id)
);
