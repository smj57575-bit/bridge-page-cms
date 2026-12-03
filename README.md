# 브릿지페이지 CMS

배너 광고와 연결되는 랜딩 페이지(브릿지페이지)를 **마케터가 관리자 화면에서 직접 만들고 고치는** 서비스예요.
실서비스용 **PHP + MySQL 버전**과, 서버 없이 브라우저에서 바로 볼 수 있는 **React 데모(`web/`)**가 함께 들어 있어요.

> 포트폴리오용 저장소예요. 실제 프로젝트의 브랜드명·로고·상품 코드는 **‘OO생명’ 예시**로 바꿨고,
> 로고와 예금자보호 마크는 자리표시 이미지예요. 실제 운영 데이터는 들어 있지 않아요.

## 🔗 라이브 데모

**https://smj57575-bit.github.io/bridge-page-cms/** · 관리자: [`/admin`](https://smj57575-bit.github.io/bridge-page-cms/admin) (데모 계정 `admin` / `admin1234`)

데모 데이터는 서버 대신 **이 브라우저의 localStorage**에 저장돼요. 관리자 왼쪽 아래 ‘데모 데이터 초기화’를 누르면 처음 상태로 돌아가요.

## 주요 기능

**랜딩(브릿지페이지)**
- 상품·페이지별 주소 `/?product=e-cancer&stage=cancer-1`
- 구성: 첫 화면(제목·부제·이미지), 계산 버튼 4곳, 뒤집히는 질문 카드(최대 3), 핵심 정보 요약, 가입 후기(자동으로 흐름, 멈춤 버튼 있음), FAQ, 필수 유의사항·준법 확인필
- 제목 계층(h1 › h2 › h3)과 시맨틱 마크업, 웹 접근성(키보드 조작, 화면낭독기, 움직임 줄이기 설정 대응)

**관리자(CMS)**
- 페이지 관리: 상품마다 페이지(광고 타깃·매체별 랜딩)를 추가, 복제, 삭제
- 저장과 공개를 분리: 언제든 저장할 수 있고, **필수 칸을 다 채워야 공개 스위치가 켜져요**
- 편집 화면 1~9단계: 랜딩 화면 위에서 아래 순서(기본 정보 → 첫 화면 → 카드 → 요약 → 후기 → FAQ → 유의문구 → 검색·공유 문구 → AI 검색용 정보)
- **실시간 미리보기(모바일/PC)**: 저장 전 입력 내용이 바로 반영돼요
  - 입력칸을 누르면 미리보기에서 그 영역이 파란 테두리로 표시되고 그 위치로 스크롤돼요. 화면에 안 보이는 값은 어디에 쓰이는지 알려 줘요
  - 미리보기에서 영역을 누르면 그 내용을 고치는 입력칸으로 이동해요
- 점검 패널: 공개 가능 여부와 권장 사항을 점수로 보여 주고, 누르면 해당 칸으로 이동해요
- 상품 설정(같은 상품의 모든 페이지에 적용)과 페이지 전용 값 구분, 유의문구는 상품 / 페이지 전용 덮어쓰기 / 공통 세 단계

**검색·AI 노출 (SEO · AEO · GEO)**
- 메타 태그(title, description, og, canonical, robots) 자동 생성, 검색 결과·카톡 공유 미리보기
- JSON-LD `@graph` 자동 생성: Organization · WebSite · WebPage · FinancialProduct · FAQPage · BreadcrumbList
- 내용 점검: 키워드가 본문에 있는지, 설명·요약에 상품명이 있는지 등
- 빈 칸 자동 채우기(규칙 기반 초안)
- 광고 문구와 랜딩의 일치도 점수: 광고가 약속한 말이 랜딩 첫 화면에 있는지 확인해요

**PHP 버전에만 있는 것**
- 이미지 업로드와 WebP 자동 변환, 영문 파일명
- 성과: 페이지별 최근 30일 방문·계산 버튼 클릭·클릭률, 광고 연결 URL 복사, UTM 전달(허용 목록만), (선택) GTM
- 관리자 계정 관리

## 구조

```
web/         React(Vite + TypeScript) 데모. PHP 버전과 같은 화면·규칙, 데이터는 localStorage
  src/site/    랜딩, 미리보기
  src/admin/   관리자 (Editor.tsx: 편집 화면, previewLink.ts: 입력칸 ↔ 미리보기 연결)
  src/lib/     페이지 조립, 점검, 메타·JSON-LD, 자동 채우기
app/         PHP 설정·DB·보안·데이터 로직 (웹에서 접근할 수 없음)
public/      PHP 웹 루트: index.php(랜딩), track.php(측정), admin/(관리자), assets/, uploads/
database/    schema.sql, migrations/, seed.php(예시 데이터), setup.sh(처음 한 번)
storage/     프로그램용 DB 비밀번호(.db_password). 저장소에 올리지 않음
.github/     main 브랜치에 올리면 React 데모를 GitHub Pages에 자동 배포
```

데이터: `settings`(공통) → `products`(상품) → `variants`(페이지) → `variant_cards`, `variant_faqs` / `product_reviews` / `events` / `admin_users`

## 실행

**React 데모**

```bash
cd web && npm install && npm run dev      # http://localhost:5173
npm run build:demo                        # GitHub Pages용 빌드 (web/dist)
```

**PHP 버전** (PHP 8 + MySQL)

```bash
./database/setup.sh   # 처음 한 번: bridge DB, 계정, 테이블, 예시 데이터
./start.sh            # http://localhost:8200
```

- 랜딩: http://localhost:8200/?product=e-cancer&stage=cancer-1
- 관리자: http://localhost:8200/admin/ (admin / admin1234, 계정 메뉴에서 꼭 바꿔 주세요)
- 관리자로 로그인한 상태로 랜딩을 열면 비공개 페이지도 보이고, 아직 안 채운 항목(`[ ... ]`)이 노랗게 표시돼요. 이때 방문은 집계하지 않아요.

## 보안 (PHP 버전)

- 모든 쿼리는 prepared statement, 출력은 `htmlspecialchars`
- 관리자 쓰기 요청에 CSRF 토큰, 로그인 15분에 5회 제한, 세션 고정 방지
- 업로드: 파일 내용(MIME)으로 판별, JPG/PNG/GIF/WEBP 2MB까지, 랜덤 파일명, SVG 업로드 금지
- 계산 버튼 주소는 https만 허용
- DB 계정 분리: dbadmin(사람, 전체 권한) / bridge(프로그램, 읽기·쓰기만)
