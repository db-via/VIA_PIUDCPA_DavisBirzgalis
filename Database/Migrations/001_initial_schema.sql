-- MIGRATION 001: INITIAL DATABASE SCHEMA
CREATE TABLE celestial_bodies (

    id INT NOT NULL AUTO_INCREMENT,

    name VARCHAR(100) NOT NULL,

    type ENUM(
        'Star',
        'Planet',
        'Moon',
        'Dwarf Planet'
    ) NOT NULL,

    parent_id INT DEFAULT NULL,

    x_position DECIMAL(5,2) DEFAULT NULL,

    display_size INT NOT NULL,

    image_path VARCHAR(255) DEFAULT NULL,

    wiki_url VARCHAR(255) DEFAULT NULL,

    description TEXT,

    audio_path VARCHAR(255) DEFAULT NULL,

    PRIMARY KEY (id),

    KEY parent_id (parent_id),

    CONSTRAINT celestial_bodies_ibfk_1
        FOREIGN KEY (parent_id)
        REFERENCES celestial_bodies(id)
        ON DELETE SET NULL

) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE body_statistics (

    id INT NOT NULL AUTO_INCREMENT,

    body_id INT NOT NULL,

    stat_name VARCHAR(100) NOT NULL,

    stat_value VARCHAR(255) NOT NULL,

    PRIMARY KEY (id),

    KEY body_id (body_id),

    CONSTRAINT body_statistics_ibfk_1
        FOREIGN KEY (body_id)
        REFERENCES celestial_bodies(id)
        ON DELETE CASCADE

) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_0900_ai_ci;