# 브릿지페이지 CMS (PHP + MySQL)

> 포트폴리오용 저장소예요. 실제 프로젝트의 브랜드명·로고·상품 코드는 **‘OO생명’ 예시**로 바꿨고,
> 로고와 예금자보호 마크는 자리표시 이미지예요. 실제 운영 데이터는 들어 있지 않아요.

**주요 작업**
- 광고 랜딩(브릿지페이지) + 마케터용 관리자(CMS): 저장/공개 분리, 공개 필수 조건, 준비도 점검
- SEO · AEO · GEO: 메타 태그·JSON-LD(@graph, Organization·WebSite·WebPage·FinancialProduct·FAQPage·BreadcrumbList) 자동 생성, 제목 계층(h1›h2›h3)·시맨틱 마크업
- 검색·AI 내용 점검(키워드가 본문에 있는지, 설명·요약에 상품명이 있는지), 빈 칸 자동 채우기(규칙 기반 초안)
- 광고 문구 ↔ 랜딩 일치도 점수, 이미지 WebP 자동 변환·영문 파일명, 웹 접근성


## 🔗 라이브 데모 (브라우저에서 바로 보기)

**https://smj57575-bit.github.io/bridge-page-cms/** · 관리자: [`/admin`](https://smj57575-bit.github.io/bridge-page-cms/admin) (데모 계정 `admin` / `admin1234`)

PHP 서버 없이 볼 수 있도록 같은 화면·같은 규칙을 **React(Vite) 데모**로 옮겨 `web/` 폴더에 두었어요.
데이터는 서버 대신 **이 브라우저의 localStorage**에 저장되고, 관리자 왼쪽 아래 ‘데모 데이터 초기화’로 처음 상태로 되돌려요.

- 랜딩: 상품·페이지별 주소 `?product=…&stage=…`, 메타 태그·JSON-LD(@graph) 실시간 생성
- 관리자: 페이지 관리(공개 스위치는 필수 칸을 다 채워야 켜짐) · 편집 1~9단계 · 입력 즉시 미리보기(모바일/PC) · 점검 패널 · 광고 일치도 · 빈 칸 자동 채우기 · JSON-LD 코드 보기 · 공통 설정
- 데모에서 빠진 것: 이미지 업로드(예시 이미지 선택으로 대체), 성과 통계, 관리자 계정 관리

```bash
cd web && npm install && npm run dev      # 로컬 실행 → http://localhost:5173
npm run build:demo                         # GitHub Pages용 빌드 (web/dist)
```

`main` 브랜치에 올리면 `.github/workflows/deploy.yml`이 자동으로 빌드해 GitHub Pages에 배포해요.


배너 광고가 연결될 브릿지 웹페이지를 **관리자 화면에서 직접 만들고 고치는** 서비스입니다.
기획안(`preview-standalone.html`)의 화면·문구·심의 규칙을 그대로 옮기고, 내용은 DB(`bridge`)에서 읽습니다.

| 영역 | 내용 |
|---|---|
| 브릿지페이지 `/` | `/?product=e-cancer&stage=cancer-1` — 히어로, CTA 4곳, 플립카드(최대 3), 핵심 요약, 가입 후기 스크롤, FAQ, 필수 유의사항 |
| 관리자 `/admin/` | 상품·변형 CRUD, 키컬러, CTA 주소·문구, 유의문구(상품/변형 덮어쓰기/공통), 후기, 이미지 업로드, 실시간 미리보기(모바일·PC), 공개/비공개, 복제, 관리자 계정 |
| 성과 | 변형별 최근 30일 방문·CTA 클릭·클릭률, 광고 연결 URL 복사, UTM 전달, (선택) GTM |

## 구조

```
app/         설정·DB·보안·데이터 로직 (웹에서 접근 불가)
public/      웹 루트: index.php(브릿지페이지), track.php(측정), admin/(관리자), assets/, uploads/
database/    schema.sql, seed.php(기획안 내용), setup.sh(처음 한 번)
storage/     프로그램용 DB 비밀번호(.db_password) — 저장소에 올리지 않음
```

데이터: `settings`(공통) → `products`(상품) → `variants`(라이프스테이지·매체별 랜딩) → `variant_cards`, `variant_faqs` / `product_reviews` / `events` / `admin_users`

## 실행

```bash
./database/setup.sh   # 처음 한 번: bridge DB + dbadmin 권한 + 프로그램 계정 + 테이블 + 초기 데이터
./start.sh            # http://localhost:8200
```

- 관리자: http://localhost:8200/admin/ (admin / admin1234 — 계정 메뉴에서 꼭 변경)
- 관리자로 로그인한 상태에서 페이지를 열면 비공개 페이지도 미리보기로 보이고, 미입력(`[ ... ]`) 항목이 노랗게 표시됩니다. 미리보기 방문은 집계하지 않습니다.

## 보안

- 모든 쿼리 prepared statement, 출력은 `htmlspecialchars`
- 관리자 쓰기 요청 CSRF 토큰, 로그인 15분 5회 제한, 세션 고정 방지
- 업로드: 파일 내용(MIME)으로 판별, JPG/PNG/GIF/WEBP 2MB, 랜덤 파일명, SVG 업로드 금지
- CTA 주소는 https 만, UTM 은 허용목록만 전달
- DB 계정 분리: dbadmin(사람, 전체 권한) / bridge(프로그램, 읽기·쓰기만)
