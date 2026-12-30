<?php
if(!defined('EBISOFT_APP')){http_response_code(404);exit;}
return [
"SET NAMES utf8mb4",
"CREATE TABLE IF NOT EXISTS users (
 id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(201) NOT NULL,
        first_name VARCHAR(100) NOT NULL DEFAULT '',last_name VARCHAR(100) NOT NULL DEFAULT '',
        phone VARCHAR(24) NOT NULL DEFAULT '',photo MEDIUMBLOB,birth DATE,cedula VARCHAR(15) UNIQUE NOT NULL,
 pass VARCHAR(255) NOT NULL, role ENUM('Administrador','Líder','Miembro') NOT NULL,
 active BOOLEAN DEFAULT TRUE, version INT DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
"CREATE TABLE IF NOT EXISTS lessons (
 day DATE PRIMARY KEY, title VARCHAR(180), topic VARCHAR(240), series VARCHAR(180),
 devotional VARCHAR(201), notes VARCHAR(500), devotional_id INT,
        FOREIGN KEY(devotional_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
"CREATE TABLE IF NOT EXISTS shifts (
 id INT AUTO_INCREMENT PRIMARY KEY, day DATE NOT NULL, service TINYINT NOT NULL, room TINYINT NOT NULL,
 slot TINYINT NOT NULL, planned INT NOT NULL, actual INT, arrival TIME, absent BOOLEAN DEFAULT FALSE,
 UNIQUE(day,service,room,slot), UNIQUE(day,service,planned), UNIQUE(day,service,actual),
 FOREIGN KEY(planned) REFERENCES users(id), FOREIGN KEY(actual) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
"CREATE TABLE IF NOT EXISTS children (
 id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL, birth DATE NOT NULL,photo MEDIUMBLOB,
 UNIQUE(name,birth)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
"CREATE TABLE IF NOT EXISTS visits (
 child INT, day DATE, service TINYINT, room TINYINT NOT NULL, present BOOLEAN DEFAULT FALSE,
 PRIMARY KEY(child,day,service), FOREIGN KEY(child) REFERENCES children(id), INDEX(day,service)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
"CREATE TABLE IF NOT EXISTS offerings (
 day DATE, service TINYINT, room TINYINT, amount DECIMAL(9,2) NOT NULL, recorded_by INT,
 PRIMARY KEY(day,service,room), FOREIGN KEY(recorded_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
"CREATE TABLE IF NOT EXISTS subscriptions (
 endpoint_id CHAR(64) PRIMARY KEY, user_id INT, payload JSON, FOREIGN KEY(user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
"CREATE TABLE IF NOT EXISTS failures (ip VARCHAR(45), at_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX(ip,at_time)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
"CREATE TABLE IF NOT EXISTS changes_feed (id TINYINT PRIMARY KEY, revision BIGINT NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
"INSERT IGNORE INTO changes_feed VALUES(1,1)",
"CREATE TABLE IF NOT EXISTS birthday_deliveries (
 day DATE NOT NULL, birthday_id INT NOT NULL, endpoint_id CHAR(64) NOT NULL,
 PRIMARY KEY(day,birthday_id,endpoint_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
"CREATE TABLE IF NOT EXISTS shift_deliveries (
 notice_day DATE NOT NULL, shift_day DATE NOT NULL,
 service TINYINT NOT NULL, room TINYINT NOT NULL, user_id INT NOT NULL,
 endpoint_id CHAR(64) NOT NULL,
 PRIMARY KEY (notice_day,shift_day,service,room,user_id,endpoint_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
"CREATE TABLE IF NOT EXISTS push_tests (
 endpoint_id CHAR(64) PRIMARY KEY, user_id INT NOT NULL,
 requested TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
];
