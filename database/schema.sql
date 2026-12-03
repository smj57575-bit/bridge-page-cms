-- OO생명 브릿지페이지 빌더 스키마 (MySQL 8, utf8mb4)
-- 적용: mysql -udbadmin -p bridge < database/schema.sql
-- 구조: 공통 설정(settings) → 상품(products) → 변형/라이프스테이지(variants) → 카드·FAQ
--       상품별 가입 후기(product_reviews), 측정 이벤트(events), 관리자(admin_users), 로그인 시도 제한(login_attempts)

SET NAMES utf8mb4;

-- 공통 설정·공통 유의문구 (key/value). 키 목록은 app/settings.php 의 SETTING_FIELDS
CREATE TABLE IF NOT EXISTS settings (
    setting_key   VARCHAR(64)  NOT NULL PRIMARY KEY,
    setting_value MEDIUMTEXT   NOT NULL,
    updated_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 상품: URL ?product={slug}
CREATE TABLE IF NOT EXISTS products (
    id                 INT UNSIGNED  NOT NULL AUTO_INCREMENT PRIMARY KEY,
    slug               VARCHAR(40)   NOT NULL UNIQUE,              -- e-term, e-cancer (영문·숫자·-·_)
    name               VARCHAR(100)  NOT NULL,                     -- 헤더 우측 상품명
    theme_color        CHAR(7)       NOT NULL DEFAULT '#F37321',   -- 키컬러(#RRGGBB)
    calculation_url    VARCHAR(500)  NOT NULL DEFAULT '',          -- CTA 이동 주소(https 만)
    cta_top            VARCHAR(60)   NOT NULL DEFAULT '',          -- 비우면 공통 문구
    cta_card           VARCHAR(60)   NOT NULL DEFAULT '',
    cta_floating       VARCHAR(20)   NOT NULL DEFAULT '',
    cta_floating_aria  VARCHAR(60)   NOT NULL DEFAULT '',
    reviews_as_of      VARCHAR(20)   NOT NULL DEFAULT '',          -- 후기 기준일 표기(예: 2026.11.18)
    reviews_note_extra VARCHAR(300)  NOT NULL DEFAULT '',
    reviews_enabled    TINYINT(1)    NOT NULL DEFAULT 1,           -- 후기 영역 사용
    reviews_title      VARCHAR(60)   NOT NULL DEFAULT '가입 후기',  -- 섹션 제목
    reviews_note       VARCHAR(400)  NOT NULL DEFAULT '',          -- 안내문({상품명}{기준일} 치환, 비우면 기본 문장)
    reviews_autoplay   TINYINT(1)    NOT NULL DEFAULT 1,           -- 자동 스크롤
    reviews_speed      TINYINT UNSIGNED NOT NULL DEFAULT 6,        -- 후기 1개당 초
    notice_lines       TEXT          NOT NULL,                     -- 상시 노출 유의문구(줄바꿈 구분)
    notice_conditional TEXT          NOT NULL,                     -- 소구 보장별 추가 문구
    notice_expandable  TEXT          NOT NULL,                     -- 펼치기 영역
    approval_number    VARCHAR(200)  NOT NULL DEFAULT '',          -- 협회 심의필
    compliance_number  VARCHAR(200)  NOT NULL DEFAULT '',          -- 준법감시인 확인필
    schema_product     TINYINT(1)    NOT NULL DEFAULT 1,           -- 보험 상품(FinancialProduct) 구조화 데이터
    schema_category    VARCHAR(60)   NOT NULL DEFAULT '',          -- 보험 종류(예: 암보험)
    schema_description VARCHAR(500)  NOT NULL DEFAULT '',          -- 상품 설명(비우면 페이지 핵심 요약)
    default_variant_id INT UNSIGNED  NULL,                         -- ?stage 없을 때 보여줄 변형
    is_active          TINYINT(1)    NOT NULL DEFAULT 0,           -- 0 이면 공개 URL 404 (관리자 미리보기만)
    sort_order         INT           NOT NULL DEFAULT 0,
    created_at         DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at         DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 변형(라이프스테이지·매체별 랜딩): URL ?product={slug}&stage={slug}
CREATE TABLE IF NOT EXISTS variants (
    id                 INT UNSIGNED  NOT NULL AUTO_INCREMENT PRIMARY KEY,
    product_id         INT UNSIGNED  NOT NULL,
    slug               VARCHAR(40)   NOT NULL,
    label              VARCHAR(100)  NOT NULL DEFAULT '',          -- 관리용 이름(예: 커뮤니티 매체·입문자)
    life_stage_id      VARCHAR(60)   NOT NULL DEFAULT '',          -- 측정 이벤트에 실리는 식별자
    hero_title         VARCHAR(200)  NOT NULL DEFAULT '',
    hero_subtitle      VARCHAR(300)  NOT NULL DEFAULT '',
    image_path         VARCHAR(255)  NOT NULL DEFAULT '',          -- PC·공통 이미지
    image_mobile_path  VARCHAR(255)  NOT NULL DEFAULT '',          -- 767px 이하 전용(선택)
    image_decorative   TINYINT(1)    NOT NULL DEFAULT 1,           -- 1 이면 빈 alt
    image_alt          VARCHAR(200)  NOT NULL DEFAULT '',
    image_title        VARCHAR(200)  NOT NULL DEFAULT '',          -- 이미지 title(마우스 오버 설명)
    key_summary        TEXT          NOT NULL,
    seo_title          VARCHAR(80)   NOT NULL DEFAULT '',          -- 검색 결과·브라우저 탭 제목(비우면 자동)
    seo_description    VARCHAR(200)  NOT NULL DEFAULT '',          -- 검색 결과 설명(비우면 서브카피)
    og_title           VARCHAR(80)   NOT NULL DEFAULT '',          -- SNS 공유 제목
    og_description     VARCHAR(200)  NOT NULL DEFAULT '',
    og_image_path      VARCHAR(255)  NOT NULL DEFAULT '',          -- SNS 공유 이미지(1200x630 권장)
    canonical_url      VARCHAR(500)  NOT NULL DEFAULT '',
    robots_index       TINYINT(1)    NOT NULL DEFAULT 0,           -- 0: 검색 노출 안 함(광고 랜딩 기본)
    faq_schema         TINYINT(1)    NOT NULL DEFAULT 1,           -- FAQ 구조화 데이터(AEO·GEO)
    schema_keywords    VARCHAR(300)  NOT NULL DEFAULT '',          -- 핵심 키워드(쉼표 구분)
    schema_speakable   TINYINT(1)    NOT NULL DEFAULT 1,           -- 핵심 요약·FAQ 낭독·인용 지정(SpeakableSpecification)
    schema_blocks      TEXT          NOT NULL DEFAULT ('[]'),      -- 추가형 스키마 [{type, data}] (app/schema_types.php)
    schema_custom      TEXT          NOT NULL DEFAULT (''),        -- 직접 작성한 JSON-LD(@graph 에 추가)
    ad_copies          TEXT          NOT NULL DEFAULT ('[]'),      -- 연결된 광고 문구 [{title, desc, channel}] (광고 ↔ 랜딩 일치도 점검)
    show_reviews       TINYINT(1)    NOT NULL DEFAULT 1,           -- 이 페이지에 가입 후기 표시
    notice_override    TINYINT(1)    NOT NULL DEFAULT 0,           -- 1 이면 아래 문구가 상품 문구를 대체
    notice_lines       TEXT          NOT NULL,
    notice_conditional TEXT          NOT NULL,
    notice_expandable  TEXT          NOT NULL,
    is_active          TINYINT(1)    NOT NULL DEFAULT 1,
    sort_order         INT           NOT NULL DEFAULT 0,
    created_at         DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at         DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_variant_slug (product_id, slug),
    CONSTRAINT fk_variant_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 관심 질문 플립카드(변형당 최대 3개)
CREATE TABLE IF NOT EXISTS variant_cards (
    id          INT UNSIGNED  NOT NULL AUTO_INCREMENT PRIMARY KEY,
    variant_id  INT UNSIGNED  NOT NULL,
    sort_order  INT           NOT NULL DEFAULT 0,
    question    VARCHAR(200)  NOT NULL,
    answer      TEXT          NOT NULL,
    conditions  VARCHAR(500)  NOT NULL DEFAULT '',                 -- 지급제한·조건(보장내용 글자의 80% 이상 크기로 표시)
    CONSTRAINT fk_card_variant FOREIGN KEY (variant_id) REFERENCES variants(id) ON DELETE CASCADE,
    KEY idx_card_variant (variant_id, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 자주 묻는 질문
CREATE TABLE IF NOT EXISTS variant_faqs (
    id          INT UNSIGNED  NOT NULL AUTO_INCREMENT PRIMARY KEY,
    variant_id  INT UNSIGNED  NOT NULL,
    sort_order  INT           NOT NULL DEFAULT 0,
    question    VARCHAR(200)  NOT NULL,
    answer      TEXT          NOT NULL,
    CONSTRAINT fk_faq_variant FOREIGN KEY (variant_id) REFERENCES variants(id) ON DELETE CASCADE,
    KEY idx_faq_variant (variant_id, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 가입 후기(상품 단위, 원문 그대로)
CREATE TABLE IF NOT EXISTS product_reviews (
    id          INT UNSIGNED  NOT NULL AUTO_INCREMENT PRIMARY KEY,
    product_id  INT UNSIGNED  NOT NULL,
    sort_order  INT           NOT NULL DEFAULT 0,
    body        VARCHAR(500)  NOT NULL,
    meta        VARCHAR(100)  NOT NULL DEFAULT '',                 -- 예: 40대 여성 · 2026.08
    CONSTRAINT fk_review_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    KEY idx_review_product (product_id, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 측정 이벤트(페이지뷰·CTA 클릭·카드·FAQ). 개인 식별 정보는 저장하지 않는다
CREATE TABLE IF NOT EXISTS events (
    id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    product_id    INT UNSIGNED    NOT NULL,
    variant_id    INT UNSIGNED    NOT NULL,
    event_name    VARCHAR(32)     NOT NULL,                        -- page_view, cta_click, card_open, faq_open
    placement     VARCHAR(40)     NOT NULL DEFAULT '',             -- top, card_01, floating ...
    utm_source    VARCHAR(100)    NOT NULL DEFAULT '',
    utm_medium    VARCHAR(100)    NOT NULL DEFAULT '',
    utm_campaign  VARCHAR(100)    NOT NULL DEFAULT '',
    utm_content   VARCHAR(100)    NOT NULL DEFAULT '',
    created_at    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_event_variant (variant_id, event_name, created_at),
    KEY idx_event_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 관리자 계정
CREATE TABLE IF NOT EXISTS admin_users (
    id             INT UNSIGNED  NOT NULL AUTO_INCREMENT PRIMARY KEY,
    username       VARCHAR(40)   NOT NULL UNIQUE,
    display_name   VARCHAR(60)   NOT NULL DEFAULT '',
    password_hash  VARCHAR(255)  NOT NULL,
    last_login_at  DATETIME      NULL,
    created_at     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 로그인 시도 제한(15분 5회)
CREATE TABLE IF NOT EXISTS login_attempts (
    attempt_key  VARCHAR(120)  NOT NULL PRIMARY KEY,
    fails        INT           NOT NULL DEFAULT 0,
    first_at     INT           NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
