-- Sport+ store, tables and some sample data
-- import it in phpMyAdmin or with mysql -u root < sportplus_store.sql

DROP DATABASE IF EXISTS sportplus_store;
CREATE DATABASE sportplus_store CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sportplus_store;

-- user for the aplication so php does not connect as root
CREATE USER IF NOT EXISTS 'sportplus_app'@'localhost' IDENTIFIED BY 'Sp0rtPlus-2026';
GRANT SELECT, INSERT, UPDATE, DELETE ON sportplus_store.* TO 'sportplus_app'@'localhost';
FLUSH PRIVILEGES;

-- catalogue

CREATE TABLE category (
  category_id   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name          VARCHAR(60)  NOT NULL,
  description   VARCHAR(255) NOT NULL,
  image         VARCHAR(120) NOT NULL,
  PRIMARY KEY (category_id),
  UNIQUE KEY uq_category_name (name)
) ENGINE=InnoDB;

CREATE TABLE product (
  product_id        INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  category_id       INT UNSIGNED  NOT NULL,
  name              VARCHAR(100)  NOT NULL,
  short_description VARCHAR(255)  NOT NULL,
  long_description  TEXT          NOT NULL,
  price             DECIMAL(8,2)  NOT NULL,
  stock             INT UNSIGNED  NOT NULL DEFAULT 0,
  image             VARCHAR(120)  NOT NULL,
  PRIMARY KEY (product_id),
  KEY idx_product_category (category_id),
  CONSTRAINT fk_product_category FOREIGN KEY (category_id)
    REFERENCES category (category_id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT chk_product_price CHECK (price > 0)
) ENGINE=InnoDB;

-- customers, registered and guests

CREATE TABLE customer (
  customer_id   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  customer_type ENUM('registered','guest') NOT NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (customer_id)
) ENGINE=InnoDB;

CREATE TABLE registered_customer (
  customer_id   INT UNSIGNED NOT NULL,
  full_name     VARCHAR(120) NOT NULL,
  email         VARCHAR(120) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  address       VARCHAR(200) NOT NULL,
  city          VARCHAR(80)  NOT NULL,
  postcode      VARCHAR(10)  NOT NULL,
  PRIMARY KEY (customer_id),
  UNIQUE KEY uq_registered_email (email),
  CONSTRAINT fk_registered_customer FOREIGN KEY (customer_id)
    REFERENCES customer (customer_id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

-- orders

CREATE TABLE order_status (
  status_id   TINYINT UNSIGNED NOT NULL,
  description VARCHAR(40) NOT NULL,
  PRIMARY KEY (status_id)
) ENGINE=InnoDB;

CREATE TABLE orders (
  order_id      INT UNSIGNED NOT NULL AUTO_INCREMENT,
  customer_id   INT UNSIGNED NOT NULL,
  status_id     TINYINT UNSIGNED NOT NULL DEFAULT 1,
  order_date    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  contact_email VARCHAR(120) NOT NULL,
  ship_name     VARCHAR(120) NULL,
  ship_address  VARCHAR(200) NOT NULL,
  ship_city     VARCHAR(80)  NOT NULL,
  ship_postcode VARCHAR(10)  NOT NULL,
  order_total   DECIMAL(10,2) NOT NULL,
  PRIMARY KEY (order_id),
  KEY idx_orders_customer (customer_id),
  KEY idx_orders_status (status_id),
  CONSTRAINT fk_orders_customer FOREIGN KEY (customer_id)
    REFERENCES customer (customer_id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_orders_status FOREIGN KEY (status_id)
    REFERENCES order_status (status_id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- weak entity, the key is order_id + line_number
CREATE TABLE order_line (
  order_id    INT UNSIGNED NOT NULL,
  line_number SMALLINT UNSIGNED NOT NULL,
  product_id  INT UNSIGNED NOT NULL,
  units       SMALLINT UNSIGNED NOT NULL,
  unit_price  DECIMAL(8,2) NOT NULL,
  line_total  DECIMAL(10,2) NOT NULL,
  PRIMARY KEY (order_id, line_number),
  KEY idx_line_product (product_id),
  CONSTRAINT fk_line_order FOREIGN KEY (order_id)
    REFERENCES orders (order_id) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_line_product FOREIGN KEY (product_id)
    REFERENCES product (product_id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT chk_line_units CHECK (units > 0)
) ENGINE=InnoDB;

-- sample data

INSERT INTO order_status (status_id, description) VALUES
  (1, 'Received'),
  (2, 'Processing'),
  (3, 'Shipped'),
  (4, 'Cancelled');

INSERT INTO category (category_id, name, description, image) VALUES
  (1, 'Running',  'Shoes, clothing and gadgets for road and trail running', 'running.jpg'),
  (2, 'Football', 'Boots, balls and gear for players and goalkeepers',      'football.jpg'),
  (3, 'Cycling',  'Helmets, jerseys and accessories for road and mountain',  'cycling.jpg'),
  (4, 'Swimming', 'Goggles, caps and swimwear for the pool and open water',  'swimming.jpg');

INSERT INTO product (product_id, category_id, name, short_description, long_description, price, stock, image) VALUES
  (1, 1, 'Trail running shoes TR-500', 'Grippy trail shoes with a cushioned sole',
   'Trail running shoes with a 5 mm lug outsole for muddy and rocky paths, a reinforced toe cap and a cushioned midsole for long distances. Drop of 8 mm and a weight of 290 g (size 42).',
   89.99, 25, 'trail-shoes.jpg'),
  (2, 1, 'DryFit running T-shirt', 'Light breathable T-shirt for training',
   'Short sleeve running T-shirt made of 100% recycled polyester. The fabric moves sweat away from the skin and dries quickly, and the flat seams avoid chafing on long runs.',
   19.99, 60, 'running-tshirt.jpg'),
  (3, 1, 'GPS running watch', 'GPS watch with heart rate and 7 day battery',
   'Running watch with built-in GPS, wrist heart rate sensor, pace and distance alerts and interval workouts. Up to 7 days of battery in smartwatch mode and 20 hours in GPS mode.',
   149.00, 12, 'gps-watch.jpg'),
  (4, 2, 'Football boots FG Pro', 'Boots for firm natural grass',
   'Football boots with a synthetic upper for a better touch of the ball and a firm ground (FG) soleplate with conical studs. Padded heel and a lightweight design for fast players.',
   69.99, 30, 'football-boots.jpg'),
  (5, 2, 'Match football size 5', 'Thermo-bonded match ball',
   'Size 5 match ball with a thermo-bonded surface that keeps its shape and absorbs less water. Valid for training and official matches on grass and artificial turf.',
   24.99, 40, 'football-ball.jpg'),
  (6, 2, 'Goalkeeper gloves Grip', 'Latex gloves with finger protection',
   'Goalkeeper gloves with a 4 mm latex palm for a strong grip in dry and wet conditions, and finger protection to prevent injuries. Elastic wrist strap for a firm fit.',
   29.99, 20, 'goalkeeper-gloves.jpg'),
  (7, 3, 'Road cycling helmet', 'Ventilated helmet with adjustable fit',
   'Road cycling helmet with 18 air vents, an in-mould shell and a rear wheel to adjust the fit. Certified EN 1078 and weighs 260 g in size M.',
   59.99, 15, 'cycling-helmet.jpg'),
  (8, 3, 'Short sleeve cycling jersey', 'Jersey with three rear pockets',
   'Cycling jersey with a full-length zip, three rear pockets and reflective details. The breathable fabric and the race fit make it comfortable on hot days.',
   39.99, 35, 'cycling-jersey.jpg'),
  (9, 3, 'USB bike lights set', 'Front and rear rechargeable lights',
   'Set of front (400 lumens) and rear LED lights rechargeable by USB-C. Several flashing modes and a quick-release mount that fits most handlebars and seat posts.',
   22.50, 50, 'bike-lights.jpg'),
  (10, 4, 'Anti-fog swimming goggles', 'Goggles with UV protection',
   'Swimming goggles with anti-fog treatment, UV protection and a soft silicone gasket. Three nose bridge sizes included so they fit most faces.',
   14.99, 70, 'swim-goggles.jpg'),
  (11, 4, 'Silicone swim cap', 'Durable cap for long hair',
   'Silicone swim cap that protects the hair from chlorine and reduces drag in the water. The extra volume makes it suitable for long hair.',
   7.99, 90, 'swim-cap.jpg'),
  (12, 4, 'Women''s training swimsuit', 'Chlorine resistant swimsuit',
   'One-piece swimsuit for training, made of a chlorine resistant fabric that keeps its colour and shape. Thin straps for freedom of movement in the shoulders.',
   34.99, 28, 'swimsuit.jpg');
