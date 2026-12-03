// 공통 설정 — 모든 상품·모든 페이지에 똑같이 쓰는 값 (브랜드·버튼 문구·공통 유의문구·회사 정보·스키마 스위치)
import { useState } from 'react'
import { update, useDb } from '../data/db'
import type { Settings as S } from '../data/types'
import { PageHead } from './AdminLayout'
import { Field, Icon, Toggle, useToast } from './ui'

export function Settings() {
  const db = useDb()
  const toast = useToast()
  const [s, setS] = useState<S>(db.settings)
  const [errors, setErrors] = useState<string[]>([])
  const f = (k: keyof S) => (v: string) => setS({ ...s, [k]: v })
  const b = (k: keyof S) => (on: boolean) => setS({ ...s, [k]: on ? '1' : '0' })
  const save = () => {
    const e: string[] = []
    if (!s.brand_name.trim()) e.push('브랜드명을 입력해 주세요.')
    if (!s.cta_top || !s.cta_card || !s.cta_floating) e.push('계산 버튼 기본 문구 3곳을 모두 입력해 주세요.')
    if (s.site_url && !/^https?:\/\/[^/\s]+$/i.test(s.site_url.replace(/\/$/, ''))) e.push('기준 도메인은 https://도메인 형식으로, 뒤에 경로 없이 입력해 주세요.')
    if (s.org_schema === '1' && (!s.org_legal_name || !s.org_url)) e.push('회사 정보를 켰다면 법인명과 회사 대표 사이트를 입력해 주세요.')
    setErrors(e)
    if (e.length) return
    update((d) => { d.settings = { ...s, site_url: s.site_url.replace(/\/$/, '') } })
    toast('공통 설정을 저장했어요. 모든 페이지에 바로 반영됐어요.')
  }
  return (
    <>
      <PageHead title="공통 설정" desc="모든 상품·페이지에 함께 적용돼요. 여기 있는 값은 이 화면에서만 바꿀 수 있어요." />
      {errors.length > 0 && <div className="callout is-error" role="alert"><Icon name="alert" /><div><b>저장하지 못했어요.</b><ul>{errors.map((m) => <li key={m}>{m}</li>)}</ul></div></div>}
      <div style={{ maxWidth: 900 }}>
        <section className="card" id="sec-brand"><div className="card-head"><div><h2><span className="card-num">1</span>브랜드</h2><p>페이지 맨 위 헤더에 쓰여요. 데모라서 로고 이미지는 예시로 고정이에요.</p></div></div>
          <div className="grid-2">
            <Field id="f-brand_name" label="브랜드명" need="req" max={40} value={s.brand_name} onChange={f('brand_name')} help="로고가 없을 때 글자로 보이고, 페이지 제목에도 쓰여요." />
            <Field id="f-brand_logo_alt" label="img alt::CI 대체텍스트" need="req" max={80} value={s.brand_logo_alt} onChange={f('brand_logo_alt')} />
          </div>
        </section>
        <section className="card" id="sec-cta"><div className="card-head"><div><h2><span className="card-num">2</span>계산 버튼 기본 문구</h2><p>① 상단 큰 버튼 ②③ 카드 뒷면 ④ 오른쪽 아래 동그란 버튼</p></div></div>
          <div className="grid-2">
            <Field id="f-cta_top" label="① 상단 큰 버튼" need="req" max={60} value={s.cta_top} onChange={f('cta_top')} />
            <Field id="f-cta_card" label="②③ 카드 뒷면 버튼 (줄바꿈 가능)" need="req" max={60} textarea value={s.cta_card} onChange={f('cta_card')} />
            <Field id="f-cta_floating" label="④ 동그란 버튼 (아주 짧게)" need="req" max={20} value={s.cta_floating} onChange={f('cta_floating')} />
            <Field id="f-cta_floating_aria" label="aria-label::④ 화면낭독기용 이름" max={60} value={s.cta_floating_aria} onChange={f('cta_floating_aria')} />
          </div>
        </section>
        <section className="card" id="sec-notice"><div className="card-head"><div><h2><span className="card-num">3</span>공통 유의문구</h2><p>모든 페이지 맨 아래에 항상 보여요.</p></div></div>
          <Field id="f-deposit_text" label="예금자보호 문구" textarea rows={4} value={s.deposit_text} onChange={f('deposit_text')} />
          <Field id="f-common_notice" label="모든 상품 공통 문구 (한 줄에 하나)" textarea rows={4} value={s.common_notice} onChange={f('common_notice')} help="상품별 유의문구 아래에 이어서 표시돼요." />
        </section>
        <section className="card" id="sec-seo"><div className="card-head"><div><h2><span className="card-num">4</span>메타 태그 기본값 (SEO·GEO·AEO)</h2><p>검색엔진과 AI 답변엔진이 페이지를 정확히 이해하도록 돕는 기본값이에요.</p></div></div>
          <div className="grid-2">
            <Field id="f-site_url" label="canonical · og:url::기준 도메인" max={200} value={s.site_url} onChange={f('site_url')} placeholder="https://bridge.example.com" help="비우면 지금 접속한 주소를 써요. 실서버 도메인을 넣어 주세요." />
            <Field id="f-og_site_name" label="og:site_name::사이트 이름" max={40} value={s.og_site_name} onChange={f('og_site_name')} />
          </div>
          <Toggle id="f-org_schema" label="Organization::회사 정보 구조화 데이터" on={s.org_schema === '1'} onChange={b('org_schema')} help="회사 이름·로고·대표 사이트를 내보내요." />
          {s.org_schema === '1' && (<>
            <div className="grid-2">
              <Field id="f-org_url" label="url::회사 대표 사이트" need="req" max={200} value={s.org_url} onChange={f('org_url')} />
              <Field id="f-org_legal_name" label="legalName::법인명" need="req" max={100} value={s.org_legal_name} onChange={f('org_legal_name')} />
            </div>
            <Field id="f-org_same_as" label="sameAs::공식 채널 주소 (한 줄에 하나)" textarea rows={3} value={s.org_same_as} onChange={f('org_same_as')} placeholder={'https://blog.example.com\nhttps://www.youtube.com/@example'} help="공식 블로그·유튜브 등. AI가 같은 회사로 연결해요." />
            <Field id="f-org_phone" label="contactPoint::고객센터 번호" max={30} value={s.org_phone} onChange={f('org_phone')} placeholder="예: 1588-0000" />
          </>)}
          <Toggle id="f-website_schema" label="WebSite::사이트 정보 구조화 데이터" on={s.website_schema === '1'} onChange={b('website_schema')} />
          <Toggle id="f-breadcrumb_schema" label="BreadcrumbList::이동 경로 자동 만들기" on={s.breadcrumb_schema === '1'} onChange={b('breadcrumb_schema')} help="모든 페이지에 ‘회사 › 상품 › 페이지 제목’ 이동 경로를 자동으로 내보내요." />
          <Toggle id="f-schema_speakable" label="speakable::핵심 요약·FAQ를 AI 인용 영역으로 지정" on={s.schema_speakable === '1'} onChange={b('schema_speakable')} />
        </section>
        <div className="savebar"><span className="savebar-msg">변경하면 모든 페이지에 바로 반영돼요</span><button className="btn is-primary" type="button" onClick={save}>저장하기</button></div>
      </div>
    </>
  )
}
