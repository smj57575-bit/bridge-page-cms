<?php
// 추가형 구조화 데이터(JSON-LD) — 관리자 '스키마 추가'에서 유형을 골라 칸만 채우면 schema.org 형식으로 바꿔 내보낸다
// 이동 경로(BreadcrumbList)는 모든 페이지에 같은 규칙이라 공통 설정에서 자동으로 만든다(seo.php)
//   SCHEMA_BLOCK_TYPES        유형 목록과 입력칸 정의 (여기에 항목을 추가하면 관리자 화면·출력·검사가 함께 늘어난다)
//   schema_blocks_from_post() 관리자 입력 → 저장용 배열 + 오류
//   schema_block_nodes()      저장된 배열 → @graph 노드
//
// 입력칸 정의: key => [종류, 라벨, 옵션]
//   종류: text · textarea · url · date · list(반복: 옵션 'fields' => [sub => [라벨, input|textarea, 최대글자, 도움말]], 'max' => 개수)
//   옵션: required, max, help, placeholder

const SCHEMA_BLOCK_TYPES = [
    'HowTo' => [
        'label' => '방법·절차',
        'desc'  => '가입 방법, 보험금 청구 순서처럼 단계가 있는 내용. AI가 “어떻게 가입해요?”에 단계별로 답할 때 인용해요. (구글은 2023년부터 이 유형의 검색 결과 꾸밈은 중단했어요)',
        'fields' => [
            'name'        => ['text', '제목', ['required' => true, 'max' => 100, 'placeholder' => '예: e암보험 온라인 가입 방법']],
            'description' => ['textarea', '한 줄 설명', ['max' => 300]],
            'steps'       => ['list', '단계', ['max' => 10, 'fields' => [
                'name' => ['단계 이름', 'input', 100, '예: 보험료 계산하기'],
                'text' => ['설명', 'textarea', 500, ''],
            ]]],
        ],
    ],
    'DefinedTermSet' => [
        'label' => '용어 정의',
        'desc'  => '면책기간·비갱신형 같은 보험 용어 풀이. “면책기간이 뭐예요?” 같은 질문에 AI가 정의를 그대로 인용하기 좋아요.',
        'fields' => [
            'name'  => ['text', '용어집 이름', ['required' => true, 'max' => 100, 'placeholder' => '예: e암보험 주요 용어']],
            'terms' => ['list', '용어', ['max' => 20, 'fields' => [
                'name'        => ['용어', 'input', 60, ''],
                'description' => ['풀이 (상품요약서 기준)', 'textarea', 500, ''],
            ]]],
        ],
    ],
    'VideoObject' => [
        'label' => '동영상',
        'desc'  => '페이지에 상품 설명 영상이 있을 때. 구글 동영상 검색·AI 답변에 영상이 함께 소개될 수 있어요.',
        'fields' => [
            'name'         => ['text', '영상 제목', ['required' => true, 'max' => 100]],
            'description'  => ['textarea', '영상 설명', ['required' => true, 'max' => 500]],
            'thumbnailUrl' => ['url', '썸네일 이미지 주소', ['required' => true, 'placeholder' => 'https://']],
            'uploadDate'   => ['date', '게시일', ['required' => true]],
            'embedUrl'     => ['url', '영상 주소 (유튜브 등)', ['placeholder' => 'https://www.youtube.com/embed/…']],
        ],
    ],
    'Event' => [
        'label' => '이벤트·캠페인',
        'desc'  => '기간이 있는 온라인 이벤트. 시작·종료일이 함께 나가서 AI가 “지금 진행 중인 이벤트”를 정확히 안내해요. 끝나면 지워 주세요.',
        'fields' => [
            'name'        => ['text', '이벤트 이름', ['required' => true, 'max' => 100]],
            'description' => ['textarea', '설명', ['max' => 500]],
            'startDate'   => ['date', '시작일', ['required' => true]],
            'endDate'     => ['date', '종료일', ['required' => true]],
            'url'         => ['url', '이벤트 안내 주소', ['help' => '비우면 이 페이지 주소']],
        ],
    ],
    'Article' => [
        'label' => '기사·칼럼',
        'desc'  => '페이지가 정보 글(칼럼·가이드) 성격일 때. 작성일·수정일·작성자가 나가서 AI가 믿을 만한 최신 정보인지 판단하는 데 써요.',
        'fields' => [
            'headline'      => ['text', '제목', ['required' => true, 'max' => 110, 'help' => '비우지 말고 첫 화면 제목과 같게 쓰는 걸 권장해요.']],
            'description'   => ['textarea', '요약', ['max' => 300]],
            'datePublished' => ['date', '작성일', ['required' => true]],
            'author'        => ['text', '작성자', ['max' => 60, 'help' => '비우면 브랜드명(OO생명)']],
            'image'         => ['url', '대표 이미지 주소', ['help' => '비우면 공유 이미지']],
        ],
    ],
];

const SCHEMA_BLOCKS_MAX = 10;

function schema_valid_url(string $u): bool
{
    return (bool)preg_match('#^https?://#i', $u) && filter_var($u, FILTER_VALIDATE_URL) !== false;
}

// 관리자 입력(schema_blocks[아무키][필드]…) → [['type'=>..., 'data'=>[...]], ...]
function schema_blocks_from_post(array &$errors): array
{
    $src = $_POST['schema_blocks'] ?? [];
    if (!is_array($src)) return [];
    $out = [];
    foreach ($src as $b) {
        if (!is_array($b) || !isset(SCHEMA_BLOCK_TYPES[$b['type'] ?? ''])) continue;
        $type = $b['type'];
        $def  = SCHEMA_BLOCK_TYPES[$type];
        $name = $def['label'] . '(' . $type . ')';
        $data = [];
        foreach ($def['fields'] as $key => [$kind, $label, $o]) {
            if ($kind === 'list') {
                $cols = array_keys($o['fields']);
                $raw  = is_array($b[$key] ?? null) ? $b[$key] : [];
                $n    = is_array($raw[$cols[0]] ?? null) ? count($raw[$cols[0]]) : 0;
                $rows = [];
                for ($i = 0; $i < $n; $i++) {
                    $row = [];
                    foreach ($o['fields'] as $c => [, , $len]) $row[$c] = mb_substr(trim((string)($raw[$c][$i] ?? '')), 0, $len);
                    if (implode('', $row) === '') continue;
                    if ($row[$cols[0]] === '') $errors[] = "{$name}: {$label} " . ($i + 1) . "번째의 ‘{$o['fields'][$cols[0]][0]}’을 입력해 주세요.";
                    foreach ($row as $c => $v) if ($c === 'url' && $v !== '' && !schema_valid_url($v)) $errors[] = "{$name}: 주소는 https:// 로 시작해야 해요. ({$v})";
                    $rows[] = $row;
                }
                if (!$rows) $errors[] = "{$name}: {$label}을 하나 이상 입력해 주세요.";
                if (count($rows) > ($o['max'] ?? 20)) $errors[] = "{$name}: {$label}은 {$o['max']}개까지예요.";
                $data[$key] = $rows;
                continue;
            }
            $v = trim((string)($b[$key] ?? ''));
            if ($kind !== 'textarea') $v = preg_replace('/\s+/u', ' ', $v);
            if (isset($o['max'])) $v = mb_substr($v, 0, $o['max']);
            if ($v === '' && !empty($o['required'])) $errors[] = "{$name}: ‘{$label}’을 입력해 주세요.";
            if ($v !== '' && $kind === 'url' && !schema_valid_url($v)) $errors[] = "{$name}: ‘{$label}’은 https:// 로 시작하는 주소여야 해요.";
            if ($v !== '' && $kind === 'date' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) $errors[] = "{$name}: ‘{$label}’ 날짜 형식을 확인해 주세요.";
            $data[$key] = $v;
        }
        if ($type === 'Event' && $data['startDate'] !== '' && $data['endDate'] !== '' && $data['endDate'] < $data['startDate']) $errors[] = "{$name}: 종료일이 시작일보다 빨라요.";
        $out[] = ['type' => $type, 'data' => $data];
    }
    if (count($out) > SCHEMA_BLOCKS_MAX) $errors[] = '추가 스키마는 ' . SCHEMA_BLOCKS_MAX . '개까지 넣을 수 있어요.';
    return $out;
}

function schema_blocks_decode(?string $json): array
{
    $list = json_decode((string)$json, true);
    return is_array($list) ? array_values(array_filter($list, fn($b) => is_array($b) && isset(SCHEMA_BLOCK_TYPES[$b['type'] ?? '']))) : [];
}

// 저장된 블록 → JSON-LD 노드. $ctx: url(페이지 주소) · org_id · has_org · brand · image
function schema_block_nodes(array $blocks, array $ctx): array
{
    $org = $ctx['has_org'] ? ['@id' => $ctx['org_id']] : ['@type' => 'Organization', 'name' => $ctx['brand']];
    $nodes = [];
    foreach ($blocks as $i => ['type' => $type, 'data' => $d]) {
        $id = $ctx['url'] . '#' . strtolower($type) . '-' . ($i + 1);
        $n = match ($type) {
            'HowTo' => [
                'name' => $d['name'], 'description' => $d['description'],
                'step' => array_map(fn($r, $k) => array_filter(['@type' => 'HowToStep', 'position' => $k + 1, 'name' => $r['name'], 'text' => $r['text'] ?: $r['name']]), $d['steps'], array_keys($d['steps'])),
            ],
            'DefinedTermSet' => [
                'name' => $d['name'],
                'hasDefinedTerm' => array_map(fn($r) => array_filter(['@type' => 'DefinedTerm', 'name' => $r['name'], 'description' => $r['description']]), $d['terms']),
            ],
            'VideoObject' => [
                'name' => $d['name'], 'description' => $d['description'], 'thumbnailUrl' => $d['thumbnailUrl'],
                'uploadDate' => $d['uploadDate'], 'embedUrl' => $d['embedUrl'],
            ],
            'Event' => [
                'name' => $d['name'], 'description' => $d['description'],
                'startDate' => $d['startDate'], 'endDate' => $d['endDate'],
                'eventStatus' => 'https://schema.org/EventScheduled',
                'eventAttendanceMode' => 'https://schema.org/OnlineEventAttendanceMode',
                'location' => ['@type' => 'VirtualLocation', 'url' => $d['url'] ?: $ctx['url']],
                'organizer' => $org, 'url' => $d['url'] ?: $ctx['url'],
            ],
            'Article' => [
                'headline' => $d['headline'], 'description' => $d['description'],
                'datePublished' => $d['datePublished'], 'dateModified' => $ctx['modified'],
                'author' => ['@type' => 'Organization', 'name' => $d['author'] ?: $ctx['brand']],
                'publisher' => $org, 'image' => $d['image'] ?: ($ctx['image'] ?: null),
                'mainEntityOfPage' => ['@id' => $ctx['url'] . '#webpage'],
            ],
        };
        $nodes[] = ['@type' => $type, '@id' => $id] + array_filter($n, fn($x) => $x !== null && $x !== '' && $x !== []);
    }
    return $nodes;
}
