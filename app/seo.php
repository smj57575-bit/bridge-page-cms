<?php
// 검색·공유·답변엔진(SEO·GEO·AEO)과 웹접근성
//   page_meta()   브릿지페이지 <head> 에 넣을 값 (제목·설명·canonical·OG·robots·JSON-LD)
//   page_checks() 관리자 '점검' 패널 — 항목별 통과/주의/필수 판정과 쉬운 설명

const SEO_TITLE_RANGE = [15, 60];    // 검색 결과에서 잘리지 않는 대략의 길이(한글 기준 보수적으로)
const SEO_DESC_RANGE  = [80, 110];   // 한글 기준 검색 결과에 잘리지 않는 길이

function site_origin(): string
{
    $set = settings()['site_url'];
    if (preg_match('#^https?://[^/\s]+$#i', rtrim($set, '/'))) return rtrim($set, '/');
    return (!empty($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
}

function absolute_url(string $path): string
{
    return $path === '' ? '' : (preg_match('#^https?://#', $path) ? $path : site_origin() . $path);
}

function clean(string $s): string
{
    return is_placeholder($s) ? '' : trim(preg_replace('/\s+/u', ' ', $s));
}

function page_meta(array $page): array
{
    ['settings' => $set, 'product' => $p, 'variant' => $v, 'faqs' => $faqs] = $page;

    $title = clean($v['seo_title']) ?: (clean($v['hero_title']) ? clean($v['hero_title']) . ' | ' : '') . $p['name'] . ' | ' . $set['brand_name'];
    $desc  = clean($v['seo_description']) ?: clean($v['hero_subtitle']) ?: clean($v['key_summary']);
    $url   = $v['canonical_url'] !== '' ? $v['canonical_url'] : site_origin() . public_url($p, $v);
    $image = absolute_url(asset_url($set['og_image_path']));

    $qa = array_values(array_filter($faqs, fn($f) => clean($f['question']) !== '' && clean($f['answer']) !== ''));
    $summary = clean($v['key_summary']);

    // 구조화 데이터: 답변엔진·생성형 검색이 "누가(회사) · 무엇을(상품) · 어떤 답(요약·FAQ)"을 정확히 인용하도록
    //   Organization ← WebSite ← WebPage → FinancialProduct, FAQPage 를 @id 로 서로 연결한다
    $orgId     = site_origin() . '/#org';
    $siteId    = site_origin() . '/#website';
    $productId = site_origin() . public_url($p) . '#product';   // 같은 상품의 모든 페이지가 같은 상품 개체를 가리키게
    $hasOrg     = $set['org_schema'] === '1';
    $hasSite    = $set['website_schema'] === '1';
    $hasProduct = !empty($p['schema_product']);
    $keywords   = implode(', ', array_filter(array_map('trim', explode(',', clean($v['schema_keywords'] ?? '')))));
    $speakable  = array_values(array_filter([$summary !== '' ? '#keySummary' : null, $qa ? '#faqList' : null]));

    $graph = [[
        '@type'        => 'WebPage',
        '@id'          => $url . '#webpage',
        'url'          => $url,
        'name'         => $title,
        'description'  => $desc,
        'inLanguage'   => 'ko-KR',
        'isPartOf'     => $hasSite ? ['@id' => $siteId] : null,
        'about'        => $hasProduct ? ['@id' => $productId] : ['@type' => 'Thing', 'name' => $p['name']],
        'abstract'     => $summary ?: null,
        'keywords'     => $keywords ?: null,
        'speakable'    => ($set['schema_speakable'] ?? '1') === '1' && $speakable ? ['@type' => 'SpeakableSpecification', 'cssSelector' => $speakable] : null,
        'primaryImageOfPage' => $image ? ['@type' => 'ImageObject', 'url' => $image] : null,
        'publisher'    => $hasOrg ? ['@id' => $orgId] : null,
        'dateModified' => date('c', strtotime($v['updated_at'] ?? 'now')),
    ]];
    if ($hasOrg) {
        $sameAs = array_values(array_filter(lines($set['org_same_as']), fn($u) => filter_var($u, FILTER_VALIDATE_URL)));
        $graph[] = [
            '@type'        => 'Organization',
            '@id'          => $orgId,
            'name'         => $set['brand_name'],
            'legalName'    => clean($set['org_legal_name']) ?: null,
            'url'          => $set['org_url'] ?: null,
            'logo'         => absolute_url(asset_url($set['brand_logo_path'])) ?: null,
            'sameAs'       => $sameAs ?: null,
            'contactPoint' => clean($set['org_phone']) !== '' ? ['@type' => 'ContactPoint', 'telephone' => clean($set['org_phone']), 'contactType' => 'customer service', 'areaServed' => 'KR', 'availableLanguage' => 'Korean'] : null,
        ];
    }
    if ($hasSite) {
        $graph[] = [
            '@type'      => 'WebSite',
            '@id'        => $siteId,
            'url'        => site_origin() . '/',
            'name'       => $set['og_site_name'] ?: $set['brand_name'],
            'inLanguage' => 'ko-KR',
            'publisher'  => $hasOrg ? ['@id' => $orgId] : null,
        ];
    }
    if ($hasProduct) {
        $graph[] = [
            '@type'       => 'FinancialProduct',
            '@id'         => $productId,
            'name'        => $p['name'],
            'description' => clean($p['schema_description'] ?? '') ?: ($summary ?: null),
            'category'    => clean($p['schema_category'] ?? '') ?: null,
            'url'         => site_origin() . public_url($p),   // 상품 대표 주소(기본 페이지) — 모든 페이지에서 같은 값
            'areaServed'  => 'KR',
            'provider'    => $hasOrg ? ['@id' => $orgId] : ['@type' => 'Organization', 'name' => $set['brand_name']],
        ];
    }
    if ($v['faq_schema'] && $qa) {
        $graph[] = [
            '@type'      => 'FAQPage',
            '@id'        => $url . '#faq',
            'mainEntity' => array_map(fn($f) => [
                '@type'          => 'Question',
                'name'           => clean($f['question']),
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => clean($f['answer'])],
            ], $qa),
        ];
    }
    // 이동 경로(BreadcrumbList) — 공통 설정에서 켜면 모든 페이지에 자동: 회사 › 상품 › 이 페이지
    if (($set['breadcrumb_schema'] ?? '1') === '1') {
        $crumbs = [
            [$set['brand_name'], $set['org_url'] ?: site_origin() . '/'],
            [$p['name'], site_origin() . public_url($p)],
            [clean($v['hero_title']) ?: $p['name'], $url],
        ];
        $graph[] = [
            '@type' => 'BreadcrumbList',
            '@id'   => $url . '#breadcrumb',
            'itemListElement' => array_map(fn($c, $k) => ['@type' => 'ListItem', 'position' => $k + 1, 'name' => $c[0], 'item' => $c[1]], $crumbs, array_keys($crumbs)),
        ];
    }
    $graph = array_map(fn($n) => array_filter($n, fn($x) => $x !== null && $x !== ''), $graph);
    // 관리자 '스키마 추가'로 넣은 유형(방법·용어·동영상·이벤트·기사)
    array_push($graph, ...schema_block_nodes(schema_blocks_decode($v['schema_blocks'] ?? '[]'), [
        'url' => $url, 'org_id' => $orgId, 'has_org' => $hasOrg, 'brand' => $set['brand_name'], 'image' => $image,
        'modified' => date('c', strtotime($v['updated_at'] ?? 'now')),
    ]));
    // 관리자가 직접 작성한 JSON-LD(검증 통과한 것만)를 뒤에 붙인다
    $custom = schema_custom_nodes($v['schema_custom'] ?? '', $customError);
    array_push($graph, ...$custom);

    return [
        'title'       => $title,
        'description' => $desc,
        'canonical'   => $url,
        'robots'      => $v['robots_index'] ? 'index, follow, max-image-preview:large' : 'noindex, nofollow',
        'og_title'    => clean($v['og_title']) ?: $title,
        'og_desc'     => clean($v['og_description']) ?: $desc,
        'og_image'    => $image,
        'site_name'   => $set['og_site_name'] ?: $set['brand_name'],
        'jsonld'      => ['@context' => 'https://schema.org', '@graph' => $graph],
        'faq_count'   => count($qa),
        'schema_types'  => array_map(fn($n) => is_array($n['@type']) ? implode('·', $n['@type']) : (string)$n['@type'], $graph),
        'custom_count'  => count($custom),
        'custom_error'  => $customError,
    ];
}

// 직접 작성한 JSON-LD 검사 → @graph 에 넣을 노드 목록
//   허용: 객체 하나 · 객체 배열 · {"@graph": [...]}  /  각 노드는 @type 필수  /  @context 는 떼고 공통 것을 쓴다
//   $error: 사람이 읽을 오류(없으면 null). 오류가 있으면 아무것도 내보내지 않는다(깨진 스키마는 전체를 무효로 만들 수 있어서)
const SCHEMA_CUSTOM_MAX = 20000;
const SCHEMA_AUTO_TYPES = ['WebPage', 'WebSite', 'Organization', 'FinancialProduct', 'FAQPage', 'BreadcrumbList'];

function schema_custom_nodes(string $json, ?string &$error = null): array
{
    $error = null;
    $json = trim($json);
    if ($json === '') return [];
    if (strlen($json) > SCHEMA_CUSTOM_MAX) { $error = '너무 길어요(' . number_format(SCHEMA_CUSTOM_MAX) . '바이트 이내).'; return []; }
    // <script> 태그째 붙여 넣은 경우 안쪽만
    if (preg_match('#<script[^>]*>(.*)</script>#is', $json, $m)) $json = trim($m[1]);
    try {
        $data = json_decode($json, true, 32, JSON_THROW_ON_ERROR);
    } catch (JsonException $e) {
        $error = 'JSON 형식이 올바르지 않아요. 따옴표·쉼표·괄호를 확인해 주세요. (' . $e->getMessage() . ')';
        return [];
    }
    if (!is_array($data)) { $error = '{ } 객체나 [ ] 배열로 작성해 주세요.'; return []; }
    $nodes = isset($data['@graph']) && is_array($data['@graph']) ? $data['@graph'] : (array_is_list($data) ? $data : [$data]);
    $out = [];
    foreach ($nodes as $i => $n) {
        if (!is_array($n) || array_is_list($n) || empty($n['@type'])) { $error = ($i + 1) . '번째 항목에 "@type" 이 없어요. 예: "@type": "DefinedTerm"'; return []; }
        unset($n['@context']);
        $out[] = $n;
    }
    return $out;
}

// ---------- 관리자 점검 ----------
// 반환: [['group'=>'콘텐츠|검색·공유|접근성', 'level'=>'ok|warn|error', 'title'=>..., 'detail'=>..., 'field'=>입력칸 id]]
function page_checks(array $page): array
{
    $v = $page['variant']; $p = $page['product']; $m = page_meta($page);
    $out = [];
    $add = function (string $group, string $level, string $title, string $detail, string $field = '') use (&$out) {
        $out[] = compact('group', 'level', 'title', 'detail', 'field');
    };

    // 공개 필수 — 공개 스위치·저장과 같은 기준(publish_issues). '필수'(빨강)는 이것뿐이다
    $pi = publish_issues($v, $p, count($page['faqs'] ?? []));
    if ($pi) foreach ($pi as [$msg, $to]) $add('공개 필수', 'error', $msg, '이 칸을 채워야 공개할 수 있어요.', $to);
    else $add('공개 필수', 'ok', '공개 필수 칸을 모두 채웠어요', '페이지 관리 목록에서 공개할 수 있어요.');

    // 콘텐츠 (확인 권장 — 실제 광고 집행 전에는 꼭 확인)
    $missing = count_placeholders($page);
    $missing
        ? $add('콘텐츠', 'warn', "아직 채우지 않은 칸이 {$missing}개 있어요", '[추후 제공] 처럼 대괄호로 남은 문구는 방문자에게 그대로 보여요. 미리보기에서 노랗게 표시돼요.')
        : $add('콘텐츠', 'ok', '모든 칸을 채웠어요', '');
    $comp = $p['compliance_number'];
    (trim($comp) === '' || is_placeholder($comp))
        ? $add('콘텐츠', 'warn', '준법감시인 확인필 번호가 비어 있어요', '광고 집행 전에는 꼭 넣어야 해요. 페이지 맨 아래에 표시되는 번호예요. 7번 ‘유의문구 · 준법 확인필’에서 입력하거나, 미리보기 맨 아래 번호를 누르세요.', 'f-compliance_number')
        : $add('콘텐츠', 'ok', '준법감시인 확인필 번호 있음', '');
    $page['cta']['href']
        ? $add('콘텐츠', 'ok', '계산 버튼이 실제 주소로 연결돼요', '')
        : $add('콘텐츠', 'warn', '계산 버튼 주소가 비어 있어요', '3번 ‘계산 버튼 · 질문 카드’에서 이동 주소를 넣어야 버튼이 동작해요.', 'f-calculation_url');
    count($page['cards'])
        ? $add('콘텐츠', 'ok', '질문 카드 ' . count($page['cards']) . '개', '')
        : $add('콘텐츠', 'warn', '질문 카드가 없어요', '카드가 있어야 방문자가 궁금한 점을 바로 확인할 수 있어요.', 'sec-cards');

    // 검색·공유
    $tl = mb_strlen($m['title']);
    [$tmin, $tmax] = SEO_TITLE_RANGE;
    $add('검색·공유', $tl > $tmax ? 'warn' : 'ok', "title {$tl}자", $tl > $tmax ? "검색 결과에서 뒤가 잘릴 수 있어요. {$tmax}자 이내를 권장해요." : ($v['seo_title'] === '' ? '비워 두면 핵심 카피 + 상품명으로 자동 생성돼요.' : ''), 'f-seo_title');
    $m['og_image']
        ? $add('검색·공유', 'ok', 'og:image 있음', '')
        : $add('검색·공유', 'warn', 'og:image가 없어요', '카카오톡·SNS로 공유할 때 이미지 없이 글자만 보여요. 공통 설정에서 1200×630 이미지를 넣어 주세요.');
    $m['faq_count']
        ? $add('검색·공유', $v['faq_schema'] ? 'ok' : 'warn', $v['faq_schema'] ? "JSON-LD FAQPage: 질문 {$m['faq_count']}개" : 'JSON-LD FAQPage가 꺼져 있어요', $v['faq_schema'] ? '질문·답변이 구조화 데이터(FAQPage)로 함께 나가요. 답변엔진(AEO)·생성형 검색(GEO)이 인용하기 쉬워져요.' : '켜면 AI 검색·답변에 인용될 가능성이 높아져요.', 'f-faq_schema')
        : null;   // FAQ 없음은 '공개 필수'에서 안내
    $add('검색·공유', $v['robots_index'] ? 'ok' : 'warn', $v['robots_index'] ? 'meta robots: index(검색 노출)' : 'meta robots: noindex(검색 제외)', $v['robots_index'] ? '구글·네이버 검색·AI 답변에 노출될 수 있어요. 심의 받은 문구만 올라가 있는지 확인하세요.' : '검색엔진·AI가 수집하지 않고, SEO 점수 도구에서도 감점돼요. 광고 전용·테스트 페이지가 아니라면 켜세요.', 'f-robots_index');

    // 검색·AI 내용 점검 — 자동·직접 입력한 검색용 글이 실제 화면 내용과 맞는지 (AI는 화면과 다른 말을 신뢰하지 않음)
    $visible = implode(' ', array_merge(
        [$p['name'], $v['hero_title'], $v['hero_subtitle'], $v['key_summary']],
        array_merge(...array_map(fn($c) => [$c['question'], $c['answer'], $c['conditions'] ?? ''], $page['cards'] ?: [[ 'question' => '', 'answer' => '' ]])),
        array_merge(...array_map(fn($f) => [$f['question'], $f['answer']], $page['faqs'] ?: [[ 'question' => '', 'answer' => '' ]]))
    ));
    $norm  = fn($t) => mb_strtolower(preg_replace('/\s+/u', '', clean($t)));
    $vis   = $norm($visible);
    $base  = trim(preg_replace('/\(.*?\)|무배당|유배당/u', '', $p['name']));
    $kws   = array_values(array_filter(array_map('trim', explode(',', clean($v['schema_keywords'] ?? '')))));
    $miss  = array_values(array_filter($kws, fn($k) => !str_contains($vis, $norm($k))));
    if ($kws) {
        $miss
            ? $add('검색·AI 내용', 'warn', '본문에 없는 키워드: ' . implode(', ', $miss), '키워드는 화면에 실제로 나오는 말이어야 효과가 있어요. 본문에 넣거나 키워드에서 빼 주세요.', 'f-schema_keywords')
            : $add('검색·AI 내용', 'ok', '키워드가 모두 본문에 있어요', '');
    }
    $desc = clean($v['seo_description']);
    if ($desc !== '' && $base !== '') {
        str_contains($norm($desc), $norm($base))
            ? $add('검색·AI 내용', 'ok', '검색 결과 설명에 상품명이 있어요', '')
            : $add('검색·AI 내용', 'warn', '검색 결과 설명에 상품명이 없어요', '“' . $base . '”을 넣으면 검색엔진·AI가 어느 상품 설명인지 정확히 연결해요.', 'f-seo_description');
    }
    $sum = clean($v['key_summary']);
    if ($sum !== '' && !is_placeholder($v['key_summary']) && $base !== '' && !str_contains($norm($sum), $norm($base))) {
        $add('검색·AI 내용', 'warn', '핵심 정보 요약에 상품명이 없어요', 'AI는 이 문장을 그대로 인용해요. “' . $base . '은 ~이에요”처럼 상품명으로 시작하면 정확히 인용돼요.', 'f-key_summary');
    }
    $pdesc = clean($p['schema_description'] ?? '');
    if ($pdesc !== '' && $sum !== '' && similar_text($norm($pdesc), $norm($sum)) < min(mb_strlen($norm($sum)), 10)) {
        $add('검색·AI 내용', 'warn', '상품 설명이 핵심 정보 요약과 많이 달라요', '같은 상품을 다르게 설명하면 AI가 어느 쪽을 믿을지 헷갈려요. 같은 사실을 담아 주세요.', 'f-schema_description');
    }

    // 광고 연결 — 연결된 광고 문구가 랜딩 첫 화면과 이어지는지 (광고 품질·이탈)
    foreach (ad_match($page) as $am) {
        $name = ($am['ad']['channel'] !== '' ? $am['ad']['channel'] . ' · ' : '') . '“' . mb_strimwidth($am['ad']['title'] ?: $am['ad']['desc'], 0, 28, '…') . '”';
        $bits = [];
        if ($am['top'])             $bits[] = '첫 화면에 있음: ' . implode(', ', $am['top']);
        if ($am['below'])           $bits[] = '아래쪽에만 있음: ' . implode(', ', $am['below']) . ' → 제목·카드로 올리면 좋아요';
        if ($am['promise_missing']) $bits[] = '광고가 약속했는데 랜딩에 없음: ' . implode(', ', $am['promise_missing']) . ' (가장 큰 감점)';
        $other = array_diff($am['missing'], $am['promise_missing']);
        if ($other)                $bits[] = '랜딩에 없음: ' . implode(', ', $other);
        $add('광고 연결', $am['score'] >= 70 ? 'ok' : 'warn', $name . ' 일치도 ' . $am['score'] . '점', implode(' · ', $bits), 'sec-ads');
    }

    // 구조화 데이터(JSON-LD)
    $set = $page['settings'];
    if ($m['custom_error']) {
        $add('구조화 데이터', 'warn', '직접 작성한 JSON-LD에 오류가 있어요', $m['custom_error'] . ' 오류가 있는 동안 직접 작성분은 내보내지 않아요.', 'f-schema_custom');
    }
    $types = array_unique($m['schema_types']);
    $add('구조화 데이터', 'ok', 'JSON-LD ' . count($m['schema_types']) . '개: ' . implode(' · ', $types),
        $v['robots_index'] ? '' : '지금은 noindex라 검색엔진·AI 크롤러가 이 페이지를 수집하지 않아요. 검색·AI 답변 노출을 원하는 대표 페이지만 index를 켜세요.', 'sec-schema');
    $customTypes = array_slice($m['schema_types'], count($m['schema_types']) - $m['custom_count']);
    if ($dup = array_intersect($customTypes, SCHEMA_AUTO_TYPES)) {
        $add('구조화 데이터', 'warn', '자동 생성되는 유형을 직접 또 작성했어요: ' . implode(', ', array_unique($dup)), '같은 유형이 두 번 나가면 검색엔진이 어느 쪽을 믿을지 헷갈려요. 위 입력칸을 고치면 자동으로 반영되니 직접 작성분에서는 빼 주세요.', 'f-schema_custom');
    }
    if (array_intersect($customTypes, ['Review', 'AggregateRating']) || preg_match('/"(Review|AggregateRating)"/', $v['schema_custom'] ?? '')) {
        $add('구조화 데이터', 'warn', '후기·별점(Review·AggregateRating) 스키마가 있어요', '자사 페이지의 자체 후기 별점은 구글 리치 결과 대상이 아니고, 보험 광고 심의에서도 문제될 수 있어요. 빼는 걸 권장해요.', 'f-schema_custom');
    }
    foreach (schema_blocks_decode($v['schema_blocks'] ?? '[]') as $b) {
        if ($b['type'] === 'Event' && $b['data']['endDate'] !== '' && $b['data']['endDate'] < date('Y-m-d')) {
            $add('구조화 데이터', 'warn', '끝난 이벤트 스키마가 남아 있어요: ' . $b['data']['name'], '종료일(' . $b['data']['endDate'] . ')이 지났어요. AI가 끝난 이벤트를 진행 중으로 안내할 수 있으니 지워 주세요.', 'sec-schema');
        }
    }
    $set['org_schema'] === '1' && trim($set['org_same_as']) === ''
        && $add('구조화 데이터', 'warn', '공식 채널(sameAs)이 비어 있어요', '공통 설정 › 메타 태그에서 OO생명 공식 블로그·유튜브 등을 넣으면 네이버(연관 채널)·AI가 같은 회사로 연결해요.');

    // 접근성
    $add('접근성', 'ok', '유의문구 13px · 짙은 회색 고정', '심의 기준(작은 글씨·흐린 색 반려)에 맞춰 디자인에서 고정돼 있어요.');
    $condOk = !array_filter($page['cards'], fn($c) => mb_strlen($c['answer']) > 160);
    $add('접근성', $condOk ? 'ok' : 'warn', $condOk ? '카드 답변 길이 적당' : '카드 답변이 길어요', $condOk ? '' : '160자를 넘는 답변은 모바일 카드에서 읽기 어려워요. FAQ로 옮기는 걸 권장해요.', 'sec-cards');

    return $out;
}

// 점검 결과 요약: 점수(0~100)와 단계
function checks_summary(array $checks): array
{
    $total = count($checks);
    $ok    = count(array_filter($checks, fn($c) => $c['level'] === 'ok'));
    $err   = count(array_filter($checks, fn($c) => $c['level'] === 'error'));
    $warn  = $total - $ok - $err;
    $score = $total ? (int)round(($ok + $warn * 0.5) / $total * 100) : 0;
    return ['score' => $score, 'ok' => $ok, 'warn' => $warn, 'error' => $err,
            'label' => $err ? "필수 {$err}개 남음" : ($warn ? "공개 가능 · 확인 권장 {$warn}" : '게시 준비 완료'),
            'tone'  => $err ? 'error' : 'ok'];
}

// ---------- 공개 조건 ----------
// 저장은 언제든 되고(비공개), 이 목록이 비어 있어야 공개할 수 있다. 편집 화면·목록 공개 스위치가 함께 쓴다
// 돌려주는 값: [['메시지', '입력칸 id'], ...]
function publish_issues(array $v, array $p, int $faqCount): array
{
    $out = [];
    if (clean($v['hero_title'] ?? '') === '') $out[] = ['첫 화면 제목', 'f-hero_title'];
    if (($v['image_path'] ?? '') !== '' || ($v['image_mobile_path'] ?? '') !== '') {
        if (clean($v['image_alt'] ?? '') === '' || is_placeholder($v['image_alt'] ?? '')) $out[] = ['메인 이미지 설명', 'f-image_alt'];
    }
    if (clean($v['key_summary'] ?? '') === '') $out[] = ['핵심 정보 요약', 'f-key_summary'];
    if ($faqCount < 1) $out[] = ['자주 묻는 질문 1개 이상', 'sec-faq'];
    $dl = mb_strlen($v['seo_description'] ?? '');
    if ($dl < SEO_DESC_RANGE[0] || $dl > SEO_DESC_RANGE[1]) $out[] = ['검색 결과 설명 ' . SEO_DESC_RANGE[0] . '~' . SEO_DESC_RANGE[1] . '자 · 지금 ' . $dl . '자', 'f-seo_description'];
    if (!array_filter(array_map('trim', explode(',', $v['schema_keywords'] ?? '')))) $out[] = ['핵심 키워드', 'f-schema_keywords'];
    if (!empty($p['schema_product']) && clean($p['schema_category'] ?? '') === '') $out[] = ['보험 종류', 'f-schema_category'];
    return $out;
}

function publish_issues_text(array $issues): string
{
    return implode(' · ', array_map(fn($i) => $i[0], $issues));
}

// ---------- 광고 문구 ↔ 랜딩 일치도 (1차, 규칙 기반) ----------
// 광고에서 본 말이 랜딩의 "먼저 보이는 곳"에 있을수록 점수가 높다. 광고가 약속한 것(1분 계산 등)이 없으면 크게 감점
const AD_COPIES_MAX = 5;
const AD_STOPWORDS = ['지금', '바로', '쉽게', '알아보세요', '확인하세요', '하세요', '보세요', '드려요', '드립니다', '있어요', '없이', '위한', '위해', '그리고', '함께', '모든', '정말', '더욱', '부터', '까지', '에서', '으로', '하고', '이런', '어떤', '당신', '고객님', '다른', '같은', '좋은', '새로운', '모두', '누구나', '이제'];
const AD_PROMISE_WORDS = ['계산', '무료', '할인', '그대로', '비갱신', '보장', '환급', '1분', '간편', '즉시', '평생', '만기'];

function ad_copies_decode(?string $json): array
{
    $list = json_decode((string)$json, true);
    if (!is_array($list)) return [];
    return array_values(array_filter(array_map(fn($a) => is_array($a) ? [
        'title'   => trim((string)($a['title'] ?? '')),
        'desc'    => trim((string)($a['desc'] ?? '')),
        'channel' => trim((string)($a['channel'] ?? '')),
    ] : null, $list), fn($a) => $a && ($a['title'] !== '' || $a['desc'] !== '')));
}

// 광고 문구 → 핵심어 (조사·어미를 떼고, 흔한 말 제외)
function ad_tokens(string $text): array
{
    $out = [];
    foreach (preg_split('/[^0-9A-Za-z가-힣]+/u', $text) as $w) {
        if (preg_match('/(요|까|죠|니다|세요|하면|으면)$/u', $w) && !preg_match('/^[0-9]/u', $w)) continue;   // 서술어(알아보세요, 신청하면)는 제외
        $stem = preg_replace('/(이에요|예요|에서|으로|부터|까지|이랑|랑|과|와|은|는|이|가|을|를|도|의|에|로|만)$/u', '', $w);
        if (mb_strlen($stem) < 2) $stem = $w;
        if (mb_strlen($stem) < 2 || in_array($stem, AD_STOPWORDS, true) || in_array($w, AD_STOPWORDS, true)) continue;
        $out[$stem] ??= $w;   // 비교는 조사를 뗀 말, 보여 줄 때는 광고에 쓴 말
    }
    return $out;   // [비교용 => 표시용]
}

// $page(load_page 결과) → 광고마다 [ad, score(0~100), top[], below[], missing[], promise_missing[]]
function ad_match(array $page): array
{
    $v = $page['variant']; $p = $page['product'];
    $norm = fn($t) => mb_strtolower(preg_replace('/\s+/u', '', clean((string)$t)));
    $join = fn(array $xs) => $norm(implode(' ', $xs));
    // 랜딩에서 보이는 순서대로 구역과 가중치 (첫 화면일수록 높음)
    $zones = [
        ['첫 화면 제목', 1.0, $join([$v['hero_title']])],
        ['첫 화면',      0.9, $join([$p['name'], $v['hero_subtitle'], $page['cta']['top'] ?? ''])],
        ['질문 카드',    0.8, $join(array_merge(...array_map(fn($c) => [$c['question'], $c['answer'], $c['conditions'] ?? '', $page['cta']['card'] ?? ''], $page['cards'] ?: [['question' => '', 'answer' => '']])))],
        ['핵심 요약',    0.4, $join([$v['key_summary']])],
        ['FAQ',          0.3, $join(array_merge(...array_map(fn($f) => [$f['question'], $f['answer']], $page['faqs'] ?: [['question' => '', 'answer' => '']])))],
    ];
    $out = [];
    foreach (ad_copies_decode($v['ad_copies'] ?? '[]') as $ad) {
        $tokens = ad_tokens($ad['title'] . ' ' . $ad['desc']);
        if (!$tokens) continue;
        $sum = 0; $top = $below = $missing = $promiseMissing = [];
        foreach ($tokens as $t => $shown) {
            $k = $norm($t); $hit = null;
            foreach ($zones as $z) if (str_contains($z[2], $k)) { $hit = $z; break; }
            if ($hit) { $sum += $hit[1]; $hit[1] >= 0.8 ? $top[] = $shown : $below[] = $shown . '(' . $hit[0] . ')'; }
            else {
                $missing[] = $shown;
                foreach (AD_PROMISE_WORDS as $pw) if (str_contains($k, $norm($pw))) { $promiseMissing[] = $shown; break; }
            }
        }
        $score = (int)round($sum / count($tokens) * 100) - 10 * count($promiseMissing);   // 약속을 안 지키면 개당 10점 감점
        $out[] = ['ad' => $ad, 'score' => max(0, min(100, $score)), 'top' => $top, 'below' => $below, 'missing' => $missing, 'promise_missing' => $promiseMissing];
    }
    return $out;
}
