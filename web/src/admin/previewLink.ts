// 편집 화면 ↔ 미리보기 연결 — PHP 버전 public/assets/admin.js 의 MAP/show()·CLICK/jumpTo() 를 옮김
// · 입력칸을 누르면: 미리보기에서 그 영역에 파란 테두리 + 그 위치로 스크롤 + "지금 편집 중" 표시
// · 미리보기에서 영역을 누르면: 해당 입력칸으로 스크롤·커서 이동
// 미리보기 내용 자체는 초안(writeDraft)으로 다시 그려지므로 여기서는 위치 표시와 이동만 맡는다.
import { useCallback, useEffect, useRef, useState } from 'react'

type Spec = { sel?: string; label: string; hidden?: string; row?: boolean; flip?: boolean; open?: boolean; expand?: boolean; pause?: boolean }
export type NowState = { text: string; mode: 'idle' | 'on' | 'hidden' }

const HIDDEN_SEO = '검색엔진·AI만 읽는 데이터라 페이지 화면에는 보이지 않아요'
// 키: 입력칸 id · 반복 입력은 "구역id:칸 순서"
const MAP: Record<string, Spec> = {
  'f-label': { label: '', hidden: '페이지 이름은 관리자 목록에서만 보여요' },
  'f-product_slug': { label: '', hidden: '상품 영문 주소는 페이지 주소(URL)에만 쓰여요' },
  'f-slug': { label: '', hidden: '페이지 영문 주소는 페이지 주소(URL)에만 쓰여요' },
  'f-life_stage_id': { label: '', hidden: '성과 분석 ID는 화면에 보이지 않아요' },
  'f-sort_order': { label: '', hidden: '목록 순서는 관리자 목록에서만 쓰여요' },
  'sec-ads:0': { label: '', hidden: '광고 문구는 일치도 점수용이라 화면에 보이지 않아요' },
  'sec-ads:1': { label: '', hidden: '광고 문구는 일치도 점수용이라 화면에 보이지 않아요' },
  'sec-ads:2': { label: '', hidden: '광고 문구는 일치도 점수용이라 화면에 보이지 않아요' },
  'f-product_name': { sel: '.product-name', label: '헤더 오른쪽 상품명 · 첫 화면 라벨' },
  theme_color: { sel: '.hero-band', label: '포인트 컬러 · 첫 화면 배경·질문 번호·카드 뒷면' },
  'f-hero_title': { sel: '#heroTitle', label: '첫 화면 제목 (h1)' },
  'f-hero_subtitle': { sel: '.hero-sub', label: '첫 화면 부제목' },
  'f-image': { sel: '.hero-visual', label: '메인 이미지' },
  'f-image_alt': { sel: '.hero-visual', label: '메인 이미지 · 설명 (화면낭독기가 읽어요)' },
  'f-calculation_url': { sel: '.cta-top', label: '계산 버튼 4곳의 이동 주소' },
  'sec-cards:0': { sel: '.flip-card', row: true, label: '질문 카드 {n} · 앞면 질문' },
  'sec-cards:1': { sel: '.flip-card', row: true, flip: true, label: '질문 카드 {n} · 뒷면 답변' },
  'sec-cards:2': { sel: '.flip-card', row: true, flip: true, label: '질문 카드 {n} · 뒷면 조건(작은 글씨)' },
  'f-key_summary': { sel: '.summary', label: '핵심 정보 요약' },
  'f-reviews_enabled': { sel: '.reviews', label: '가입 후기 영역' },
  'f-show_reviews': { sel: '.reviews', label: '가입 후기 · 이 페이지 표시' },
  'f-reviews_title': { sel: '#reviewsTitle', label: '가입 후기 · 섹션 제목' },
  'f-reviews_as_of': { sel: '.reviews-note', label: '가입 후기 · 안내문 기준일' },
  'f-reviews_note': { sel: '.reviews-note', label: '가입 후기 · 안내문' },
  'f-reviews_autoplay': { sel: '.reviews-stage', label: '가입 후기 · 자동 흐름' },
  reviews_speed: { sel: '.reviews-stage', label: '가입 후기 · 흐르는 속도' },
  'sec-reviews:0': { sel: '.rv-list:not(.rv-clone) .rv-item', row: true, pause: true, label: '가입 후기 {n}' },
  'sec-reviews:1': { sel: '.rv-list:not(.rv-clone) .rv-item', row: true, pause: true, label: '가입 후기 {n} · 작성자 정보' },
  'sec-faq:0': { sel: '.faq-item', row: true, open: true, label: '자주 묻는 질문 {n} · 질문' },
  'sec-faq:1': { sel: '.faq-item', row: true, open: true, label: '자주 묻는 질문 {n} · 답변' },
  'f-faq_schema': { sel: '#faqList', label: 'FAQ 전체 · 검색·AI용 데이터(화면 모양은 같아요)' },
  'f-compliance_number': { sel: '.notice-approval', label: '페이지 맨 아래 · 준법감시인 확인필 번호' },
  'f-approval_number': { sel: '.notice-approval', label: '페이지 맨 아래 · 협회 심의필 번호' },
  'f-product_notice_lines': { sel: '.notice-always', label: '필수 유의사항 · 항상 보이는 문구' },
  'f-product_notice_conditional': { sel: '.notice-always', label: '필수 유의사항 · 추가 문구' },
  'f-product_notice_expandable': { sel: '.notice', expand: true, label: '필수 유의사항 · ‘펼치기’ 안 설명' },
  'f-notice_override': { sel: '.notice', label: '필수 유의사항 (이 페이지 전용)' },
  'f-notice_lines': { sel: '.notice-always', label: '필수 유의사항 · 항상 보이는 문구 (이 페이지 전용)' },
  'f-notice_conditional': { sel: '.notice-always', label: '필수 유의사항 · 추가 문구 (이 페이지 전용)' },
  'f-notice_expandable': { sel: '.notice', expand: true, label: '필수 유의사항 · ‘펼치기’ 안 설명 (이 페이지 전용)' },
  'f-seo_title': { label: '', hidden: '검색 결과 제목은 페이지 안에 보이지 않아요. 왼쪽 ‘검색 결과’ 미리보기에서 확인하세요' },
  'f-seo_description': { label: '', hidden: '검색 설명은 페이지 안에 보이지 않아요. 왼쪽 ‘검색 결과’ 미리보기에서 확인하세요' },
  'f-og_title': { label: '', hidden: '공유 제목은 카톡·SNS 공유 때만 보여요' },
  'f-og_description': { label: '', hidden: '공유 설명은 카톡·SNS 공유 때만 보여요' },
  'f-robots_index': { label: '', hidden: '검색 노출 설정은 검색엔진만 읽는 설정이에요' },
  'f-canonical_url': { label: '', hidden: '대표 주소는 검색엔진만 읽는 설정이에요' },
  'f-schema_product': { label: '', hidden: HIDDEN_SEO },
  'f-schema_category': { label: '', hidden: HIDDEN_SEO },
  'f-schema_description': { label: '', hidden: HIDDEN_SEO },
  'f-schema_keywords': { label: '', hidden: HIDDEN_SEO },
}

// 미리보기 영역 → 입력칸 (앞에서부터 먼저 맞는 것, 입력칸 후보는 화면에 있는 첫 번째)
const CLICK: [string, string[]][] = [
  ['.cta, .float-cta', ['f-calculation_url']],
  ['#heroTitle', ['f-hero_title']], ['.hero-sub', ['f-hero_subtitle']], ['.hero-visual', ['f-image']],
  ['.product-name, .eyebrow', ['f-product_name']],
  ['.summary', ['f-key_summary']],
  ['#reviewsTitle', ['f-reviews_title']], ['.reviews-note', ['f-reviews_note']], ['.rv-toggle', ['f-reviews_autoplay']],
  ['.notice-approval', ['f-compliance_number']],
  ['.notice-more', ['f-notice_expandable', 'f-product_notice_expandable']],
  ['.notice', ['f-notice_lines', 'f-product_notice_lines']],
]
const ROW_HIT: [string, string, string][] = [   // 미리보기 반복 영역, 편집 구역, 목록 선택자
  ['.flip-card', 'sec-cards', '.flip-card'],
  ['.faq-item', 'sec-faq', '.faq-item'],
  ['.rv-item', 'sec-reviews', '.rv-item'],
]

const FRAME_CSS = '.lp-mark{outline:3px solid #3182F6!important;outline-offset:4px;border-radius:14px;box-shadow:0 0 0 9999px rgba(15,23,42,.18)!important;z-index:45;transition:outline-color .2s}.lp-mark:not(.float-cta){position:relative}'
  + '.lp-hover{outline:2px dashed #3182F6!important;outline-offset:3px;border-radius:12px;cursor:pointer}'
  + '.is-preview [data-cta-no]::after{display:none}'

const IDLE: NowState = { text: '입력칸을 누르면 바뀌는 위치를 보여 드려요', mode: 'idle' }
const fieldsOf = (row: Element) => [...row.querySelectorAll<HTMLElement>('input, textarea, select')]

/** 입력칸 → MAP 키와 몇 번째 행인지 */
function keyOf(el: HTMLElement): { key: string; n: number } | null {
  const row = el.closest('.rp-row')
  if (row && row.parentElement) {
    const secId = el.closest('[id^="sec-"]')?.id
    return secId ? { key: `${secId}:${fieldsOf(row).indexOf(el)}`, n: [...row.parentElement.children].indexOf(row) } : null
  }
  if (el.id && MAP[el.id]) return { key: el.id, n: 0 }
  if (el.closest('.color-field')) return { key: 'theme_color', n: 0 }
  if ((el as HTMLInputElement).name && MAP[(el as HTMLInputElement).name]) return { key: (el as HTMLInputElement).name, n: 0 }
  return null
}

export function usePreviewLink() {
  const frameRef = useRef<HTMLIFrameElement>(null)
  const formRef = useRef<HTMLFormElement>(null)
  const [now, setNow] = useState<NowState>(IDLE)
  const cur = useRef<{ key: string; n: number } | null>(null)
  const flipped = useRef<Set<Element>>(new Set())

  const doc = () => { try { return frameRef.current?.contentDocument ?? null } catch { return null } }

  // 미리보기 안에서만 스크롤 (scrollIntoView 는 바깥 관리자 화면까지 움직임)
  const frameScroll = (d: Document, el: Element) => {
    const w = d.defaultView; if (!w) return
    const r = el.getBoundingClientRect()
    w.scrollTo({ top: Math.max(0, r.top + w.scrollY - Math.max(0, (w.innerHeight - r.height) / 2)), behavior: 'instant' })
  }

  /** 지금 편집 중인 칸에 맞는 미리보기 영역 표시 · scroll=false 면 테두리만 다시 붙임(타이핑 중 다시 그려졌을 때) */
  const mark = useCallback((scroll: boolean) => {
    const c = cur.current, d = doc()
    if (!c) return
    const m = MAP[c.key]; if (!m) return
    const label = m.label.replace('{n}', String(c.n + 1))
    if (m.hidden) { d?.querySelectorAll('.lp-mark').forEach((x) => x.classList.remove('lp-mark')); setNow({ text: m.hidden, mode: 'hidden' }); return }
    if (!d || !m.sel) return
    const list = d.querySelectorAll(m.sel), el = m.row ? list[c.n] : list[0]
    d.querySelectorAll('.lp-mark').forEach((x) => { if (x !== el) x.classList.remove('lp-mark') })
    flipped.current.forEach((x) => { if (x !== el || !m.flip) { x.classList.remove('is-flipped'); flipped.current.delete(x) } })
    if (!el) { setNow({ text: label + ' — 내용을 채우거나 켜면 미리보기에 나타나요', mode: 'hidden' }); return }
    if (m.flip && !el.classList.contains('is-flipped')) { el.classList.add('is-flipped'); flipped.current.add(el) }
    if (m.open && el.tagName === 'DETAILS') (el as HTMLDetailsElement).open = true
    if (m.expand) { const more = d.getElementById('noticeMore'); if (more) more.hidden = false }
    if (m.pause) d.querySelector('.rv-track')?.classList.add('is-static')
    el.classList.add('lp-mark')
    if (scroll) frameScroll(d, el)
    setNow({ text: '지금 편집 중 · ' + label, mode: 'on' })
  }, [])

  const show = useCallback((el: HTMLElement) => {
    const k = keyOf(el); if (!k) return
    const form = formRef.current
    form?.querySelectorAll('.is-editing').forEach((x) => x.classList.remove('is-editing'))
    ;(el.closest('.rp-row') || el.closest('.field') || el.closest('.switch-row'))?.classList.add('is-editing')
    cur.current = k
    mark(true)
  }, [mark])

  /** 미리보기에서 누른 곳 → 입력칸으로 */
  const jumpTo = useCallback((f: HTMLElement) => {
    f.closest('details')?.setAttribute('open', '')
    f.scrollIntoView({ behavior: 'instant', block: 'center' })
    f.focus({ preventScroll: true })
    show(f)
    const holder = f.closest('.rp-row') || f.closest('.field') || f.closest('.switch-row')
    if (holder) { holder.classList.remove('is-flash'); void (holder as HTMLElement).offsetWidth; holder.classList.add('is-flash') }
  }, [show])

  const hit = useCallback((target: EventTarget | null): { el: Element; to: HTMLElement } | null => {
    const node = target as Element | null
    const form = formRef.current
    // iframe 안 요소는 다른 창의 Element 라 instanceof 로는 못 거름
    if (!form || !node || typeof (node as Element).closest !== 'function') return null
    if (!node.closest('.cta, .float-cta')) {
      for (const [sel, sec, listSel] of ROW_HIT) {
        const el = node.closest(sel); if (!el || !el.parentElement) continue
        const n = [...el.parentElement.querySelectorAll(':scope > ' + listSel)].indexOf(el)
        const row = form.querySelectorAll(`#${sec} .rp-row`)[n]; if (!row) continue
        const inputs = fieldsOf(row)
        const to = sel === '.flip-card' && node.closest('.face.back') ? inputs[1] : inputs[0]
        if (to) return { el, to }
      }
    }
    for (const [sel, ids] of CLICK) {
      const el = node.closest(sel); if (!el) continue
      const to = ids.map((id) => document.getElementById(id)).find(Boolean)
      if (to) return { el, to }
    }
    return null
  }, [])

  // 미리보기 iframe 이 열릴 때마다 클릭·마우스오버 연결
  useEffect(() => {
    const frame = frameRef.current; if (!frame) return
    let cleanup = () => {}
    const onLoad = () => {
      cleanup()
      const d = doc(); if (!d) return
      const st = d.createElement('style'); st.textContent = FRAME_CSS; d.head.appendChild(st)
      flipped.current.clear()
      const over = (e: Event) => {
        const h = hit(e.target)
        d.querySelectorAll('.lp-hover').forEach((x) => { if (x !== h?.el) x.classList.remove('lp-hover') })
        h?.el.classList.add('lp-hover')
      }
      const click = (e: Event) => {
        const t = e.target as Element | null
        if (t?.closest?.('a[href]')) e.preventDefault()   // 미리보기 안에서는 다른 페이지로 이동하지 않음
        const h = hit(e.target); if (!h) return
        e.preventDefault(); e.stopPropagation()
        jumpTo(h.to)
      }
      d.addEventListener('mouseover', over)
      d.addEventListener('click', click, true)
      cleanup = () => { d.removeEventListener('mouseover', over); d.removeEventListener('click', click, true) }
      if (cur.current) setTimeout(() => mark(true), 150)   // 미리보기 앱이 그려진 뒤
    }
    frame.addEventListener('load', onLoad)
    if (frame.contentDocument?.readyState === 'complete') onLoad()
    return () => { frame.removeEventListener('load', onLoad); cleanup() }
  }, [hit, jumpTo, mark])

  // 편집 칸 포커스 → 미리보기 표시 · 입력 중에는 다시 그려진 미리보기에 테두리 다시 붙이기
  useEffect(() => {
    const form = formRef.current; if (!form) return
    let t = 0
    const focus = (e: Event) => { if (e.target instanceof HTMLElement && e.target.matches('input, textarea, select')) show(e.target) }
    const input = () => { clearTimeout(t); t = window.setTimeout(() => mark(false), 80) }
    form.addEventListener('focusin', focus)
    form.addEventListener('change', focus)
    form.addEventListener('input', input)
    return () => { form.removeEventListener('focusin', focus); form.removeEventListener('change', focus); form.removeEventListener('input', input); clearTimeout(t) }
  }, [show, mark])

  /** PC/모바일 전환 뒤 위치 다시 맞추기 */
  const refit = useCallback(() => { setTimeout(() => mark(true), 120) }, [mark])

  return { frameRef, formRef, now, refit }
}
