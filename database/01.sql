SET NAMES utf8mb4;
CREATE TABLE users (
 id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL, cedula VARCHAR(15) UNIQUE NOT NULL,
 pass VARCHAR(255) NOT NULL, role ENUM('Administrador','Líder','Miembro') NOT NULL,
 active BOOLEAN DEFAULT TRUE, version INT DEFAULT 1
);
CREATE TABLE lessons (
 day DATE PRIMARY KEY, title VARCHAR(180), topic VARCHAR(240), series VARCHAR(180),
 devotional VARCHAR(100), notes VARCHAR(500)
);
CREATE TABLE shifts (
 id INT AUTO_INCREMENT PRIMARY KEY, day DATE NOT NULL, service TINYINT NOT NULL, room TINYINT NOT NULL,
 slot TINYINT NOT NULL, planned INT NOT NULL, actual INT, arrival TIME, absent BOOLEAN DEFAULT FALSE,
 UNIQUE(day,service,room,slot), UNIQUE(day,service,planned), UNIQUE(day,service,actual),
 FOREIGN KEY(planned) REFERENCES users(id), FOREIGN KEY(actual) REFERENCES users(id)
);
CREATE TABLE children (
 id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL, birth DATE NOT NULL,
 UNIQUE(name,birth)
);
CREATE TABLE visits (
 child INT, day DATE, service TINYINT, room TINYINT NOT NULL, present BOOLEAN DEFAULT FALSE,
 PRIMARY KEY(child,day,service), FOREIGN KEY(child) REFERENCES children(id), INDEX(day,service)
);
CREATE TABLE offerings (
 day DATE, service TINYINT, room TINYINT, amount DECIMAL(9,2) NOT NULL, recorded_by INT,
 PRIMARY KEY(day,service,room), FOREIGN KEY(recorded_by) REFERENCES users(id)
);
CREATE TABLE subscriptions (
 endpoint_id CHAR(64) PRIMARY KEY, user_id INT, payload JSON, FOREIGN KEY(user_id) REFERENCES users(id)
);
CREATE TABLE failures (ip VARCHAR(45), at_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX(ip,at_time));
