// 랜딩(브릿지페이지) 화면 — PHP 버전 public/index.php 와 같은 HTML 구조·클래스 (bridge.css 를 그대로 씀)
// 제목 계층: h1(첫 화면 제목) › h2(구역) › h3(카드·FAQ 질문), 유의사항은 <main> 밖 <footer>
import { useEffect, useRef, useState, type CSSProperties } from 'react'
import { asset, isPlaceholder, productBase, reviewNote, themeVars, type Page } from '../lib/core'

const ph = (s?: string) => (isPlaceholder(s) ? ' ph' : '')
const ctaProps = (href: string) => (href ? { href, target: '_blank', rel: 'noopener' } : { role: 'link', tabIndex: 0, 'aria-disabled': true })

function FlipCard({ i, q, a, cond, cta, href }: { i: number; q: string; a: string; cond: string; cta: string; href: string }) {
  const [on, setOn] = useState(false)
  const back = useRef<HTMLDivElement>(null), btn = useRef<HTMLButtonElement>(null)
  const id = `card_0${i + 1}`
  useEffect(() => { (on ? back.current : null)?.focus({ preventScroll: true }) }, [on])
  return (
    <article className={'flip-card' + (on ? ' is-flipped' : '')} data-card-id={id}>
      <div className="flip-inner">
        <div className="face front" id={`${id}-front`} inert={on ? true : undefined} aria-hidden={on || undefined}>
          <span className="q-chip" aria-hidden="true">Q{i + 1}</span>
          <h3 className="flip-h"><button ref={btn} className="flip-btn" type="button" aria-expanded={on} aria-controls={`${id}-back`} onClick={() => setOn(true)}><span className={'flip-q' + ph(q)}>{q}</span></button></h3>
          <span className="flip-hint" aria-hidden="true">답변 확인 <svg viewBox="0 0 20 20" width="16" height="16" aria-hidden="true"><path d="M16 10a6 6 0 1 1-2-4.5M16 3v3.5h-3.5" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" /></svg></span>
        </div>
        <div ref={back} className="face back" id={`${id}-back`} role="group" aria-label="답변" tabIndex={-1} inert={!on ? true : undefined} aria-hidden={!on || undefined}
          onClick={(e) => { if (!(e.target as HTMLElement).closest('a, button')) { setOn(false); btn.current?.focus() } }}>
          <div className="back-text">
            <p className={'back-a' + ph(a)}>{a}</p>
            {cond && <p className={'back-cond' + ph(cond)}>{cond}</p>}
            <button className="back-btn" type="button" aria-label="앞으로 돌아가기" title="앞으로 돌아가기" onClick={() => { setOn(false); btn.current?.focus() }}>
              <svg viewBox="0 0 20 20" width="18" height="18" aria-hidden="true"><path d="M16 10a6 6 0 1 1-2-4.5M16 3v3.5h-3.5" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" /></svg>
            </button>
          </div>
          <a className={'cta cta-card' + (href ? '' : ' is-demo')} data-cta={id} data-cta-no={i + 2} {...ctaProps(href)} style={{ whiteSpace: 'pre-line' }}>{cta}</a>
        </div>
      </div>
    </article>
  )
}

function Reviews({ page }: { page: Page }) {
  const { product: p, reviews } = page
  const auto = !!p.reviews_autoplay && reviews.length > 1
  const [userPaused, setUserPaused] = useState(false)
  const [hover, setHover] = useState(false)
  const [inView, setInView] = useState(true)
  const vp = useRef<HTMLDivElement>(null)
  useEffect(() => {
    if (!vp.current || !('IntersectionObserver' in window)) return
    const io = new IntersectionObserver((es) => setInView(es[0].isIntersecting), { threshold: 0.1 })
    io.observe(vp.current); return () => io.disconnect()
  }, [])
  const paused = userPaused || hover || !inView
  return (
    <section className="band band-gray reviews" aria-labelledby="reviewsTitle">
      <div className="wrap">
        <div className="sec-head">
          <h2 id="reviewsTitle">{p.reviews_title || '가입 후기'}</h2>
          {reviews.length > 0 && <p className="reviews-note">{reviewNote(p)}</p>}
        </div>
        <div className="reviews-stage">
          {auto && (
            <button type="button" className="rv-toggle" title={userPaused ? '움직임 재생' : '움직임 멈춤'} aria-pressed={userPaused} onClick={() => setUserPaused(!userPaused)}>
              <svg className="ic-pause" viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path d="M8 5v14M16 5v14" stroke="currentColor" strokeWidth="2.4" strokeLinecap="round" fill="none" /></svg>
              <svg className="ic-play" viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path d="M8 5l11 7-11 7z" fill="currentColor" /></svg>
              <span className="sr-only">{userPaused ? '움직임 재생' : '움직임 멈춤'}</span>
            </button>
          )}
          <div className="rv-viewport" ref={vp} onMouseEnter={() => setHover(true)} onMouseLeave={() => setHover(false)} onTouchStart={() => setHover(true)} onTouchEnd={() => setHover(false)}>
            <div className={'rv-track' + (auto ? '' : ' is-static') + (paused ? ' is-paused' : '')} style={{ '--rv-duration': `${Math.max(12, reviews.length * (p.reviews_speed || 6))}s` } as CSSProperties}>
              {reviews.length ? (auto ? [false, true] : [false]).map((clone) => (
                <ul key={String(clone)} className={'rv-list' + (clone ? ' rv-clone' : '')} aria-hidden={clone || undefined} inert={clone ? true : undefined}>
                  {reviews.map((r, i) => (
                    <li key={i} className="rv-item"><span className="rv-quote" aria-hidden="true">“</span><blockquote className="rv-bq"><p className="rv-text">{r.body}</p></blockquote><p className="rv-meta">{r.meta}</p></li>
                  ))}
                </ul>
              )) : <p className="rv-empty"><span className="ph">[추후 제공: 가입 후기]</span></p>}
            </div>
          </div>
        </div>
      </div>
    </section>
  )
}

export function Landing({ page, preview = false }: { page: Page; preview?: boolean }) {
  const { settings: set, product: p, variant: v, cards, faqs, notice, cta } = page
  const [noticeOpen, setNoticeOpen] = useState(false)
  const base = productBase(p.name)
  const logo = asset(set.brand_logo_path)
  useEffect(() => {
    document.body.className = preview ? 'is-preview' : ''
    Object.entries(themeVars(p.theme_color)).forEach(([k, val]) => document.documentElement.style.setProperty(k, val))
  }, [p.theme_color, preview])

  return (
    <>
      <header className={'site-header' + (set.header_layout === 'inline' ? ' is-inline' : '')}>
        <div className="wrap header-in">
          <span className="brand">{logo ? <img className="brand-logo" src={logo} alt={set.brand_logo_alt || set.brand_name} width={600} height={160} /> : set.brand_name}</span>
          <span className="product-name">{p.name}</span>
        </div>
      </header>
      <main>
        <section className="hero-band" aria-labelledby="heroTitle">
          <div className="wrap top-grid">
            <div className="hero">
              <div className="hero-text">
                <span className="eyebrow">{p.name}</span>
                <h1 id="heroTitle" className={ph(v.hero_title).trim()}>{v.hero_title}</h1>
                <p className={'hero-sub' + ph(v.hero_subtitle)}>{v.hero_subtitle}</p>
              </div>
              <figure className="hero-visual">
                {v.image_path
                  ? <img src={asset(v.image_path)} alt={isPlaceholder(v.image_alt) ? '' : v.image_alt} width={400} height={400} fetchPriority="high" />
                  : <div className="hero-ph" role="img" aria-label="맞춤 비주얼 이미지 자리"><span>맞춤 비주얼 이미지</span></div>}
              </figure>
            </div>
            <div className="side">
              <a className={'cta cta-top' + (cta.href ? '' : ' is-demo')} data-cta="top" data-cta-no={1} {...ctaProps(cta.href)}>
                <span>{cta.top}</span>
                <svg className="cta-arrow" viewBox="0 0 20 20" width="20" height="20" aria-hidden="true"><path d="M7 4l6 6-6 6" fill="none" stroke="currentColor" strokeWidth="2.2" strokeLinecap="round" strokeLinejoin="round" /></svg>
              </a>
              <h2 className="side-title">{base} 궁금한 점</h2>
              <p className="side-hint">눌러서 답변을 확인하세요</p>
              <div className="cards">
                {cards.map((c, i) => <FlipCard key={i} i={i} q={c.question} a={c.answer} cond={c.conditions} cta={cta.card} href={cta.href} />)}
              </div>
            </div>
          </div>
        </section>

        <section className="band band-summary" aria-labelledby="summaryTitle">
          <div className="wrap"><div className="summary">
            <h2 id="summaryTitle" className="summary-label">{base} 핵심 정보</h2>
            <p id="keySummary" className={ph(v.key_summary).trim()}>{v.key_summary}</p>
          </div></div>
        </section>

        {page.showReviews && <Reviews page={page} />}

        {faqs.length > 0 && (
          <section className="band faq" aria-labelledby="faqTitle">
            <div className="wrap narrow">
              <div className="sec-head"><h2 id="faqTitle">{base} 자주 묻는 질문</h2></div>
              <div id="faqList">
                {faqs.map((f, i) => (
                  <details key={i} className="faq-item" data-faq-id={`faq_0${i + 1}`}>
                    <summary><span className="faq-q-mark" aria-hidden="true">Q</span><h3 className={'faq-q' + ph(f.question)}>{f.question}</h3></summary>
                    <div className={'faq-a' + ph(f.answer)} style={{ whiteSpace: 'pre-line' }}>{f.answer}</div>
                  </details>
                ))}
              </div>
            </div>
          </section>
        )}
      </main>

      <footer className="band band-gray notice-band" aria-labelledby="noticeTitle">
        <div className="wrap"><div className="notice">
          <div className="notice-head">
            <h2 id="noticeTitle">필수 유의사항</h2>
            {notice.expandable.length > 0 && (
              <button className="notice-toggle" type="button" aria-expanded={noticeOpen} aria-controls="noticeMore" onClick={() => setNoticeOpen(!noticeOpen)}>
                <span className="notice-toggle-label">{noticeOpen ? '접기' : '펼치기'}</span>
                <svg className="chev" viewBox="0 0 20 20" width="18" height="18" aria-hidden="true"><path d="M5 7.5l5 5 5-5" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" /></svg>
              </button>
            )}
          </div>
          <div className="notice-always">
            <div className="notice-dp">
              {set.deposit_logo_path ? <img className="dp-img" src={asset(set.deposit_logo_path)} alt={set.deposit_logo_alt} width={300} height={194} loading="lazy" /> : <span className="dp-logo ph">[예금자보호 로고]</span>}
              <p>{set.deposit_text}</p>
            </div>
            {notice.lines.map((l, i) => <p key={i} className={ph(l).trim()}>{l}</p>)}
          </div>
          {notice.expandable.length > 0 && <div className="notice-more" id="noticeMore" hidden={!noticeOpen}>{notice.expandable.map((l, i) => <p key={i} className={ph(l).trim()}>{l}</p>)}</div>}
          <p className="notice-approval">{notice.approval.map((l, i) => <span key={i} className={ph(l).trim()}>{l}</span>)}</p>
        </div></div>
      </footer>

      <a className={'float-cta' + (cta.href ? '' : ' is-demo')} data-cta="floating" data-cta-no={cards.length + 2} aria-label={cta.floatingAria} {...ctaProps(cta.href)}>
        <svg viewBox="0 0 24 24" width="26" height="26" aria-hidden="true"><rect x="5" y="3" width="14" height="18" rx="2.5" fill="none" stroke="currentColor" strokeWidth="1.8" /><rect x="8" y="6" width="8" height="3.2" rx=".8" fill="currentColor" /><circle cx="9" cy="13" r="1.1" fill="currentColor" /><circle cx="12" cy="13" r="1.1" fill="currentColor" /><circle cx="15" cy="13" r="1.1" fill="currentColor" /><circle cx="9" cy="17" r="1.1" fill="currentColor" /><circle cx="12" cy="17" r="1.1" fill="currentColor" /><circle cx="15" cy="17" r="1.1" fill="currentColor" /></svg>
        <span className="float-label">{cta.floating}</span>
      </a>
    </>
  )
}
