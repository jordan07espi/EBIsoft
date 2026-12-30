ALTER TABLE users ADD birth DATE NULL;
CREATE TABLE birthday_deliveries (
 day DATE NOT NULL, birthday_id INT NOT NULL, endpoint_id CHAR(64) NOT NULL,
 PRIMARY KEY(day,birthday_id,endpoint_id)
);
