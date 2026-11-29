-- MIGRATION 003: UNIQUE BODY STATISTICS

ALTER TABLE body_statistics

ADD CONSTRAINT uq_body_statistic

UNIQUE (body_id, stat_name);