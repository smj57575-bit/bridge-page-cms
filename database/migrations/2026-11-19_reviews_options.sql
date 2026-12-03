-- 가입 후기 영역 옵션 (상품 단위) + 페이지별 노출 여부
-- 적용: mysql -udbadmin -p bridge < database/migrations/2026-11-19_reviews_options.sql
SET NAMES utf8mb4;
ALTER TABLE products
    ADD COLUMN reviews_enabled  TINYINT(1)       NOT NULL DEFAULT 1           AFTER reviews_note_extra,  -- 후기 영역 사용
    ADD COLUMN reviews_title    VARCHAR(60)      NOT NULL DEFAULT '가입 후기'  AFTER reviews_enabled,     -- 섹션 제목
    ADD COLUMN reviews_note     VARCHAR(400)     NOT NULL DEFAULT ''          AFTER reviews_title,       -- 안내문({상품명}{기준일} 치환, 비우면 기본 문장)
    ADD COLUMN reviews_autoplay TINYINT(1)       NOT NULL DEFAULT 1           AFTER reviews_note,        -- 자동 스크롤
    ADD COLUMN reviews_speed    TINYINT UNSIGNED NOT NULL DEFAULT 6           AFTER reviews_autoplay;    -- 후기 1개당 초(작을수록 빠름)
ALTER TABLE variants
    ADD COLUMN show_reviews     TINYINT(1)       NOT NULL DEFAULT 1           AFTER faq_schema;          -- 이 페이지에 후기 표시
