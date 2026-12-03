<?php
// 초기 데이터 — 기획안(preview-standalone.html, 2026-11-18)의 내용을 그대로 DB 에 넣는다
// 실행: php database/seed.php   (이미 상품이 있으면 아무것도 하지 않음. 관리자 계정은 없을 때만 admin/admin1234 생성)

define('NO_SESSION', true);
require __DIR__ . '/../app/bootstrap.php';

$pdo = db();

if (!(int)$pdo->query('SELECT COUNT(*) FROM admin_users')->fetchColumn()) {
    $pdo->prepare('INSERT INTO admin_users (username, display_name, password_hash) VALUES (?, ?, ?)')
        ->execute(['admin', '관리자', password_hash('admin1234', PASSWORD_DEFAULT)]);
    echo "관리자 계정 생성: admin / admin1234 (로그인 후 계정 메뉴에서 바꾸세요)\n";
}

if ((int)$pdo->query('SELECT COUNT(*) FROM products')->fetchColumn()) {
    echo "상품이 이미 있어서 초기 데이터는 넣지 않았어요.\n";
    exit;
}

$pdo->beginTransaction();

// ---------- 공통 설정 ----------
save_settings([
    'brand_name'        => 'OO생명',
    'brand_logo_path'   => 'assets/seed/brand-logo.svg',
    'brand_logo_alt'    => 'OO생명 다이렉트',
    'header_layout'     => 'split',
    'cta_top'           => '보험료 1분 계산하기',
    'cta_card'          => "보험료\n확인하기",
    'cta_floating'      => '1분',
    'cta_floating_aria' => '보험료 1분 계산하기',
    'allowed_utm'       => 'utm_source,utm_medium,utm_campaign,utm_content,utm_term',
    'default_product'   => 'e-term',
    'deposit_logo_path' => 'assets/seed/deposit-protection.svg',
    'deposit_text'      => '※ 이 보험계약은 예금자보호법에 따라 해약환급금(또는 만기 시 보험금)에 기타지급금을 합한 금액이 1인당 "1억원까지"(본 보험회사의 여타 보호상품과 합산) 보호됩니다. 이와 별도로 본 보험회사 보호상품의 사고보험금을 합산한 금액이 1인당 "1억원까지" 보호됩니다. 다만, 보험계약자 및 보험료납부자가 법인인 보험계약의 경우에는 보호되지 않습니다.',
    'common_notice'     => implode("\n", [
        '※ 계약자는 OO생명으로부터 충분한 설명을 들을 권리가 있습니다.',
        '※ 보험계약 체결 전 상품설명서 및 약관을 반드시 확인하시기 바랍니다.',
        '※ 기존 계약 해지 후 신계약 체결 시 보험인수 거절, 보험료 인상 등 보장내용이 달라질 수 있습니다.',
    ]),
]);

function insert_row(string $table, array $row): int
{
    $cols = array_keys($row);
    db()->prepare("INSERT INTO {$table} (" . implode(', ', $cols) . ') VALUES (' . implode(', ', array_fill(0, count($cols), '?')) . ')')->execute(array_values($row));
    return (int)db()->lastInsertId();
}

function seed_product(array $p, array $reviews, array $variants, string $defaultSlug): void
{
    $pid = insert_row('products', $p + ['notice_conditional' => '', 'is_active' => 1]);
    replace_children('product_reviews', 'product_id', $pid, ['body', 'meta'], $reviews);
    foreach ($variants as $i => $v) {
        $cards = $v['cards']; $faqs = $v['faqs'];
        unset($v['cards'], $v['faqs']);
        $vid = insert_row('variants', $v + ['product_id' => $pid, 'sort_order' => $i, 'notice_lines' => '', 'notice_conditional' => '', 'notice_expandable' => '']);
        replace_children('variant_cards', 'variant_id', $vid, ['question', 'answer', 'conditions'], $cards);
        replace_children('variant_faqs', 'variant_id', $vid, ['question', 'answer'], $faqs);
        if ($v['slug'] === $defaultSlug) db()->prepare('UPDATE products SET default_variant_id = ? WHERE id = ?')->execute([$vid, $pid]);
    }
}

$placeholderVariant = fn(string $image) => [
    'slug' => 'default', 'label' => '기본(카피 미정)', 'life_stage_id' => '[추후 제공: 라이프스테이지 식별자]',
    'hero_title' => '[추후 제공: 맞춤형 핵심 카피]', 'hero_subtitle' => '[추후 제공: 광고 메시지 연계 서브카피]',
    'image_path' => $image, 'image_decorative' => 1, 'image_alt' => '',
    'key_summary' => '[추후 제공: 상품 핵심정보 1~2문장]',
    'cards' => [
        ['question' => '[추후 제공: 라이프스테이지 맞춤 관심 질문 1?]', 'answer' => '[추후 제공: 질문에 대한 보장내용 1]', 'conditions' => '[해당 시: 보장조건·특약·제외사항 등]'],
        ['question' => '[추후 제공: 라이프스테이지 맞춤 관심 질문 2?]', 'answer' => '[추후 제공: 질문에 대한 보장내용 2]', 'conditions' => '[해당 시: 보장조건·특약·제외사항 등]'],
    ],
    'faqs' => [
        ['question' => '[추후 제공: FAQ 질문 1]', 'answer' => '[추후 제공: 검증된 FAQ 답변 1]'],
        ['question' => '[추후 제공: FAQ 질문 2]', 'answer' => '[추후 제공: 검증된 FAQ 답변 2]'],
    ],
];

// ---------- e정기보험 무배당 ----------
seed_product(
    [
        'slug' => 'e-term', 'name' => 'e정기보험 무배당', 'theme_color' => '#AD5F8E', 'sort_order' => 1,
        'calculation_url' => 'https://direct.example.com/products/term-life',
        'reviews_as_of' => '2026.11.18', 'reviews_note_extra' => '',
        'notice_lines' => '※ 고의적 사고 및 2년 이내 자살 시 사망보험금 지급 제한됩니다.',
        'notice_expandable' => '[추후 제공: 펼치기 영역에 넣을 추가 유의문구]',
        'approval_number' => '', 'compliance_number' => '[준법감시인 확인필 CS 번호·유효기간 확인 필요]',
    ],
    [
        ['body' => '원하는대로 설계가 쉬워서 좋아요.', 'meta' => '50대 여성 · 2026.08'],
        ['body' => '가입절차가 간편하고 이해하기 쉽습니다.', 'meta' => '40대 남성 · 2026.08'],
        ['body' => '가입하기 편하고 안내도 쉬워요', 'meta' => '50대 여성 · 2026.05'],
        ['body' => '쉽게 가입할수 있어서 좋아요', 'meta' => '40대 여성 · 2026.05'],
        ['body' => '쉽고 편리해서 좋습니다.', 'meta' => '50대 남성 · 2026.07'],
        ['body' => 'OO생명 다이렉트가 참 잘 되어있어요. 앱 잘 만들어주셔서 감사합니다.', 'meta' => '30대 남성 · 2026.01'],
    ],
    [$placeholderVariant('assets/seed/object-term.svg')],
    'default'
);

// ---------- e암보험(비갱신형) 무배당 ----------
seed_product(
    [
        'slug' => 'e-cancer', 'name' => 'e암보험(비갱신형) 무배당', 'theme_color' => '#F15B47', 'sort_order' => 2,
        'calculation_url' => 'https://direct.example.com/products/cancer',
        'reviews_as_of' => '2026.11.18', 'reviews_note_extra' => '',
        'notice_lines' => "※ 가입 후 91일째부터 보장됩니다.\n※ 가입 후 2년 이내 보험금 지급사유 발생 시, 2년 이후 지급되는 보험금의 50%만 지급됩니다.",
        'notice_expandable' => '[추후 제공: 펼치기 영역에 넣을 추가 유의문구]',
        'approval_number' => '', 'compliance_number' => '[준법감시인 확인필 CS 번호·유효기간 확인 필요]',
    ],
    [
        ['body' => '통화하는건 원치않는데 다이렉트로 해서 좋아요', 'meta' => '40대 여성 · 2026.08'],
        ['body' => '간편하게 가입할수있어서 좋아요', 'meta' => '50대 여성 · 2026.07'],
        ['body' => '개인이 설계하기 쉽게 UI 구조가 심플해서 좋습니다', 'meta' => '40대 여성 · 2026.05'],
        ['body' => '가입 과정이 편하고 빨라서 너무 좋아요', 'meta' => '40대 남성 · 2026.05'],
        ['body' => '지인이 추천해줘서 가입했어요', 'meta' => '40대 남성 · 2026.07'],
        ['body' => '첫가입 무병장수 기원', 'meta' => '50대 남성 · 2026.05'],
    ],
    [
        [
            'slug' => 'cancer-1', 'label' => '암보험 1 · 커뮤니티 매체 · 입문자', 'life_stage_id' => 'cancer-1',
            'hero_title' => '첫 암보험, 뭐부터 알아봐야 할까요?',
            'hero_subtitle' => '암 진단자금부터 어려운 말 없이 차근차근 풀어드려요',
            'image_path' => 'assets/seed/object-cancer.svg', 'image_decorative' => 1, 'image_alt' => '',
            'key_summary' => 'OO생명 e암보험(비갱신형) 무배당은 암 진단자금을 보장하는 상품이에요',
            'cards' => [
                ['question' => '암 진단자금 보장이 무슨 의미예요?',
                 'answer' => '암 진단이 확정되면 약속한 금액을 한 번 받는 보장이에요. 암 보험에는 수술·치료·통원 보장도 있지만, 이 상품은 진단자금 위주로 보장해요',
                 'conditions' => '가입 91일째부터 보장·최초 1회·2년 미만 진단 시 50%·암 종류별 금액 상이'],
                ['question' => '보험은 처음인데 복잡하진 않을까요?',
                 'answer' => '가입할 때 주로 고르는 건 세 가지예요. 가입금액은 진단받았을 때 받는 금액의 기준이고, 보험기간은 보장받는 기간, 납입기간은 보험료를 내는 기간이에요',
                 'conditions' => '가입금액 1,000만~5,000만 원·보험기간·납입기간별로 가입나이가 달라요'],
                ['question' => '비갱신형은 무슨 뜻이에요?',
                 'answer' => '갱신은 일정 기간마다 계약을 이어가며 보험료를 다시 정하는 걸 말해요. 비갱신형은 갱신 없이 정해진 납입기간 동안 쭉 같은 보험료를 내는 방식이에요. 자세한 조건은 약관과 상품설명서를 확인해 주세요',
                 'conditions' => ''],
            ],
            'faqs' => [
                ['question' => '비흡연체 할인은 어떤 거예요?',
                 'answer' => "만 19세 이상이고 최근 1년간 담배를 사용하지 않았다면 표준체(일반 가입 기준)보다 낮은 보험료가 적용돼요. 청약할 때 '비흡연체 할인요건 충족여부 확인서'로 확인하고, 사실과 다르게 알리면 가입금액이 줄 수 있어요. 요약서 예시(가입금액 1,000만 원·100세 만기·20년납·월납)에서는 남자 50세가 약 10%, 여자는 1% 미만 낮아져요."],
                ['question' => 'e건강보험(암종합)과는 뭐가 달라요?',
                 'answer' => 'e건강보험(암종합)은 진단, 수술, 치료, 통원 보장 중 원하는 보장만 골라 가입할 수 있어요. e암보험은 암 진단자금을 보장하는 상품이에요.'],
                ['question' => '해약환급금 미지급형이 뭐예요?',
                 'answer' => '보험료를 내는 동안 해지하면 해약환급금이 없어요. 납입이 끝난 뒤 해지하면 표준형 해약환급금의 50%를 받아요. 단, 전기납은 해지 시 지급하지 않아요.'],
            ],
        ],
        $placeholderVariant('assets/seed/object-cancer.svg'),
    ],
    'cancer-1'
);

$pdo->commit();
echo "초기 데이터를 넣었어요: 상품 2개(e정기보험, e암보험), 변형 3개\n";
