// 핵심 규칙 — PHP 버전(app/content.php · app/seo.php)과 같은 규칙을 TypeScript 로 옮긴 것
// 메타 태그·JSON-LD 생성, 공개 필수 조건, 점검 항목, 광고 문구 일치도
import type { Card, Db, Faq, Product, Review, Settings, Variant } from '../data/types'

export const SEO_TITLE_RANGE = [15, 60] as const
export const SEO_DESC_RANGE = [80, 110] as const
export const REVIEW_NOTE_DEFAULT = '※ {상품명} 상품 페이지에 등록된 가입 후기 중 일부이며({기준일} 기준), 작성자가 쓴 원문 그대로 게재했습니다.'

// ---------- 글자 도우미 ----------
export const isPlaceholder = (s?: string | null) => /^\[[^\]]*\]$/u.test((s ?? '').trim())
export const clean = (s?: string | null) => (isPlaceholder(s) ? '' : (s ?? '').replace(/\s+/gu, ' ').trim())
export const lines = (t?: string | null) => (t ?? '').split(/\r?\n/).map((l) => l.trim()).filter(Boolean)
export const productBase = (name: string) => name.replace(/\(.*?\)|무배당|유배당/gu, '').replace(/\s+/g, ' ').trim()

/** 앱이 올라간 주소의 앞부분 (GitHub Pages 에서는 /bridge-page-cms/) */
export const BASE = import.meta.env.BASE_URL
export const asset = (p: string) => (!p ? '' : /^(data:|https?:)/.test(p) ? p : BASE + p.replace(/^\//, ''))
export function siteOrigin(set: Settings) {
  const s = set.site_url.replace(/\/$/, '')
  return /^https?:\/\/[^/\s]+$/i.test(s) ? s : window.location.origin
}
export const publicPath = (p: Product, v?: Variant) => `${BASE}?product=${encodeURIComponent(p.slug)}${v ? `&stage=${encodeURIComponent(v.slug)}` : ''}`

export function themeVars(hex: string): Record<string, string> {
  if (!/^#[0-9a-fA-F]{6}$/.test(hex)) return {}
  const rgb = [1, 3, 5].map((i) => parseInt(hex.slice(i, i + 2), 16))
  const mix = (t: number, k: number) => '#' + rgb.map((v) => Math.round(v * (1 - k) + t * k).toString(16).padStart(2, '0')).join('')
  return { '--accent': hex, '--accent-tint-5': mix(255, 0.95), '--accent-tint-10': mix(255, 0.9), '--accent-tint-20': mix(255, 0.8), '--accent-border': mix(255, 0.72), '--accent-text': mix(0, 0.3) }
}

export function reviewNote(p: Product) {
  const tpl = p.reviews_note.trim() || REVIEW_NOTE_DEFAULT
  return tpl.replaceAll('{상품명}', p.name).replaceAll('{기준일}', p.reviews_as_of || '-')
}

// ---------- 한 페이지를 그리는 데 필요한 것 묶음 ----------
export interface Page {
  settings: Settings; product: Product; variant: Variant
  cards: Card[]; faqs: Faq[]; reviews: Review[]
  showReviews: boolean
  notice: { lines: string[]; expandable: string[]; approval: string[] }
  cta: { top: string; card: string; floating: string; floatingAria: string; href: string }
}

export function buildPage(settings: Settings, product: Product, variant: Variant, cards: Card[], faqs: Faq[], reviews: Review[]): Page {
  const src = variant.notice_override ? variant : product
  const href = /^https:\/\//i.test(product.calculation_url) ? product.calculation_url : ''
  return {
    settings, product, variant, cards: cards.slice(0, 3), faqs, reviews,
    showReviews: !!(product.reviews_enabled && variant.show_reviews),
    notice: {
      lines: [...lines(src.notice_lines), ...lines(src.notice_conditional), ...lines(settings.common_notice)],
      expandable: lines(src.notice_expandable),
      approval: [product.compliance_number, product.approval_number].filter(Boolean),
    },
    cta: { top: settings.cta_top, card: settings.cta_card, floating: settings.cta_floating, floatingAria: settings.cta_floating_aria, href },
  }
}

/** DB 에서 주소(product·stage)로 페이지 찾기 — 없으면 기본 페이지 */
export function findPage(db: Db, productSlug: string | null, stageSlug: string | null, includeInactive = false): Page | null {
  const products = [...db.products].sort((a, b) => a.sort_order - b.sort_order)
  const product = products.find((p) => p.slug === productSlug) ?? products.find((p) => includeInactive || p.is_active)
  if (!product || (!product.is_active && !includeInactive)) return null
  const vs = db.variants.filter((v) => v.product_id === product.id && (includeInactive || v.is_active)).sort((a, b) => a.sort_order - b.sort_order || a.id - b.id)
  if (!vs.length) return null
  const variant = vs.find((v) => v.slug === stageSlug) ?? vs.find((v) => v.id === product.default_variant_id) ?? vs[0]
  return buildPage(db.settings, product, variant, db.cards[variant.id] ?? [], db.faqs[variant.id] ?? [], db.reviews[product.id] ?? [])
}

// ---------- 메타 태그 · JSON-LD ----------
export function pageMeta(page: Page) {
  const { settings: set, product: p, variant: v, faqs } = page
  const origin = siteOrigin(set)
  const title = clean(v.seo_title) || (clean(v.hero_title) ? clean(v.hero_title) + ' | ' : '') + p.name + ' | ' + set.brand_name
  const desc = clean(v.seo_description) || clean(v.hero_subtitle) || clean(v.key_summary)
  const url = v.canonical_url || origin + publicPath(p, v)
  const image = set.og_image_path ? new URL(asset(set.og_image_path), window.location.href).href : ''
  const qa = faqs.filter((f) => clean(f.question) && clean(f.answer))
  const summary = clean(v.key_summary)
  const orgId = origin + BASE + '#org', siteId = origin + BASE + '#website', productId = origin + publicPath(p) + '#product'
  const hasOrg = set.org_schema === '1', hasSite = set.website_schema === '1', hasProduct = !!p.schema_product
  const keywords = clean(v.schema_keywords).split(',').map((k) => k.trim()).filter(Boolean).join(', ')
  const speakable = [summary ? '#keySummary' : '', qa.length ? '#faqList' : ''].filter(Boolean)
  const strip = (o: Record<string, unknown>) => Object.fromEntries(Object.entries(o).filter(([, x]) => x !== null && x !== '' && x !== undefined))

  const graph: Record<string, unknown>[] = [strip({
    '@type': 'WebPage', '@id': url + '#webpage', url, name: title, description: desc, inLanguage: 'ko-KR',
    isPartOf: hasSite ? { '@id': siteId } : null,
    about: hasProduct ? { '@id': productId } : { '@type': 'Thing', name: p.name },
    abstract: summary || null, keywords: keywords || null,
    speakable: set.schema_speakable === '1' && speakable.length ? { '@type': 'SpeakableSpecification', cssSelector: speakable } : null,
    primaryImageOfPage: image ? { '@type': 'ImageObject', url: image } : null,
    publisher: hasOrg ? { '@id': orgId } : null,
    dateModified: v.updated_at || null,
  })]
  if (hasOrg) {
    const sameAs = lines(set.org_same_as).filter((u) => /^https?:\/\//.test(u))
    graph.push(strip({ '@type': 'Organization', '@id': orgId, name: set.brand_name, legalName: clean(set.org_legal_name) || null, url: set.org_url || null,
      logo: set.brand_logo_path ? new URL(asset(set.brand_logo_path), window.location.href).href : null, sameAs: sameAs.length ? sameAs : null,
      contactPoint: clean(set.org_phone) ? { '@type': 'ContactPoint', telephone: clean(set.org_phone), contactType: 'customer service', areaServed: 'KR' } : null }))
  }
  if (hasSite) graph.push(strip({ '@type': 'WebSite', '@id': siteId, url: origin + BASE, name: set.og_site_name || set.brand_name, inLanguage: 'ko-KR', publisher: hasOrg ? { '@id': orgId } : null }))
  if (hasProduct) graph.push(strip({ '@type': 'FinancialProduct', '@id': productId, name: p.name, description: clean(p.schema_description) || summary || null,
    category: clean(p.schema_category) || null, url: origin + publicPath(p), areaServed: 'KR', provider: hasOrg ? { '@id': orgId } : { '@type': 'Organization', name: set.brand_name } }))
  if (v.faq_schema && qa.length) graph.push({ '@type': 'FAQPage', '@id': url + '#faq',
    mainEntity: qa.map((f) => ({ '@type': 'Question', name: clean(f.question), acceptedAnswer: { '@type': 'Answer', text: clean(f.answer) } })) })
  if (set.breadcrumb_schema === '1') {
    const crumbs: [string, string][] = [[set.brand_name, set.org_url || origin + BASE], [p.name, origin + publicPath(p)], [clean(v.hero_title) || p.name, url]]
    graph.push({ '@type': 'BreadcrumbList', '@id': url + '#breadcrumb', itemListElement: crumbs.map(([name, item], i) => ({ '@type': 'ListItem', position: i + 1, name, item })) })
  }
  return {
    title, description: desc, canonical: url, image,
    robots: v.robots_index ? 'index, follow, max-image-preview:large' : 'noindex, nofollow',
    ogTitle: clean(v.og_title) || title, ogDesc: clean(v.og_description) || desc, siteName: set.og_site_name || set.brand_name,
    jsonld: { '@context': 'https://schema.org', '@graph': graph },
    schemaTypes: graph.map((n) => String(n['@type'])),
  }
}

// ---------- 공개 필수 조건 (저장은 언제든, 공개는 이게 비어야) ----------
export type Issue = [message: string, fieldId: string]
export function publishIssues(v: Variant, p: Product, faqCount: number): Issue[] {
  const out: Issue[] = []
  if (!clean(v.hero_title)) out.push(['첫 화면 제목', 'f-hero_title'])
  if (v.image_path && (!clean(v.image_alt) || isPlaceholder(v.image_alt))) out.push(['메인 이미지 설명', 'f-image_alt'])
  if (!clean(v.key_summary)) out.push(['핵심 정보 요약', 'f-key_summary'])
  if (faqCount < 1) out.push(['자주 묻는 질문 1개 이상', 'sec-faq'])
  const dl = v.seo_description.length
  if (dl < SEO_DESC_RANGE[0] || dl > SEO_DESC_RANGE[1]) out.push([`검색 결과 설명 ${SEO_DESC_RANGE[0]}~${SEO_DESC_RANGE[1]}자 · 지금 ${dl}자`, 'f-seo_description'])
  if (!clean(v.schema_keywords).split(',').some((k) => k.trim())) out.push(['핵심 키워드', 'f-schema_keywords'])
  if (p.schema_product && !clean(p.schema_category)) out.push(['보험 종류', 'f-schema_category'])
  return out
}

// ---------- 광고 문구 ↔ 랜딩 일치도 ----------
const AD_STOP = ['지금', '바로', '쉽게', '알아보세요', '확인하세요', '하세요', '보세요', '드려요', '드립니다', '있어요', '없이', '위한', '위해', '그리고', '함께', '모든', '정말', '더욱', '부터', '까지', '에서', '으로', '하고', '이런', '어떤', '당신', '고객님', '다른', '같은', '좋은', '새로운', '모두', '누구나', '이제']
const AD_PROMISE = ['계산', '무료', '할인', '그대로', '비갱신', '보장', '환급', '1분', '간편', '즉시', '평생', '만기']
function adTokens(text: string): Map<string, string> {
  const out = new Map<string, string>()
  for (const w of text.split(/[^0-9A-Za-z가-힣]+/u)) {
    if (/(요|까|죠|니다|세요|하면|으면)$/u.test(w) && !/^[0-9]/.test(w)) continue
    let stem = w.replace(/(이에요|예요|에서|으로|부터|까지|이랑|랑|과|와|은|는|이|가|을|를|도|의|에|로|만)$/u, '')
    if (stem.length < 2) stem = w
    if (stem.length < 2 || AD_STOP.includes(stem) || AD_STOP.includes(w)) continue
    if (!out.has(stem)) out.set(stem, w)
  }
  return out
}
export interface AdMatch { ad: { title: string; desc: string; channel: string }; score: number; top: string[]; below: string[]; missing: string[]; promiseMissing: string[] }
export function adMatch(page: Page): AdMatch[] {
  const { variant: v, product: p } = page
  const norm = (t: string) => clean(t).replace(/\s+/gu, '').toLowerCase()
  const join = (xs: string[]) => norm(xs.join(' '))
  const zones: [string, number, string][] = [
    ['첫 화면 제목', 1.0, join([v.hero_title])],
    ['첫 화면', 0.9, join([p.name, v.hero_subtitle, page.cta.top])],
    ['질문 카드', 0.8, join(page.cards.flatMap((c) => [c.question, c.answer, c.conditions, page.cta.card]))],
    ['핵심 요약', 0.4, join([v.key_summary])],
    ['FAQ', 0.3, join(page.faqs.flatMap((f) => [f.question, f.answer]))],
  ]
  return (v.ad_copies ?? []).filter((a) => a.title || a.desc).map((ad) => {
    const tokens = adTokens(ad.title + ' ' + ad.desc)
    let sum = 0
    const top: string[] = [], below: string[] = [], missing: string[] = [], promiseMissing: string[] = []
    tokens.forEach((shown, t) => {
      const k = norm(t)
      const hit = zones.find((z) => z[2].includes(k))
      if (hit) { sum += hit[1]; if (hit[1] >= 0.8) top.push(shown); else below.push(`${shown}(${hit[0]})`) }
      else { missing.push(shown); if (AD_PROMISE.some((pw) => k.includes(norm(pw)))) promiseMissing.push(shown) }
    })
    const score = tokens.size ? Math.round((sum / tokens.size) * 100) - 10 * promiseMissing.length : 0
    return { ad, score: Math.max(0, Math.min(100, score)), top, below, missing, promiseMissing }
  }).filter((m) => m.top.length + m.below.length + m.missing.length > 0)
}

// ---------- 점검 항목 (오른쪽 패널) ----------
export type Level = 'ok' | 'warn' | 'error'
export interface Check { group: string; level: Level; title: string; detail: string; field: string }
export function pageChecks(page: Page): Check[] {
  const { variant: v, product: p, settings: set } = page
  const m = pageMeta(page)
  const out: Check[] = []
  const add = (group: string, level: Level, title: string, detail = '', field = '') => out.push({ group, level, title, detail, field })

  const pi = publishIssues(v, p, page.faqs.length)
  if (pi.length) pi.forEach(([msg, to]) => add('공개 필수', 'error', msg, '이 칸을 채워야 공개할 수 있어요.', to))
  else add('공개 필수', 'ok', '공개 필수 칸을 모두 채웠어요', '페이지 관리 목록에서 공개할 수 있어요.')

  const texts = [v.hero_title, v.hero_subtitle, v.key_summary, v.image_alt, ...page.cards.flatMap((c) => [c.question, c.answer, c.conditions]), ...page.faqs.flatMap((f) => [f.question, f.answer]), ...page.notice.lines, ...page.notice.expandable, ...page.notice.approval]
  const missing = texts.filter(isPlaceholder).length
  if (missing) add('콘텐츠', 'warn', `아직 채우지 않은 칸이 ${missing}개 있어요`, '[추후 제공] 처럼 대괄호로 남은 문구는 방문자에게 그대로 보여요.')
  else add('콘텐츠', 'ok', '모든 칸을 채웠어요')
  if (!p.compliance_number.trim() || isPlaceholder(p.compliance_number)) add('콘텐츠', 'warn', '준법감시인 확인필 번호가 비어 있어요', '광고 집행 전에는 꼭 넣어야 해요. 7번에서 입력해요.', 'f-compliance_number')
  else add('콘텐츠', 'ok', '준법감시인 확인필 번호 있음')
  if (page.cta.href) add('콘텐츠', 'ok', '계산 버튼이 실제 주소로 연결돼요')
  else add('콘텐츠', 'warn', '계산 버튼 주소가 비어 있어요', '3번에서 이동 주소를 넣어야 버튼이 동작해요.', 'f-calculation_url')

  const tl = m.title.length
  add('검색·공유', tl > SEO_TITLE_RANGE[1] ? 'warn' : 'ok', `title ${tl}자`, tl > SEO_TITLE_RANGE[1] ? `${SEO_TITLE_RANGE[1]}자 이내를 권장해요.` : '', 'f-seo_title')
  add('검색·공유', m.image ? 'ok' : 'warn', m.image ? 'og:image 있음' : 'og:image가 없어요')
  add('검색·공유', v.robots_index ? 'ok' : 'warn', v.robots_index ? 'meta robots: index(검색 노출)' : 'meta robots: noindex(검색 제외)', v.robots_index ? '' : '검색엔진·AI가 수집하지 않아요. 광고 전용 페이지가 아니라면 켜세요.', 'f-robots_index')

  // 검색·AI 내용: 키워드가 본문에 있는지, 설명·요약에 상품명이 있는지
  const norm = (t: string) => clean(t).replace(/\s+/gu, '').toLowerCase()
  const vis = norm([p.name, v.hero_title, v.hero_subtitle, v.key_summary, ...page.cards.flatMap((c) => [c.question, c.answer, c.conditions]), ...page.faqs.flatMap((f) => [f.question, f.answer])].join(' '))
  const base = productBase(p.name)
  const kws = clean(v.schema_keywords).split(',').map((k) => k.trim()).filter(Boolean)
  const miss = kws.filter((k) => !vis.includes(norm(k)))
  if (kws.length) {
    if (miss.length) add('검색·AI 내용', 'warn', '본문에 없는 키워드: ' + miss.join(', '), '키워드는 화면에 실제로 나오는 말이어야 효과가 있어요.', 'f-schema_keywords')
    else add('검색·AI 내용', 'ok', '키워드가 모두 본문에 있어요')
  }
  if (clean(v.seo_description) && base) {
    if (norm(v.seo_description).includes(norm(base))) add('검색·AI 내용', 'ok', '검색 결과 설명에 상품명이 있어요')
    else add('검색·AI 내용', 'warn', '검색 결과 설명에 상품명이 없어요', `“${base}”을 넣으면 AI가 어느 상품 설명인지 정확히 연결해요.`, 'f-seo_description')
  }
  if (clean(v.key_summary) && base && !norm(v.key_summary).includes(norm(base))) add('검색·AI 내용', 'warn', '핵심 정보 요약에 상품명이 없어요', `“${base}은 ~이에요”처럼 상품명으로 시작하면 정확히 인용돼요.`, 'f-key_summary')

  for (const am of adMatch(page)) {
    const name = (am.ad.channel ? am.ad.channel + ' · ' : '') + '“' + (am.ad.title || am.ad.desc).slice(0, 26) + '”'
    const bits = [am.top.length ? '첫 화면에 있음: ' + am.top.join(', ') : '', am.promiseMissing.length ? '광고가 약속했는데 랜딩에 없음: ' + am.promiseMissing.join(', ') : '']
    add('광고 연결', am.score >= 70 ? 'ok' : 'warn', `${name} 일치도 ${am.score}점`, bits.filter(Boolean).join(' · '), 'sec-ads')
  }

  add('구조화 데이터', 'ok', `JSON-LD ${m.schemaTypes.length}개: ${[...new Set(m.schemaTypes)].join(' · ')}`, v.robots_index ? '' : '지금은 noindex라 검색엔진·AI가 수집하지 않아요.', 'sec-schema')
  if (set.org_schema === '1' && !set.org_same_as.trim()) add('구조화 데이터', 'warn', '공식 채널(sameAs)이 비어 있어요', '공통 설정에서 공식 블로그·유튜브 등을 넣으면 AI가 같은 회사로 연결해요.')
  add('접근성', 'ok', '유의문구 13px · 짙은 회색 고정', '심의 기준에 맞춰 디자인에서 고정돼 있어요.')
  return out
}

export function checksSummary(checks: Check[]) {
  const total = checks.length
  const ok = checks.filter((c) => c.level === 'ok').length
  const err = checks.filter((c) => c.level === 'error').length
  const warn = total - ok - err
  const score = total ? Math.round(((ok + warn * 0.5) / total) * 100) : 0
  return { score, ok, warn, error: err, label: err ? `필수 ${err}개 남음` : warn ? `공개 가능 · 확인 권장 ${warn}` : '게시 준비 완료', tone: (err ? 'error' : 'ok') as Level }
}
