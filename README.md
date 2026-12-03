# 브릿지페이지 CMS — React 데모

보험 광고(배너·검색광고)가 연결되는 **랜딩 페이지(브릿지페이지)** 와, 마케터가 코드 없이 페이지를 만들고 고치는 **관리자(CMS)** 를 브라우저에서 바로 볼 수 있게 만든 데모예요.

> 포트폴리오용 저장소예요. 실제 프로젝트의 브랜드명·로고·상품 정보는 **‘OO생명’ 예시**로 바꿨고, 실제 운영 데이터는 들어 있지 않아요.
> 실제 서비스는 PHP 8 + MySQL로 만들었고, 이 저장소는 같은 화면·같은 규칙을 **React(Vite)** 로 옮긴 데모예요.

## 🔗 라이브 데모

- 랜딩: **https://smj57575-bit.github.io/bridge-page-cms/**
- 관리자: **https://smj57575-bit.github.io/bridge-page-cms/admin** — 데모 계정 `admin` / `admin1234`

데이터는 서버 대신 **보는 사람의 브라우저(localStorage)** 에 저장돼요. 마음껏 고쳐 보고, 관리자 왼쪽 아래 **‘데모 데이터 초기화’** 로 처음 상태로 되돌리면 돼요.

## 주요 기능

**랜딩**
- 상품·페이지별 광고 주소 `?product=…&stage=…`
- 첫 화면(h1) · 계산 버튼 · 질문 플립카드 · 핵심 요약 · 가입 후기(자동 흐름, 멈춤 버튼) · FAQ · 필수 유의사항
- 시맨틱 마크업과 제목 계층(h1 › h2 › h3), 웹 접근성

**관리자**
- **페이지 관리**: 상품마다 여러 페이지, 복제·삭제, 광고 주소 복사, 준비도 막대
- **저장과 공개 분리**: 저장은 언제든, 공개 스위치는 필수 칸을 다 채워야 켜짐
- **편집 1~9단계**: 화면 위→아래 순서대로 입력, 입력 즉시 **실시간 미리보기(모바일/PC)**
- **점검 패널**: 공개 필수 · 콘텐츠 · 검색·공유 · 검색·AI 내용 · 광고 연결 · 구조화 데이터
- **광고 문구 ↔ 랜딩 일치도 점수**: 광고가 약속한 말이 첫 화면에 있는지 점수로 표시
- **빈 칸 자동 채우기**: 이미 쓴 제목·요약·카드·FAQ로 검색·AI 칸 초안 생성(규칙 기반)
- **공통 설정**: 브랜드·버튼 문구·공통 유의문구·회사 정보·스키마 스위치

**SEO · AEO · GEO**
- title · meta description · Open Graph · canonical · robots 자동 생성
- JSON-LD `@graph`: WebPage · Organization · WebSite · FinancialProduct · FAQPage · BreadcrumbList · speakable
- 키워드가 본문에 실제로 있는지, 설명·요약에 상품명이 있는지 점검

데모에서 빠진 것: 이미지 업로드(예시 이미지 선택으로 대체), 성과 통계, 관리자 계정 관리

## 기술

React 19 · React Router 7 · TypeScript · Vite · GitHub Actions → GitHub Pages

```
web/
  src/site/    랜딩 화면 (Landing · 미리보기)
  src/admin/   관리자 (페이지 관리 · 편집 · 공통 설정 · 공통 부품)
  src/lib/     규칙 (메타·JSON-LD 생성, 공개 조건, 점검, 광고 일치도, 자동 채우기)
  src/data/    데모 데이터와 localStorage 저장
  public/      CSS · 예시 이미지
```

## 로컬 실행

```bash
cd web
npm install
npm run dev          # http://localhost:5173
npm run build:demo   # GitHub Pages용 빌드 (web/dist)
```

`main` 브랜치에 올리면 `.github/workflows/deploy.yml` 이 자동으로 빌드해 GitHub Pages에 배포해요.
