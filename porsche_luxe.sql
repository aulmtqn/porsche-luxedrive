

CREATE DATABASE IF NOT EXISTS porsche_luxe
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE porsche_luxe;

CREATE TABLE IF NOT EXISTS admin (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    email       VARCHAR(100) NOT NULL UNIQUE,
    password    VARCHAR(255) NOT NULL,
    nama        VARCHAR(100) NOT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT IGNORE INTO admin (email, password, nama)
VALUES ('admin@porsche.com', 'porsche123', 'Administrator');

CREATE TABLE IF NOT EXISTS fleet (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    nama        VARCHAR(150) NOT NULL,
    tahun       YEAR NOT NULL,
    kategori    ENUM('sportscar','suv','electric','classic') NOT NULL DEFAULT 'sportscar',
    mesin       VARCHAR(80),
    tenaga      VARCHAR(40),
    akselerasi  VARCHAR(40),
    harga_hari  DECIMAL(12,0) NOT NULL DEFAULT 0,
    status      ENUM('available','booked','maintenance') NOT NULL DEFAULT 'available',
    gambar      VARCHAR(255) DEFAULT NULL,
    deskripsi   TEXT,
    urutan      INT DEFAULT 0,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ── Data awal (tanpa gambar, nanti diisi via admin panel) ──
INSERT INTO fleet (nama, tahun, kategori, mesin, tenaga, akselerasi, harga_hari, status, deskripsi, urutan) VALUES
('Porsche 911 Carrera S',       2024, 'sportscar', '3.0L Twin-Turbo',  '450 HP',  '3.6 SEC', 4500000, 'available', 'The benchmark sports car. Twin-turbocharged flat-six delivers breathtaking performance wrapped in iconic Porsche silhouette.', 1),
('Porsche 911 GT3 RS',          2024, 'sportscar', '4.0L Nat. Aspirated','525 HP','3.2 SEC', 9500000, 'available', 'Track-bred, road-legal perfection. The GT3 RS represents the absolute pinnacle of naturally aspirated engineering.', 2),
('Porsche Taycan Turbo S',      2024, 'electric',  'Dual Motor EV',    '760 HP',  '2.8 SEC', 7200000, 'available', 'The electric revolution in Stuttgart clothing. Instant torque meets Porsche precision in this landmark EV.', 3),
('Porsche Cayenne Turbo GT',    2024, 'suv',       '4.0L V8 Bi-Turbo', '640 HP',  '3.3 SEC', 5800000, 'available', 'The ultimate performance SUV. Cayenne Turbo GT blends daily practicality with supercar-grade dynamics.', 4),
('Porsche 718 Cayman GT4',      2023, 'sportscar', '4.0L Nat. Aspirated','414 HP','4.4 SEC', 3800000, 'booked',    'Mid-engine balance mastered. The Cayman GT4 is the purist choice — raw, communicative, and addictive.', 5),
('Porsche 964 Carrera RS',      1992, 'classic',   '3.6L Flat-Six',    '260 HP',  '5.3 SEC', 6200000, 'available', 'A time machine in mechanical form. The 964 RS is the holy grail of air-cooled Porsche heritage.', 6),
('Porsche Panamera Turbo S',    2024, 'suv',       '4.0L V8 Bi-Turbo', '620 HP',  '3.1 SEC', 6800000, 'available', 'The four-door sports car reimagined. Executive luxury meets explosive performance in the Panamera Turbo S.', 7),
('Porsche Macan Turbo Electric',2024, 'electric',  'Dual Motor EV',    '639 HP',  '3.3 SEC', 4200000, 'available', 'The future of compact performance. All-electric Macan Turbo redefines the compact luxury SUV segment.', 8),
('Porsche 911 Targa 4S',        2024, 'sportscar', '3.0L Twin-Turbo',  '450 HP',  '3.6 SEC', 5200000, 'available', 'Open-air elegance with a roll-bar icon. The Targa blends convertible freedom with coupe rigidity.', 9),
('Porsche 356 Speedster Rep.',  1957, 'classic',   '1.6L Flat-Four',    '70 HP',  '12.0 SEC',8500000, 'available', 'Where it all began. This Speedster replica captures the spirit of the original 1957 masterpiece.', 10),
('Porsche 911 GT2 RS',          2023, 'sportscar', '3.8L Twin-Turbo',  '700 HP',  '2.7 SEC',12000000,'available', 'The most powerful 911 ever made. The GT2 RS is Porsche\'s uncompromising assault on lap records.', 11),
('Porsche Taycan Cross Turismo', 2024,'electric',  'Dual Motor EV',    '571 HP',  '3.3 SEC', 5500000, 'available', 'Adventurous and electric. The Cross Turismo combines estate practicality with Taycan performance DNA.', 12);

-- ── Tabel pesan kontak ──
CREATE TABLE IF NOT EXISTS pesan (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    nama        VARCHAR(100),
    email       VARCHAR(100),
    pesan       TEXT,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    is_read     TINYINT(1) DEFAULT 0
) ENGINE=InnoDB;



-- ── Tabel customer ──
CREATE TABLE IF NOT EXISTS customer (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    nama            VARCHAR(100) NOT NULL,
    email           VARCHAR(100) NOT NULL UNIQUE,
    password        VARCHAR(255) NOT NULL,
    no_hp           VARCHAR(20),
    alamat          TEXT,
    foto_ktp        VARCHAR(255) DEFAULT NULL,
    status          ENUM('active','inactive') DEFAULT 'active',
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;


-- ── Tabel customer_orders ──
CREATE TABLE IF NOT EXISTS customer_orders (
    id                  INT AUTO_INCREMENT PRIMARY KEY,

    customer_id         INT NOT NULL,
    fleet_id            INT NOT NULL,

    tanggal_mulai       DATE NOT NULL,
    tanggal_selesai     DATE NOT NULL,
    jumlah_hari         INT NOT NULL,

    harga_per_hari      DECIMAL(12,0) NOT NULL,
    total_harga         DECIMAL(12,0) NOT NULL,

    status_pembayaran   ENUM(
                            'pending',
                            'paid',
                            'failed',
                            'refunded'
                        ) DEFAULT 'pending',

    status_order        ENUM(
                            'pending',
                            'confirmed',
                            'ongoing',
                            'completed',
                            'cancelled'
                        ) DEFAULT 'pending',

    catatan             TEXT,

    created_at          TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at          TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_order_customer
        FOREIGN KEY (customer_id)
        REFERENCES customer(id)
        ON DELETE CASCADE,

    CONSTRAINT fk_order_fleet
        FOREIGN KEY (fleet_id)
        REFERENCES fleet(id)
        ON DELETE CASCADE
) ENGINE=InnoDB;
-- ── Tabel foto tambahan per mobil ──
CREATE TABLE IF NOT EXISTS fleet_photos (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    fleet_id    INT NOT NULL,
    foto_url    VARCHAR(255) NOT NULL,
    caption     VARCHAR(100) DEFAULT NULL,
    urutan      INT DEFAULT 0,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_photo_fleet
        FOREIGN KEY (fleet_id)
        REFERENCES fleet(id)
        ON DELETE CASCADE
) ENGINE=InnoDB;






ALTER TABLE customer_orders
ADD COLUMN IF NOT EXISTS pickup_location VARCHAR(100) DEFAULT NULL,
ADD COLUMN IF NOT EXISTS return_location VARCHAR(100) DEFAULT NULL,
ADD COLUMN IF NOT EXISTS pickup_time TIME DEFAULT NULL,
ADD COLUMN IF NOT EXISTS return_time TIME DEFAULT NULL,
ADD COLUMN IF NOT EXISTS license_number VARCHAR(50) DEFAULT NULL,
ADD COLUMN IF NOT EXISTS country VARCHAR(100) DEFAULT NULL,
ADD COLUMN IF NOT EXISTS addons_selected JSON DEFAULT NULL;

-- ── Favorites table ──
CREATE TABLE IF NOT EXISTS favorites (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    fleet_id    INT NOT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_customer_fleet (customer_id, fleet_id),
    FOREIGN KEY (customer_id) REFERENCES customer(id) ON DELETE CASCADE,
    FOREIGN KEY (fleet_id)    REFERENCES fleet(id)    ON DELETE CASCADE
) ENGINE=InnoDB;