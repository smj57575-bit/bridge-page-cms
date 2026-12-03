// 페이지 편집 — PHP 버전 admin/variant.php 와 같은 흐름(화면 위→아래 순서 1~9) · 입력하는 즉시 오른쪽 미리보기에 반영 · 저장은 언제든, 공개는 필수 칸이 다 차야
import { useEffect, useMemo, useRef, useState } from 'react'
import { Link, useNavigate, useParams } from 'react-router'
import { update, useDb, variantsOf, writeDraft } from '../data/db'
import type { AdCopy, Card, Faq, Product, Review, Variant } from '../data/types'
import { autofill, AUTOFILL_LABEL, type AutofillKey } from '../lib/autofill'
import { adMatch, BASE, buildPage, pageChecks, pageMeta, publicPath, publishIssues, REVIEW_NOTE_DEFAULT, SEO_DESC_RANGE, SEO_TITLE_RANGE, siteOrigin } from '../lib/core'
import { PageHead } from './AdminLayout'
import { usePreviewLink, type NowState } from './previewLink'
import { ChecksPanel, Field, Icon, Pill, Repeater, SharedChip, Toggle, useToast, type RpField } from './ui'

const SLUG = /^[A-Za-z0-9_-]{1,40}$/
const IMAGES = [['', '이미지 없음'], ['seed/object-cancer.svg', '예시 이미지 1 (방패)'], ['seed/object-term.svg', '예시 이미지 2 (우산)']] as const

const CARD_FIELDS: RpField<Card & Record<string, string>>[] = [
  { key: 'question', label: '질문 (카드 앞면)', max: 200, need: 'req', help: '방문자가 실제로 궁금해할 말투로. 예: 보험은 처음인데 복잡하진 않을까요?' },
  { key: 'answer', label: '답변 (카드 뒷면)', max: 2000, textarea: true, need: 'req', help: '상품요약서 원문 근거로 2~3문장. 160자 이내면 모바일에서 읽기 편해요.' },
  { key: 'conditions', label: '조건·제한 (작은 글씨)', max: 500, help: '지급제한·조건이 있으면 꼭 적어 주세요.' },
]
const FAQ_FIELDS: RpField<Faq & Record<string, string>>[] = [
  { key: 'question', label: '질문', max: 200, need: 'req' },
  { key: 'answer', label: '답변', max: 3000, textarea: true, need: 'req', help: 'AI 검색·답변엔진이 그대로 인용할 수 있게 첫 문장에 핵심 답을 적어 주세요.' },
]
const AD_FIELDS: RpField<AdCopy & Record<string, string>>[] = [
  { key: 'title', label: '광고 제목', max: 100, need: 'req', help: '배너·검색광고에 보이는 제목 그대로' },
  { key: 'desc', label: '광고 설명', max: 200, help: '예: 비갱신형이라 보험료 그대로. 1분 만에 계산' },
  { key: 'channel', label: '매체', max: 30, help: '예: 네이버 검색, 메타 배너, 카카오 비즈보드' },
]
const REVIEW_FIELDS: RpField<Review & Record<string, string>>[] = [
  { key: 'body', label: '후기 원문', max: 500, need: 'req', help: '오탈자·띄어쓰기까지 원문 그대로' },
  { key: 'meta', label: '작성자 정보', max: 100, help: '예: 40대 여성 · 2026.08 (이름은 쓰지 않아요)' },
]

export function Editor() {
  const id = Number(useParams().id)
  const db = useDb()
  const v0 = db.variants.find((x) => x.id === id)
  const p0 = v0 && db.products.find((x) => x.id === v0.product_id)
  if (!v0 || !p0) return <><PageHead title="페이지를 찾을 수 없어요" back={{ to: '/admin/pages', label: '페이지 관리' }} /><p>삭제됐거나 없는 페이지예요. <Link className="link" to="/admin/pages">목록으로</Link></p></>
  return <EditorForm key={id} v0={v0} p0={p0} />
}

function EditorForm({ v0, p0 }: { v0: Variant; p0: Product }) {
  const db = useDb()
  const toast = useToast()
  const nav = useNavigate()
  const [v, setV] = useState<Variant>(() => structuredClone(v0))
  const [p, setP] = useState<Product>(() => structuredClone(p0))
  const [cards, setCards] = useState<Card[]>(() => structuredClone(db.cards[v0.id] ?? []))
  const [faqs, setFaqs] = useState<Faq[]>(() => structuredClone(db.faqs[v0.id] ?? []))
  const [reviews, setReviews] = useState<Review[]>(() => structuredClone(db.reviews[p0.id] ?? []))
  const [dirty, setDirty] = useState(false)
  const [errors, setErrors] = useState<string[]>([])
  const [slugLocked, setSlugLocked] = useState(true)
  const [auto, setAuto] = useState<{ keys: AutofillKey[]; msg: string }>({ keys: [], msg: '' })
  const [frame, setFrame] = useState<390 | 1280>(390)
  const link = usePreviewLink()

  const sv = <K extends keyof Variant>(k: K) => (x: Variant[K]) => { setV((o) => ({ ...o, [k]: x })); setDirty(true) }
  const sp = <K extends keyof Product>(k: K) => (x: Product[K]) => { setP((o) => ({ ...o, [k]: x })); setDirty(true) }
  const dirtyWrap = <T,>(set: (x: T) => void) => (x: T) => { set(x); setDirty(true) }

  // 지금 입력 중인 내용으로 만든 페이지 (미리보기 · 점검 · JSON-LD 모두 이걸로)
  const page = useMemo(() => buildPage(db.settings, p, v, cards, faqs, reviews), [db.settings, p, v, cards, faqs, reviews])
  const checks = useMemo(() => pageChecks(page), [page])
  const meta = useMemo(() => pageMeta(page), [page])
  const ads = useMemo(() => adMatch(page), [page])
  const issues = publishIssues(v, p, faqs.length)
  const live = !!(p0.is_active && v0.is_active)

  // 미리보기 iframe 이 읽는 초안
  useEffect(() => { writeDraft({ variantId: v.id, settings: db.settings, product: p, variant: v, cards, faqs, reviews }) }, [db.settings, p, v, cards, faqs, reviews])
  // 저장 안 하고 나가면 경고
  useEffect(() => {
    if (!dirty) return
    const on = (e: BeforeUnloadEvent) => { e.preventDefault() }
    window.addEventListener('beforeunload', on); return () => window.removeEventListener('beforeunload', on)
  }, [dirty])

  const jump = (fid: string) => {
    const el = document.getElementById(fid)
    if (!el) return
    el.closest('details')?.setAttribute('open', '')
    el.scrollIntoView({ behavior: 'smooth', block: 'center' })
    if (el instanceof HTMLInputElement || el instanceof HTMLTextAreaElement) setTimeout(() => el.focus({ preventScroll: true }), 300)
  }

  const runAutofill = () => {
    const r = autofill({ brand: db.settings.brand_name, productName: p.name, heroTitle: v.hero_title, heroSubtitle: v.hero_subtitle, keySummary: v.key_summary, cards, faqs,
      current: { seo_title: v.seo_title, seo_description: v.seo_description, og_title: v.og_title, og_description: v.og_description, schema_category: p.schema_category, schema_keywords: v.schema_keywords, schema_description: p.schema_description } })
    if (!r.filled.length) { setAuto({ keys: [], msg: '채울 빈 칸이 없어요. 바꾸고 싶은 칸을 지우고 다시 눌러 보세요.' }); return }
    const { schema_category, schema_description, ...rest } = r.values
    setV((o) => ({ ...o, ...rest }))
    setP((o) => ({ ...o, ...(schema_category !== undefined && { schema_category }), ...(schema_description !== undefined && { schema_description }) }))
    setDirty(true)
    setAuto({ keys: r.filled, msg: `${r.filled.length}칸 채웠어요: ${r.filled.map((k) => AUTOFILL_LABEL[k]).join(', ')} · 확인하고 저장해 주세요` })
  }
  const af = (k: AutofillKey) => auto.keys.includes(k)

  const save = () => {
    const e: string[] = []
    if (!p.name.trim()) e.push('상품명을 입력해 주세요.')
    if (!SLUG.test(p.slug)) e.push('상품 영문 주소는 영문·숫자·-·_ 로 40자 이내여야 해요.')
    else if (db.products.some((x) => x.id !== p.id && x.slug === p.slug)) e.push('같은 영문 주소의 상품이 이미 있어요.')
    if (!SLUG.test(v.slug)) e.push('페이지 영문 주소는 영문·숫자·-·_ 로 40자 이내여야 해요.')
    else if (db.variants.some((x) => x.id !== v.id && x.product_id === p.id && x.slug === v.slug)) e.push('같은 상품 안에 같은 영문 주소의 페이지가 이미 있어요.')
    if (p.calculation_url && !/^https:\/\//i.test(p.calculation_url)) e.push('계산 버튼 이동 주소는 https:// 로 시작해야 해요.')
    if (live && issues.length) e.push(`게시 중인 페이지라 필수 칸을 비운 채 저장할 수 없어요: ${issues.map((i) => i[0]).join(' · ')}`)
    setErrors(e)
    if (e.length) { window.scrollTo({ top: 0, behavior: 'smooth' }); return }
    update((d) => {
      const now = new Date().toISOString()
      d.variants = d.variants.map((x) => (x.id === v.id ? { ...v, updated_at: now } : x))
      d.products = d.products.map((x) => (x.id === p.id ? { ...p } : x))
      d.cards[v.id] = cards.filter((c) => c.question || c.answer)
      d.faqs[v.id] = faqs.filter((f) => f.question || f.answer)
      d.reviews[p.id] = reviews.filter((r) => r.body)
    })
    setDirty(false); setAuto({ keys: [], msg: '' })
    toast(issues.length ? `저장했어요. 공개하려면 필수 칸 ${issues.length}개를 더 채워 주세요.` : '저장했어요.')
  }
  const remove = () => {
    if (!window.confirm(`‘${v.label || v.slug}’ 페이지를 삭제할까요?`)) return
    update((d) => { d.variants = d.variants.filter((x) => x.id !== v.id); delete d.cards[v.id]; delete d.faqs[v.id] })
    setDirty(false); toast('페이지를 삭제했어요.'); nav('/admin/pages')
  }
  const duplicate = () => {
    if (dirty && !window.confirm('저장하지 않은 내용은 복제되지 않아요. 계속할까요?')) return
    let nid = 0
    update((d) => {
      nid = d.nextId++
      const taken = d.variants.filter((x) => x.product_id === v0.product_id).map((x) => x.slug)
      let slug = v0.slug + '-copy'; for (let n = 2; taken.includes(slug); n++) slug = `${v0.slug}-copy${n}`
      d.variants.push({ ...structuredClone(v0), id: nid, slug, label: (v0.label || v0.slug) + ' (복제)', is_active: 0, canonical_url: '' })
      d.cards[nid] = structuredClone(d.cards[v0.id] ?? []); d.faqs[nid] = structuredClone(d.faqs[v0.id] ?? [])
    })
    toast('복제했어요. 비공개 상태예요.'); nav(`/admin/pages/${nid}`)
  }

  const origin = siteOrigin(db.settings).replace(/^https?:\/\//, '')
  const siblingsIndexed = variantsOf(db, p.id).filter((x) => x.id !== v.id && x.robots_index)
  const reviewsOn = !!p.reviews_enabled
  const autoList: [string, string, boolean, string, string][] = [
    ['WebPage', '이 페이지 기본 정보', true, '항상 · 제목·설명·키워드', 'sec-seo'],
    ['FAQPage', '자주 묻는 질문', !!(v.faq_schema && faqs.some((f) => f.question && f.answer)), v.faq_schema ? '6번에서 추가·수정' : '6번에서 꺼져 있어요', 'sec-faq'],
    ['FinancialProduct', '보험 상품', !!p.schema_product, '위 ‘보험 상품 정보’', 'schemaProductBox'],
    ['Organization', '회사 정보', db.settings.org_schema === '1', '공통 설정', ''],
    ['WebSite', '사이트 정보', db.settings.website_schema === '1', '공통 설정', ''],
    ['BreadcrumbList', '이동 경로', db.settings.breadcrumb_schema === '1', '공통 설정 · 자동', ''],
    ['speakable', 'AI 인용 영역 (핵심 요약·FAQ)', db.settings.schema_speakable === '1', '공통 설정', ''],
  ]
  const AutofillBar = () => (
    <div className="autofill"><button type="button" className="btn is-sm is-autofill" onClick={runAutofill}>✨ 빈 칸 자동 채우기</button>
      <span className="autofill-msg" aria-live="polite">{auto.msg || '8·9번 빈 칸을 한 번에 채워요 · 2~7번을 먼저 쓰면 더 정확해요'}</span></div>
  )

  return (
    <>
      <PageHead title={v.label || v.hero_title || v.slug} back={{ to: '/admin/pages', label: '페이지 관리' }}
        desc={<>{p.name} · <code>?product={p.slug}&amp;stage={v.slug}</code> <Pill live={live} off={v0.is_active ? '상품 비공개' : '비공개'} /></>}
        actions={<>
          <a className="btn is-white" href={publicPath(p0, v0)} target="_blank" rel="noopener"><Icon name="external" />새 창으로 보기</a>
          <button className="btn is-white" type="button" onClick={duplicate}>복제</button>
          <button className="btn is-white" type="button" onClick={remove}><Icon name="trash" />삭제</button>
        </>} />

      {errors.length > 0 && <div className="callout is-error" role="alert"><Icon name="alert" /><div><b>저장하지 못했어요.</b><ul>{errors.map((m) => <li key={m}>{m}</li>)}</ul></div></div>}

      <div className="legend">
        <span className="lbl" style={{ fontWeight: 500, color: 'inherit', fontSize: 13 }}><em>필수</em>공개하려면 꼭 채워야 해요</span>
        <span className="lbl" style={{ fontWeight: 500, color: 'inherit', fontSize: 13 }}><em className="is-ad">광고 전 필수</em>실제 광고 전에 꼭 넣어요</span>
        <span className="lbl" style={{ fontWeight: 500, color: 'inherit', fontSize: 13 }}><i>선택</i>비워도 돼요</span>
        <span><span className="shared">상품 설정</span>같은 상품의 모든 페이지에 함께 바뀌어요</span>
        <span>모든 상품에 쓰는 값은 <Link className="link" to="/admin/settings">공통 설정</Link>에서</span>
      </div>

      <div className="editor">
        <nav className="toc" aria-label="입력 단계 (페이지 위에서 아래 순서)">
          {[['sec-basic', '기본 정보'], ['sec-hero', '헤더·첫 화면'], ['sec-cards', '계산 버튼·카드'], ['sec-summary', '핵심 요약'], ['sec-reviews', '가입 후기'], ['sec-faq', '자주 묻는 질문'], ['sec-notice', '유의문구·확인필']].map(([h, t], i) => (
            <a key={h} href={'#' + h} onClick={(e) => { e.preventDefault(); jump(h) }}><i>{i + 1}</i>{t}</a>
          ))}
          <a href="#sec-seo" onClick={(e) => { e.preventDefault(); jump('sec-seo') }}><i>8</i><span>검색·공유 문구<small>화면 밖</small></span></a>
          <a href="#sec-schema" onClick={(e) => { e.preventDefault(); jump('sec-schema') }}><i>9</i><span>AI 검색용 정보<small>화면 밖</small></span></a>
        </nav>

        <form ref={link.formRef} onSubmit={(e) => { e.preventDefault(); save() }} noValidate>
          {/* 1 기본 정보 */}
          <section className="card" id="sec-basic">
            <div className="card-head"><div><h2><span className="card-num">1</span>기본 정보</h2><p>광고 주소와 관리용 이름을 정해요. 화면에는 보이지 않는 값이에요.</p></div></div>
            <div className="callout"><Icon name="info" /><div>공개·비공개는 <Link className="link" to="/admin/pages">페이지 관리</Link> 목록의 스위치에서 켜고 꺼요. 지금 상태: <Pill live={live} off={v0.is_active ? '상품 비공개' : '비공개'} /></div></div>
            {issues.length
              ? <div className="callout is-warn pub-issues"><Icon name="info" /><div><b>공개하려면 필수 칸 {issues.length}개를 더 채워 주세요.</b> 지금은 비공개로 저장만 돼요.<ul>{issues.map(([m, to]) => <li key={to}><a className="link" href={'#' + to} onClick={(e) => { e.preventDefault(); jump(to) }}>{m}</a></li>)}</ul></div></div>
              : <div className="callout is-ok"><Icon name="check" /><div>필수 칸을 모두 채웠어요. 페이지 관리 목록에서 공개할 수 있어요.</div></div>}
            <div style={{ marginTop: 12 }}><Field id="f-label" label="페이지 이름" max={100} value={v.label} onChange={sv('label')} placeholder="예: 암보험 · 블라인드 · 입문자" help="관리자 목록에서만 보이는 이름이에요." /></div>
            <div className="sub-box">
              <b className="sub-title">광고 주소 · /?product={p.slug}&amp;stage={v.slug}</b>
              <div className="grid-2">
                <Field id="f-product_slug" label="상품 영문 주소" need="req" shared value={p.slug} onChange={sp('slug')} readOnly={slugLocked} placeholder="e-cancer"
                  help={<>?product= 값 · 바꾸면 이 상품 모든 페이지 주소가 바뀌어요 {slugLocked && <button type="button" className="link-btn" onClick={() => { if (window.confirm('상품 영문 주소를 바꾸면 이 상품의 모든 광고 주소가 바뀌어요. 계속할까요?')) setSlugLocked(false) }}>변경하기</button>}</>} />
                <Field id="f-slug" label="페이지 영문 주소" need="req" value={v.slug} onChange={sv('slug')} placeholder="cancer-blind" help="&stage= 값" />
              </div>
              <p className="help" style={{ marginTop: -10 }}>광고 집행 후에는 바꾸지 마세요. 연결된 광고 주소가 끊겨요.</p>
            </div>
            <details className="more" id="sec-ads" open={v.ad_copies.length > 0}>
              <summary>연결된 광고 문구 <span className="muted" style={{ fontWeight: 400 }}>(선택 · 광고와 랜딩이 이어지는지 점수로 보여 줘요)</span></summary>
              <div className="more-body">
                <p className="help">이 페이지로 들어오는 광고의 제목·설명을 그대로 넣으면 일치도 점수가 바로 나와요(70점 이상 초록). 랜딩 화면에는 보이지 않아요. 최대 5개.</p>
                {ads.length > 0 && <ul className="ad-scores" aria-label="광고 일치도">
                  {ads.map((am, i) => {
                    const other = am.missing.filter((m) => !am.promiseMissing.includes(m))
                    return <li key={i} className={am.score >= 70 ? 'is-ok' : 'is-warn'}><b className="ad-score">{am.score}<small>점</small></b><div>
                      <span className="ad-name">{(am.ad.channel ? am.ad.channel + ' · ' : '') + (am.ad.title || am.ad.desc)}</span>
                      {am.promiseMissing.length > 0 && <small className="ad-bad">광고가 약속했는데 랜딩에 없음: {am.promiseMissing.join(', ')}</small>}
                      {other.length > 0 && <small>랜딩에 없음: {other.join(', ')}</small>}
                      {am.below.length > 0 && <small>아래쪽에만 있음: {am.below.join(', ')}</small>}
                      {!am.missing.length && !am.below.length && <small>광고 핵심어가 모두 첫 화면에 있어요</small>}
                    </div></li>
                  })}
                </ul>}
                <div style={{ marginTop: 12 }}><Repeater rows={v.ad_copies as (AdCopy & Record<string, string>)[]} onChange={(r) => sv('ad_copies')(r)} fields={AD_FIELDS} max={5} addLabel="광고 문구 추가" itemLabel="광고" blank={{ title: '', desc: '', channel: '' }} /></div>
              </div>
            </details>
            <details className="more">
              <summary>관리용 설정 <span className="muted" style={{ fontWeight: 400 }}>(성과 분석 ID · 목록 순서)</span></summary>
              <div className="more-body grid-2">
                <Field id="f-life_stage_id" label="성과 분석 ID (라이프스테이지)" max={60} value={v.life_stage_id} onChange={sv('life_stage_id')} help="성과 분석(GTM)에서 타깃을 구분하는 값이에요." />
                <Field id="f-sort_order" label="목록 순서" type="number" need="none" value={String(v.sort_order)} onChange={(x) => sv('sort_order')(Number(x) || 0)} help="페이지 관리 목록에서 작은 숫자가 위에 와요." />
              </div>
            </details>
          </section>

          {/* 2 헤더·첫 화면 */}
          <section className="card" id="sec-hero">
            <div className="card-head"><div><h2><span className="card-num">2</span>헤더 · 첫 화면</h2><p>광고를 누르고 처음 보는 영역이에요. 배너 메시지와 이어지게 써 주세요.</p></div></div>
            <div className="grid-2">
              <Field id="f-product_name" label="상품명" need="req" shared max={100} value={p.name} onChange={sp('name')} help="헤더 오른쪽과 제목 위 라벨에 보여요." />
              <div className="field">
                <label className="lbl" htmlFor="theme_color">포인트 컬러<SharedChip /></label>
                <div className="color-field"><input type="color" value={p.theme_color} onChange={(e) => sp('theme_color')(e.target.value)} aria-label="색 고르기" /><input id="theme_color" value={p.theme_color} maxLength={7} style={{ maxWidth: 140 }} onChange={(e) => sp('theme_color')(e.target.value)} /></div>
                <p className="help">첫 화면 배경 색조·질문 번호·카드 뒷면에 쓰여요. 계산 버튼 색은 고정.</p>
              </div>
            </div>
            <Field id="f-hero_title" label="h1::제목" need="req" max={200} rec={[10, 40]} value={v.hero_title} onChange={sv('hero_title')} help="한 문장 · 40자 이내 · 검색 결과 제목에도 쓰여요" />
            <Field id="f-hero_subtitle" label="부제목" max={300} rec={[0, 60]} value={v.hero_subtitle} onChange={sv('hero_subtitle')} help="제목을 풀어 주는 한 줄" />
            <div className="field">
              <label className="lbl" htmlFor="f-image">메인 이미지 <i>선택</i></label>
              <select id="f-image" value={v.image_path} onChange={(e) => sv('image_path')(e.target.value)}>{IMAGES.map(([val, t]) => <option key={val} value={val}>{t}</option>)}</select>
              <p className="help">데모에서는 예시 이미지 중에서 골라요. 실제 버전은 PNG·WEBP 업로드 + 자동 WebP 변환이에요.</p>
            </div>
            <Field id="f-image_alt" label="img alt::이미지 설명" need={v.image_path ? 'req' : 'opt'} max={200} rec={[0, 80]} value={v.image_alt} onChange={sv('image_alt')} placeholder="예: 방패 안에 체크 표시가 있는 암보험 보장 아이콘" help="이미지에 보이는 것을 한 문장으로 · 검색엔진과 화면낭독기가 읽어요 · 이미지가 없으면 비워 두세요" />
          </section>

          {/* 3 계산 버튼·질문 카드 */}
          <section className="card" id="sec-cards">
            <div className="card-head"><div><h2><span className="card-num">3</span>계산 버튼 · 질문 카드</h2><p>첫 화면 오른쪽의 계산 버튼과 질문 카드예요. 카드를 누르면 뒷면에 답변과 버튼이 나와요.</p></div></div>
            <Field id="f-calculation_url" label="계산 버튼 이동 주소" need="ad" shared type="url" value={p.calculation_url} onChange={sp('calculation_url')} placeholder="https://www.example.com/products/..." help={<>버튼 4곳이 모두 이 주소로 가요 · 비우면 버튼이 동작하지 않아요 · 버튼 문구는 <Link className="link" to="/admin/settings">공통 설정</Link>에서</>} />
            <span className="lbl" style={{ display: 'block', margin: '8px 0 10px' }}>질문 카드 <span className="muted" style={{ fontWeight: 400 }}>최대 3개</span></span>
            <Repeater rows={cards as (Card & Record<string, string>)[]} onChange={dirtyWrap(setCards)} fields={CARD_FIELDS} max={3} addLabel="질문 카드 추가" itemLabel="카드" blank={{ question: '', answer: '', conditions: '' }} />
          </section>

          {/* 4 핵심 요약 */}
          <section className="card" id="sec-summary">
            <div className="card-head"><div><h2><span className="card-num">4</span>핵심 정보 요약</h2><p>질문 카드 아래 진회색 배너예요. 검색과 AI가 이 상품을 설명할 때 가장 먼저 가져다 쓰는 문장이에요.</p></div></div>
            <Field id="f-key_summary" label="핵심 정보 요약" need="req" textarea max={1000} rec={[0, 100]} value={v.key_summary} onChange={sv('key_summary')} help="“이 상품은 무엇을 보장하나요?”에 대한 답을 한두 문장으로. 상품명을 포함하면 AI가 정확히 인용해요." />
          </section>

          {/* 5 가입 후기 */}
          <section className="card" id="sec-reviews">
            <div className="card-head"><div><h2><span className="card-num">5</span>가입 후기</h2><p>상품 페이지에 공개된 후기를 원문 그대로 넣어요. 게재 전 광고 심의를 확인하세요.</p></div></div>
            <Toggle id="f-reviews_enabled" label="후기 영역 사용" shared on={reviewsOn} onChange={(on) => sp('reviews_enabled')(on ? 1 : 0)} help="끄면 이 상품의 모든 페이지에서 후기 영역이 사라져요." />
            {reviewsOn && <div style={{ marginTop: 12 }}>
              <Toggle id="f-show_reviews" label="이 페이지에 후기 보이기" on={!!v.show_reviews} onChange={(on) => sv('show_reviews')(on ? 1 : 0)} help="이 페이지에서만 후기를 숨길 수 있어요." />
              <details className="more" style={{ marginBottom: 8 }}>
                <summary>후기 표시 설정 <span className="muted" style={{ fontWeight: 400 }}>(섹션 제목 · 기준일 · 안내문 · 움직임)</span></summary>
                <div className="more-body">
                  <div className="grid-2">
                    <Field id="f-reviews_title" label="섹션 제목" shared max={60} value={p.reviews_title} onChange={sp('reviews_title')} />
                    <Field id="f-reviews_as_of" label="기준일" shared value={p.reviews_as_of} onChange={sp('reviews_as_of')} placeholder="2026.11.18" help="안내문의 {기준일} 자리에 들어가요." />
                  </div>
                  <Field id="f-reviews_note" label="안내문" shared textarea max={400} value={p.reviews_note || REVIEW_NOTE_DEFAULT} onChange={sp('reviews_note')} help={<><b>{'{상품명}'}</b>, <b>{'{기준일}'}</b>은 자동으로 바뀌어요.</>} />
                  <Toggle id="f-reviews_autoplay" label="자동으로 흘러가기" shared on={!!p.reviews_autoplay} onChange={(on) => sp('reviews_autoplay')(on ? 1 : 0)} help="끄면 후기를 위아래로 나열해요. 켜도 방문자가 멈춤 버튼으로 세울 수 있어요(웹 접근성)." />
                  {!!p.reviews_autoplay && <div className="field"><span className="lbl">흐르는 속도</span><div className="radio-cards">
                    {([[9, '느리게', '천천히 읽기 좋아요'], [6, '보통', '권장'], [4, '빠르게', '후기가 많을 때']] as const).map(([sec, t, d]) => (
                      <label key={sec} className="radio-card"><input type="radio" name="reviews_speed" checked={p.reviews_speed === sec} onChange={() => sp('reviews_speed')(sec)} /><b>{t}</b><span>{d} · 후기 1개당 {sec}초</span></label>
                    ))}</div></div>}
                </div>
              </details>
              <span className="lbl" style={{ display: 'block', marginBottom: 10 }}>후기 목록<SharedChip /></span>
              <Repeater rows={reviews as (Review & Record<string, string>)[]} onChange={dirtyWrap(setReviews)} fields={REVIEW_FIELDS} max={20} addLabel="후기 추가" itemLabel="후기" blank={{ body: '', meta: '' }} />
            </div>}
          </section>

          {/* 6 FAQ */}
          <section className="card" id="sec-faq">
            <div className="card-head"><div><h2><span className="card-num">6</span>자주 묻는 질문 <em className="req">필수</em></h2><p>가입 후기 아래에 펼치는 목록으로 보여요. 최소 1개 · 최대 10개 (3개 이상 권장).</p></div></div>
            <Repeater rows={faqs as (Faq & Record<string, string>)[]} onChange={dirtyWrap(setFaqs)} fields={FAQ_FIELDS} max={10} addLabel="FAQ 추가" itemLabel="FAQ" blank={{ question: '', answer: '' }} />
            <div style={{ marginTop: 16 }}><Toggle id="f-faq_schema" label="FAQPage::AI 검색에 FAQ 알려 주기" on={!!v.faq_schema} onChange={(on) => sv('faq_schema')(on ? 1 : 0)} help="켜 두면 질문·답변이 AI 답변에 인용되기 쉬워져요." /></div>
          </section>

          {/* 7 유의문구 */}
          <section className="card" id="sec-notice">
            <div className="card-head"><div><h2><span className="card-num">7</span>유의문구 · 준법 확인필</h2><p>페이지 맨 아래 ‘필수 유의사항’ 영역이에요. 예금자보호 문구와 모든 상품 공통 문구는 <Link className="link" to="/admin/settings">공통 설정</Link>에서 고쳐요.</p></div></div>
            <div className="grid-2">
              <Field id="f-compliance_number" label="준법감시인 확인필 번호" need="ad" shared value={p.compliance_number} onChange={sp('compliance_number')} placeholder="예: 준법감시인 확인필 제2026-0000호" help="페이지 맨 아래에 굵게 표시돼요." />
              <Field id="f-approval_number" label="협회 심의필 번호" shared value={p.approval_number} onChange={sp('approval_number')} help="필요한 경우에만 넣어요." />
            </div>
            <Field id="f-product_notice_lines" label="항상 보이는 문구 (한 줄에 하나)" need="none" shared textarea rows={3} value={p.notice_lines} onChange={sp('notice_lines')} placeholder="※ 가입 후 91일째부터 보장됩니다." />
            <Field id="f-product_notice_conditional" label="보장 표현별 추가 문구" shared textarea value={p.notice_conditional} onChange={sp('notice_conditional')} help="일반암·유사암 같은 표현을 쓰면 정의 문구를 여기에 넣어요." />
            <Field id="f-product_notice_expandable" label="‘펼치기’ 안에 접어 둘 설명" shared textarea value={p.notice_expandable} onChange={sp('notice_expandable')} help="필수가 아닌 설명만. 비우면 ‘펼치기’ 버튼이 사라져요." />
            <details className="more" open={!!v.notice_override}>
              <summary>이 페이지만 다른 유의문구 쓰기</summary>
              <div className="more-body">
                <Toggle id="f-notice_override" label="이 페이지만 다른 문구 쓰기" on={!!v.notice_override} onChange={(on) => {
                  setV((o) => ({ ...o, notice_override: on ? 1 : 0, ...(on && !o.notice_lines && !o.notice_conditional && !o.notice_expandable && { notice_lines: p.notice_lines, notice_conditional: p.notice_conditional, notice_expandable: p.notice_expandable }) })); setDirty(true)
                }} help="켜면 위 상품 문구 대신 아래 문구가 이 페이지에만 쓰여요." />
                {!!v.notice_override && <div style={{ marginTop: 12 }}>
                  <Field id="f-notice_lines" label="항상 보이는 문구 (이 페이지 전용)" need="none" textarea rows={3} value={v.notice_lines} onChange={sv('notice_lines')} />
                  <Field id="f-notice_conditional" label="보장 표현별 추가 문구 (이 페이지 전용)" need="none" textarea value={v.notice_conditional} onChange={sv('notice_conditional')} />
                  <Field id="f-notice_expandable" label="‘펼치기’ 안에 접어 둘 설명 (이 페이지 전용)" need="none" textarea value={v.notice_expandable} onChange={sv('notice_expandable')} />
                </div>}
              </div>
            </details>
          </section>

          {/* 8 검색·공유 */}
          <section className="card" id="sec-seo">
            <div className="card-head"><div><h2><span className="card-num">8</span>검색·공유 문구</h2><p>검색 결과와 카톡 공유에 보이는 문구예요. 페이지 화면에는 안 보여요.</p></div></div>
            <AutofillBar />
            <div className="mgroup">
              <div className="mgroup-head"><b>검색 결과</b><span>구글·네이버에 이렇게 보여요</span></div>
              <div className="serp"><div className="serp-site"><i>B</i><div>{db.settings.og_site_name || db.settings.brand_name}<small>{origin} › {p.slug}</small></div></div>
                <div className="serp-title">{meta.title}</div><div className="serp-desc">{meta.description || '설명이 비어 있어요'}</div></div>
              <Field id="f-seo_title" label="title::제목" max={80} rec={[SEO_TITLE_RANGE[0], SEO_TITLE_RANGE[1]]} value={v.seo_title} onChange={sv('seo_title')} autofilled={af('seo_title')} placeholder={`비우면: 첫 화면 제목 | 상품명 | ${db.settings.brand_name}`} help={`${SEO_TITLE_RANGE[1]}자 이내면 잘리지 않아요.`} />
              <Field id="f-seo_description" label="meta description::설명" need="req" textarea max={SEO_DESC_RANGE[1]} rec={[SEO_DESC_RANGE[0], SEO_DESC_RANGE[1]]} value={v.seo_description} onChange={sv('seo_description')} autofilled={af('seo_description')} placeholder="상품명 + 무엇을 보장하는지 + 이 페이지에서 알 수 있는 것" help={<>{SEO_DESC_RANGE[0]}~{SEO_DESC_RANGE[1]}자 · <b>심의 받은 표현만</b></>} />
            </div>
            <details className="mgroup is-fold" open={af('og_title') || af('og_description') || undefined}>
              <summary className="mgroup-head"><b>카카오톡·SNS 공유</b><span>비우면 검색 결과 문구를 그대로 써요</span></summary>
              <div className="mgroup-body">
                <div className="share"><div className="share-img" style={meta.image ? { backgroundImage: `url(${meta.image})` } : undefined}>{meta.image ? '' : '공유 이미지 없음'}</div>
                  <div className="share-body"><b>{meta.ogTitle}</b><p>{meta.ogDesc}</p><small>{origin}</small></div></div>
                <Field id="f-og_title" label="og:title::공유 제목" max={80} rec={[0, 40]} value={v.og_title} onChange={sv('og_title')} autofilled={af('og_title')} placeholder="비우면 검색 결과 제목" />
                <Field id="f-og_description" label="og:description::공유 설명" textarea max={200} rec={[0, 80]} value={v.og_description} onChange={sv('og_description')} autofilled={af('og_description')} placeholder="비우면 검색 결과 설명" help={<>공유 이미지는 <Link className="link" to="/admin/settings">공통 설정</Link>에서 바꿔요.</>} />
              </div>
            </details>
            <div className="mgroup">
              <div className="mgroup-head"><b>검색 노출</b><span>광고 전용 페이지는 끄고, 상품마다 대표 페이지 하나만 켜요</span></div>
              <Toggle id="f-robots_index" label="meta robots::검색엔진·AI에 노출" on={!!v.robots_index} onChange={(on) => sv('robots_index')(on ? 1 : 0)} help="끄면 검색에 안 나와요. 광고로 들어온 사람만 보는 페이지면 꺼 두세요." />
              {!!v.robots_index && siblingsIndexed.length > 0 && <div className="callout is-warn" style={{ margin: '8px 0 0' }}><Icon name="info" /><div>같은 상품의 <b>{siblingsIndexed.map((s) => s.label || s.slug).join(', ')}</b>도 켜져 있어요. 대표 페이지 하나만 켜는 걸 권장해요.</div></div>}
              <details className="more is-sub">
                <summary>대표 주소 (canonical) <span className="muted" style={{ fontWeight: 400 }}>보통 비워 둬요</span></summary>
                <div className="more-body">
                  <Field id="f-canonical_url" label="canonical::대표 주소" type="url" value={v.canonical_url} onChange={sv('canonical_url')} placeholder={'비우면: ' + siteOrigin(db.settings) + publicPath(p, v)} help={<>실서버 주소는 <Link className="link" to="/admin/settings">공통 설정 › 기준 도메인</Link>에서 정해요.</>} />
                </div>
              </details>
            </div>
          </section>

          {/* 9 AI 검색용 정보 */}
          <section className="card" id="sec-schema">
            <div className="card-head"><div><h2><span className="card-num">9</span>AI 검색용 정보</h2><p>AI가 “어느 회사의 어떤 보험”인지 알아듣게 하는 정보예요. 페이지 화면에는 안 보여요.</p></div></div>
            <AutofillBar />
            {!v.robots_index && <div className="callout is-warn"><Icon name="info" /><div>검색 노출이 꺼져 있어서(noindex) 지금은 AI가 수집하지 않아요.</div></div>}
            <div className="mgroup">
              <div className="mgroup-head"><b>이 상품<SharedChip /></b><span>같은 상품의 모든 페이지에 함께 적용돼요</span></div>
              {!!p.schema_product && <div id="schemaProductBox">
                <Field id="f-schema_category" label="category::보험 종류" need="req" max={60} value={p.schema_category} onChange={sp('schema_category')} autofilled={af('schema_category')} placeholder="예: 암보험, 정기보험, 실손보험" />
                <Field id="f-schema_description" label="description::상품 설명" textarea max={500} rec={[0, 150]} value={p.schema_description} onChange={sp('schema_description')} autofilled={af('schema_description')} placeholder="비우면 핵심 정보 요약을 써요" help="“무엇을 보장하나요?”에 대한 답을 상품명을 넣어 한두 문장으로" />
              </div>}
              <Toggle id="f-schema_product" label="FinancialProduct::보험 상품 정보 내보내기" on={!!p.schema_product} onChange={(on) => sp('schema_product')(on ? 1 : 0)} />
            </div>
            <div className="mgroup">
              <div className="mgroup-head"><b>이 페이지</b></div>
              <Field id="f-schema_keywords" label="keywords::핵심 키워드" need="req" max={300} value={v.schema_keywords} onChange={sv('schema_keywords')} autofilled={af('schema_keywords')} placeholder="예: 암보험, 암진단비, 비갱신형" help="쉼표로 3~6개 · 본문에 실제로 나오는 말로" />
            </div>
            <details className="mgroup is-fold">
              <summary className="mgroup-head"><b>자동으로 나가는 정보</b><span>{autoList.filter((a) => a[2]).length}개 나가는 중 · 회사·사이트·이동 경로는 <Link className="link" to="/admin/settings">공통 설정</Link>에서</span></summary>
              <div className="mgroup-body"><ul className="sb-auto">
                {autoList.map(([type, label, on, where, to]) => (
                  <li key={type} className={on ? 'is-on' : 'is-off'}><span className="sb-dot" aria-hidden="true" /><code className="tagname">{type}</code><b>{label}</b><span className={'pill ' + (on ? 'is-live' : 'is-off')}>{on ? '나가는 중' : '꺼짐'}</span>
                    {to ? <a className="link" href={'#' + to} onClick={(e) => { e.preventDefault(); jump(to) }}>{where}</a> : <Link className="link" to="/admin/settings">{where}</Link>}</li>
                ))}
              </ul></div>
            </details>
            <details className="mgroup is-fold">
              <summary className="mgroup-head"><b>코드 보기</b><span>실제로 페이지 &lt;head&gt;에 들어가는 JSON-LD (개발 담당자용)</span></summary>
              <div className="mgroup-body">
                <div className="json-bar"><span className="json-state">{meta.schemaTypes.join(' · ')}</span>
                  <button type="button" className="btn is-sm is-white" onClick={() => navigator.clipboard?.writeText(JSON.stringify(meta.jsonld, null, 2)).then(() => toast('JSON-LD를 복사했어요.'))}><Icon name="copy" />복사</button></div>
                <pre className="code-out">{JSON.stringify(meta.jsonld, null, 2)}</pre>
              </div>
            </details>
          </section>

          <div className="savebar"><span className="savebar-msg">{dirty ? '저장하지 않은 변경이 있어요' : '마지막 저장 ' + new Date(v0.updated_at).toLocaleString('ko-KR', { month: 'long', day: 'numeric', hour: '2-digit', minute: '2-digit' })}</span><button className="btn is-primary" type="submit">저장하기</button></div>
        </form>

        <aside className="side-panel" aria-label="미리보기와 점검">
          <LivePreview id={v.id} frame={frame} setFrame={(f) => { setFrame(f); link.refit() }} frameRef={link.frameRef} now={link.now}>
            <details className="lp-check"><summary><ChecksPanel checks={checks} compact /><span className="lp-more">자세히</span></summary>
              <div className="lp-check-body"><ChecksPanel checks={checks} onJump={jump} /><p className="muted">입력 중인 내용 기준으로 점검해요.</p></div></details>
          </LivePreview>
        </aside>
      </div>
    </>
  )
}

function LivePreview({ id, frame, setFrame, frameRef, now, children }: { id: number; frame: 390 | 1280; setFrame: (f: 390 | 1280) => void; frameRef: React.RefObject<HTMLIFrameElement | null>; now: NowState; children: React.ReactNode }) {
  const box = useRef<HTMLDivElement>(null)
  const [scale, setScale] = useState(1)
  useEffect(() => {
    const el = box.current; if (!el) return
    const fit = () => setScale(Math.min(1, el.clientWidth / frame))
    fit(); const ro = new ResizeObserver(fit); ro.observe(el); return () => ro.disconnect()
  }, [frame])
  return (
    <div className="lp card">
      <div className="lp-bar"><b>미리보기</b><span className="lp-seg" role="group" aria-label="화면 크기">
        <button type="button" aria-pressed={frame === 390} onClick={() => setFrame(390)}>모바일</button>
        <button type="button" aria-pressed={frame === 1280} onClick={() => setFrame(1280)}>PC</button></span></div>
      <div className={'lp-now' + (now.mode === 'on' ? ' is-on' : now.mode === 'hidden' ? ' is-hidden-area' : '')} aria-live="polite"><span className="lp-dot" /><span>{now.text}</span></div>
      <div className="lp-frame" ref={box}>
        <iframe ref={frameRef} src={`${BASE}preview/${id}`} title="페이지 미리보기 (입력 내용이 바로 반영돼요)" style={{ width: frame, height: `${100 / scale}%`, transform: `scale(${scale})` }} />
      </div>
      <p className="lp-hint"><Icon name="info" /><span>입력하는 즉시 반영돼요(저장 전). 미리보기에서 영역을 누르면 그 입력칸으로 이동해요.</span></p>
      {children}
    </div>
  )
}
