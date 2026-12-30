SET NAMES utf8mb4;
ALTER TABLE lessons MODIFY devotional VARCHAR(201),
 ADD devotional_id INT NULL,
 ADD CONSTRAINT fk_lesson_devotional FOREIGN KEY (devotional_id) REFERENCES users(id);
UPDATE lessons SET title=UPPER(title),topic=UPPER(topic),series=UPPER(series),
 devotional=UPPER(TRIM(devotional)),notes=UPPER(notes);
UPDATE lessons l
JOIN (SELECT name, MIN(id) person FROM users GROUP BY name HAVING COUNT(*)=1) u
 ON u.name=l.devotional
SET l.devotional_id=u.person
WHERE l.devotional<>'';
