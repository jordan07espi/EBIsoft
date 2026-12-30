CREATE TABLE shift_deliveries (
 notice_day DATE NOT NULL, shift_day DATE NOT NULL,
 service TINYINT NOT NULL, room TINYINT NOT NULL, user_id INT NOT NULL,
 endpoint_id CHAR(64) NOT NULL,
 PRIMARY KEY (notice_day,shift_day,service,room,user_id,endpoint_id)
);
CREATE TABLE push_tests (
 endpoint_id CHAR(64) PRIMARY KEY, user_id INT NOT NULL,
 requested TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
