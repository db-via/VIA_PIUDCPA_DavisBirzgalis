-- MIGRATION 002: UNIQUE CELESTIAL BODY NAMES

ALTER TABLE celestial_bodies

ADD CONSTRAINT uq_celestial_body_name

UNIQUE (name);