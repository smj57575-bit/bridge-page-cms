// 페이지 관리 — 상품별 페이지 목록, 공개 스위치(필수 칸을 다 채워야 켜짐), 준비도, 상품·페이지 추가·복제·삭제
import { useState } from 'react'
import { Link, useNavigate } from 'react-router'
import { newId, update, useDb, variantsOf } from '../data/db'
import type { Product, Variant } from '../data/types'
import { checksSummary, findPage, pageChecks, publicPath, publishIssues } from '../lib/core'
import { PageHead } from './AdminLayout'
import { Icon, Pill, Switch, useToast } from './ui'

const SLUG = /^[A-Za-z0-9_-]{1,40}$/

export function blankVariant(id: number, productId: number, slug: string): Variant {
  return { id, product_id: productId, slug, label: '', life_stage_id: '', hero_title: '', hero_subtitle: '', image_path: '', image_alt: '', key_summary: '',
    seo_title: '', seo_description: '', og_title: '', og_description: '', canonical_url: '', robots_index: 0, faq_schema: 1, schema_keywords: '', ad_copies: [],
    show_reviews: 1, notice_override: 0, notice_lines: '', notice_conditional: '', notice_expandable: '', is_active: 0, sort_order: 0, updated_at: new Date().toISOString() }
}

export function Pages() {
  const db = useDb()
  const toast = useToast()
  const nav = useNavigate()
  const [adding, setAdding] = useState(false)
  const [np, setNp] = useState({ name: '', slug: '' })
  const [err, setErr] = useState('')

  const toggleVariant = (v: Variant, on: boolean) => {
    const p = db.products.find((x) => x.id === v.product_id)!
    const issues = on ? publishIssues(v, p, (db.faqs[v.id] ?? []).length) : []
    if (issues.length) { toast(`‘${v.label || v.slug}’ 페이지는 필수 칸 ${issues.length}개가 비어 있어 공개할 수 없어요: ${issues.map((i) => i[0]).join(' · ')}`, 'error'); return }
    update((d) => { d.variants.find((x) => x.id === v.id)!.is_active = on ? 1 : 0 })
    toast(`‘${v.label || v.slug}’ 페이지를 ${on ? '공개했어요.' : '비공개로 바꿨어요.'}${on && !p.is_active ? ' 상품이 비공개라 아직 방문자에게는 보이지 않아요.' : ''}`)
  }
  const toggleProduct = (p: Product, on: boolean) => {
    if (on) {
      const bad = variantsOf(db, p.id).filter((v) => v.is_active && publishIssues(v, p, (db.faqs[v.id] ?? []).length).length)
      if (bad.length) { toast(`‘${p.name}’ 상품을 공개할 수 없어요. 필수 칸이 빈 페이지가 있어요: ${bad.map((v) => v.label || v.slug).join(', ')}`, 'error'); return }
    }
    update((d) => { d.products.find((x) => x.id === p.id)!.is_active = on ? 1 : 0 })
    toast(`‘${p.name}’ 상품을 ${on ? '공개했어요.' : '비공개로 바꿨어요.'}`)
  }
  const addProduct = () => {
    if (!np.name.trim()) return setErr('상품명을 입력해 주세요.')
    if (!SLUG.test(np.slug)) return setErr('영문 주소는 영문·숫자·-·_ 로 40자 이내여야 해요.')
    if (db.products.some((p) => p.slug === np.slug)) return setErr('같은 영문 주소의 상품이 이미 있어요.')
    let vid = 0
    update((d) => {
      const pid = newId(d); vid = newId(d)
      d.products.push({ id: pid, slug: np.slug, name: np.name.trim(), theme_color: '#FA6600', calculation_url: '', reviews_enabled: 1, reviews_title: '가입 후기', reviews_note: '', reviews_as_of: '', reviews_autoplay: 1, reviews_speed: 6,
        notice_lines: '', notice_conditional: '', notice_expandable: '', approval_number: '', compliance_number: '', schema_product: 1, schema_category: '', schema_description: '', default_variant_id: vid, is_active: 0, sort_order: d.products.length + 1 })
      d.variants.push(blankVariant(vid, pid, 'page-1'))
    })
    setAdding(false); setNp({ name: '', slug: '' }); setErr('')
    toast('상품을 만들었어요. 첫 페이지 내용을 채워 주세요.')
    nav(`/admin/pages/${vid}`)
  }
  const addPage = (p: Product) => {
    let vid = 0
    update((d) => {
      vid = newId(d)
      const taken = d.variants.filter((v) => v.product_id === p.id).map((v) => v.slug)
      let n = taken.length + 1; while (taken.includes(`page-${n}`)) n++
      d.variants.push(blankVariant(vid, p.id, `page-${n}`))
    })
    nav(`/admin/pages/${vid}`)
  }
  const duplicate = (v: Variant) => {
    update((d) => {
      const id = newId(d)
      const taken = d.variants.filter((x) => x.product_id === v.product_id).map((x) => x.slug)
      let slug = v.slug + '-copy'; for (let n = 2; taken.includes(slug); n++) slug = `${v.slug}-copy${n}`
      d.variants.push({ ...structuredClone(v), id, slug, label: (v.label || v.slug) + ' (복제)', is_active: 0, canonical_url: '' })
      d.cards[id] = structuredClone(d.cards[v.id] ?? []); d.faqs[id] = structuredClone(d.faqs[v.id] ?? [])
    })
    toast('페이지를 복제했어요. 비공개 상태예요.')
  }
  const remove = (v: Variant) => {
    if (!window.confirm(`‘${v.label || v.slug}’ 페이지를 삭제할까요?`)) return
    update((d) => { d.variants = d.variants.filter((x) => x.id !== v.id); delete d.cards[v.id]; delete d.faqs[v.id] })
    toast('페이지를 삭제했어요.')
  }
  const removeProduct = (p: Product) => {
    if (!window.confirm(`‘${p.name}’ 상품과 모든 페이지를 삭제할까요?`)) return
    update((d) => { const ids = d.variants.filter((v) => v.product_id === p.id).map((v) => v.id); d.products = d.products.filter((x) => x.id !== p.id); d.variants = d.variants.filter((v) => v.product_id !== p.id); ids.forEach((i) => { delete d.cards[i]; delete d.faqs[i] }); delete d.reviews[p.id] })
    toast('상품을 삭제했어요.')
  }
  const copy = async (url: string) => { try { await navigator.clipboard.writeText(url); toast('광고 주소를 복사했어요.') } catch { window.prompt('주소를 복사해 주세요', url) } }

  return (
    <>
      <PageHead title="페이지 관리" desc="상품(보종)마다 여러 페이지를 만들 수 있어요. 페이지 하나 = 광고 랜딩 주소 하나예요." actions={<button className="btn is-primary" type="button" onClick={() => setAdding(!adding)}><Icon name="plus" />상품 추가</button>} />
      {adding && (
        <section className="card" style={{ maxWidth: 720 }}>
          <div className="card-head"><div><h2>상품 추가</h2><p>이름과 영문 주소만 정하면 돼요. 나머지는 다음 화면에서 채워요.</p></div></div>
          {err && <div className="callout is-error"><Icon name="alert" /><div>{err}</div></div>}
          <div className="grid-2">
            <div className="field is-req"><label className="lbl" htmlFor="np-name">상품명 <em>필수</em></label><input id="np-name" value={np.name} onChange={(e) => setNp({ ...np, name: e.target.value })} placeholder="예: e실손보험 무배당" /></div>
            <div className="field is-req"><label className="lbl" htmlFor="np-slug">상품 영문 주소 <em>필수</em></label><input id="np-slug" value={np.slug} onChange={(e) => setNp({ ...np, slug: e.target.value })} placeholder="e-health" /><p className="help">광고 주소 ?product= 값</p></div>
          </div>
          <button className="btn is-primary" type="button" onClick={addProduct}>상품 만들고 첫 페이지 채우기</button>
        </section>
      )}
      {[...db.products].sort((a, b) => a.sort_order - b.sort_order).map((p) => (
        <section className="card" key={p.id}>
          <div className="prod-head">
            <span className="prod-dot" style={{ background: p.theme_color }} />
            <h2>{p.name}</h2>
            <span className="prod-switch"><Switch on={!!p.is_active} onChange={(on) => toggleProduct(p, on)} label={p.name + ' 상품 공개'} /><Pill live={!!p.is_active} on="상품 공개" off="상품 비공개" /></span>
            <div className="ph-actions"><button className="btn is-sm is-primary" type="button" onClick={() => addPage(p)}><Icon name="plus" />페이지 추가</button><button className="btn is-sm is-white" type="button" onClick={() => removeProduct(p)}>상품 삭제</button></div>
          </div>
          <div className="prow is-head"><span>페이지</span><span>상태</span><span>준비도</span><span /><span /><span /><span /></div>
          {variantsOf(db, p.id).map((v) => {
            const sum = checksSummary(pageChecks(findPage(db, p.slug, v.slug, true)!))
            const url = window.location.origin + publicPath(p, v)
            return (
              <div className="prow" key={v.id}>
                <Link className="prow-title" to={`/admin/pages/${v.id}`}><b>{v.label || v.slug}{p.default_variant_id === v.id && <span className="tag">기본</span>}</b><small>{v.hero_title || '제목 미입력'}</small></Link>
                <span className="prow-status"><Switch on={!!v.is_active} onChange={(on) => toggleVariant(v, on)} label={(v.label || v.slug) + ' 페이지 공개'} /><Pill live={!!(p.is_active && v.is_active)} off={v.is_active ? '상품 비공개' : '비공개'} /></span>
                <span><span className="ready" style={{ color: `var(--${sum.tone === 'error' ? 'red' : 'green'})`, fontSize: 13, fontWeight: 600 }}>{sum.label}</span><span className={'bar is-' + sum.tone}><i style={{ width: sum.score + '%' }} /></span></span>
                <span /><span /><span />
                <span className="prow-actions">
                  <button className="btn is-sm is-white" type="button" onClick={() => copy(url)}><Icon name="copy" />주소</button>
                  <a className="btn is-sm is-white" href={publicPath(p, v)} target="_blank" rel="noopener" aria-label="새 창으로 보기"><Icon name="external" /></a>
                  <button className="btn is-sm is-white" type="button" onClick={() => duplicate(v)}>복제</button>
                  <button className="btn is-sm is-white" type="button" onClick={() => remove(v)} aria-label="삭제"><Icon name="trash" /></button>
                  <Link className="btn is-sm" to={`/admin/pages/${v.id}`}><Icon name="edit" />편집</Link>
                </span>
              </div>
            )
          })}
        </section>
      ))}
    </>
  )
}
