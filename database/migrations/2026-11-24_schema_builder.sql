-- 구조화 데이터(JSON-LD) 관리 항목 추가 — AI 검색(GEO)·답변엔진(AEO)·검색(SEO)
-- 공통 항목(Organization 법인명·공식 채널·고객센터, WebSite)은 settings(key/value)라 컬럼 추가 없음
-- 적용: MYSQL_PWD="$(cat ~/Desktop/php_test_data/.mysql_dbadmin_password)" mysql -udbadmin bridge < database/migrations/2026-11-24_schema_builder.sql
SET NAMES utf8mb4;

ALTER TABLE products
    ADD COLUMN schema_product     TINYINT(1)   NOT NULL DEFAULT 1  AFTER compliance_number,  -- 보험 상품(FinancialProduct) 구조화 데이터
    ADD COLUMN schema_category    VARCHAR(60)  NOT NULL DEFAULT '' AFTER schema_product,     -- 보험 종류(예: 암보험)
    ADD COLUMN schema_description VARCHAR(500) NOT NULL DEFAULT '' AFTER schema_category;    -- 상품 한두 문장 설명(비우면 페이지 핵심 요약)

ALTER TABLE variants
    ADD COLUMN schema_keywords    VARCHAR(300) NOT NULL DEFAULT '' AFTER faq_schema,         -- 핵심 키워드(쉼표 구분)
    ADD COLUMN schema_speakable   TINYINT(1)   NOT NULL DEFAULT 1  AFTER schema_keywords,    -- 핵심 요약·FAQ 를 낭독·인용 대상으로 지정
    ADD COLUMN schema_custom      TEXT         NOT NULL DEFAULT ('') AFTER schema_speakable; -- 직접 작성한 JSON-LD(@graph 에 추가)
