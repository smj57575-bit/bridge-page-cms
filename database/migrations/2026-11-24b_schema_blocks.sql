-- 추가형 구조화 데이터(이동 경로·방법·용어·동영상·이벤트·기사) — 관리자 '스키마 추가'
-- 적용: MYSQL_PWD="$(cat ~/Desktop/php_test_data/.mysql_dbadmin_password)" mysql -udbadmin bridge < database/migrations/2026-11-24b_schema_blocks.sql
SET NAMES utf8mb4;
ALTER TABLE variants
    ADD COLUMN schema_blocks TEXT NOT NULL DEFAULT ('[]') AFTER schema_speakable;   -- [{"type":"BreadcrumbList","data":{...}}, ...]
