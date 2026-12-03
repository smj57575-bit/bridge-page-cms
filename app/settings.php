<?php
// 공통 설정·공통 유의문구 — settings 테이블(key/value)
// 관리자 > 공통 설정 화면이 이 목록으로 입력칸을 그리고, 브릿지페이지가 같은 값을 읽는다

const SETTING_DEFAULTS = [
    'brand_name'         => 'OO생명',
    'brand_logo_path'    => 'assets/seed/brand-logo.svg',
    'brand_logo_alt'     => 'OO생명 다이렉트',
    'header_layout'      => 'split',              // split: CI·상품명 좌우 분리(심의 의견) | inline: 'OO생명 | 상품명'
    'cta_top'            => '보험료 1분 계산하기',
    'cta_card'           => "보험료\n확인하기",
    'cta_floating'       => '1분',
    'cta_floating_aria'  => '보험료 1분 계산하기',
    'allowed_utm'        => 'utm_source,utm_medium,utm_campaign,utm_content,utm_term',
    'default_product'    => '',
    'gtm_id'             => '',                   // GTM-XXXXXXX 형식이면 태그 관리자 스니펫 삽입
    'deposit_text'       => '',
    'deposit_logo_path'  => 'assets/seed/deposit-protection.svg',
    'deposit_logo_alt'   => '예금보험공사 보호금융상품 1인당 최고 1억원',
    'common_notice'      => '',
    // 검색·공유(SEO·GEO·AEO)
    'site_url'           => '',                   // https://도메인 — canonical·공유 주소의 기준. 비우면 접속 주소
    'og_site_name'       => 'OO생명 다이렉트',
    'og_image_path'      => '',                   // 모든 페이지 공통 공유 이미지 (공통 설정에서만 수정)
    'org_schema'         => '1',                  // 1: 기업 정보 구조화 데이터(Organization) 출력
    'org_url'            => 'https://www.example.com',
    'org_legal_name'     => 'OO생명보험주식회사',   // Organization legalName
    'org_same_as'        => '',                   // 공식 채널 주소(한 줄에 하나) — AI·검색엔진이 같은 회사로 연결(네이버 '연관 채널')
    'org_phone'          => '',                   // 고객센터 번호 → contactPoint
    'website_schema'     => '1',                  // 1: WebSite 구조화 데이터 출력
    'breadcrumb_schema'  => '1',                  // 1: 이동 경로(BreadcrumbList) 모든 페이지에 자동 출력
    'schema_speakable'   => '1',                  // 1: 핵심 요약·FAQ 를 AI 인용 영역(speakable)으로 지정
];

function settings(): array
{
    static $cache = null;
    if ($cache !== null) return $cache;
    $rows  = db()->query('SELECT setting_key, setting_value FROM settings')->fetchAll(PDO::FETCH_KEY_PAIR);
    return $cache = array_merge(SETTING_DEFAULTS, array_intersect_key($rows, SETTING_DEFAULTS));
}

function save_settings(array $values): void
{
    $stmt = db()->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
    foreach (array_intersect_key($values, SETTING_DEFAULTS) as $k => $v) {
        $stmt->execute([$k, (string)$v]);
    }
}
