-- SEO·GEO·AEO·웹접근성 항목 추가 (변형 단위)
-- 적용: mysql -udbadmin -p bridge < database/migrations/2026-11-19_seo_a11y.sql
SET NAMES utf8mb4;
ALTER TABLE variants
    ADD COLUMN seo_title        VARCHAR(80)  NOT NULL DEFAULT '' AFTER key_summary,   -- 검색 결과·브라우저 탭 제목
    ADD COLUMN seo_description  VARCHAR(200) NOT NULL DEFAULT '' AFTER seo_title,     -- 검색 결과 설명
    ADD COLUMN og_title         VARCHAR(80)  NOT NULL DEFAULT '' AFTER seo_description,
    ADD COLUMN og_description   VARCHAR(200) NOT NULL DEFAULT '' AFTER og_title,
    ADD COLUMN og_image_path    VARCHAR(255) NOT NULL DEFAULT '' AFTER og_description, -- 카카오톡·SNS 공유 이미지(1200x630 권장)
    ADD COLUMN canonical_url    VARCHAR(500) NOT NULL DEFAULT '' AFTER og_image_path,
    ADD COLUMN robots_index     TINYINT(1)   NOT NULL DEFAULT 0  AFTER canonical_url,  -- 0: 검색 노출 안 함(광고 랜딩 기본)
    ADD COLUMN faq_schema       TINYINT(1)   NOT NULL DEFAULT 1  AFTER robots_index,   -- FAQ 구조화 데이터(AEO·GEO)
    ADD COLUMN image_title      VARCHAR(200) NOT NULL DEFAULT '' AFTER image_alt;      -- 이미지 title(마우스 오버 설명)
