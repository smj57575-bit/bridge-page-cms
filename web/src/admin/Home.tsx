// 홈 — 게시 중인 페이지 수, 지금 확인할 일, 사용 순서 안내
import { Link } from 'react-router'
import { useDb } from '../data/db'
import { checksSummary, findPage, pageChecks } from '../lib/core'
import { PageHead } from './AdminLayout'
import { Icon } from './ui'

export function Home() {
  const db = useDb()
  const rows = db.variants.map((v) => {
    const p = db.products.find((x) => x.id === v.product_id)!
    const page = findPage(db, p.slug, v.slug, true)!
    return { p, v, sum: checksSummary(pageChecks(page)), live: !!(p.is_active && v.is_active) }
  })
  const todo = rows.filter((r) => r.sum.error || r.sum.warn).sort((a, b) => Number(b.live) - Number(a.live) || b.sum.error - a.sum.error)
  return (
    <>
      <PageHead title="안녕하세요, 관리자님" desc="광고 랜딩 페이지 현황이에요. 데모라서 방문·클릭 숫자는 없어요." actions={<Link className="btn is-primary" to="/admin/pages"><Icon name="pages" />페이지 관리</Link>} />
      <div className="stats">
        <div className="stat"><span>게시 중인 페이지</span><b>{rows.filter((r) => r.live).length}<small> / {rows.length}개</small></b></div>
        <div className="stat"><span>상품</span><b>{db.products.length}</b><small>보종</small></div>
        <div className="stat"><span>공개 가능</span><b>{rows.filter((r) => !r.sum.error).length}</b><small>필수 칸을 다 채운 페이지</small></div>
        <div className="stat is-accent"><span>필수 남음</span><b>{rows.filter((r) => r.sum.error).length}</b><small>공개하려면 채워야 하는 페이지</small></div>
      </div>
      <div className="grid-2" style={{ gap: 16, alignItems: 'start' }}>
        <section className="card"><div className="card-head"><div><h2>지금 확인할 일</h2><p>게시 전에 채우거나 고치면 좋은 페이지예요.</p></div></div>
          <div className="todo">
            {todo.length ? todo.map(({ p, v, sum, live }) => (
              <Link key={v.id} to={`/admin/pages/${v.id}`}>
                <span className={'todo-ic is-' + (sum.error ? 'error' : 'warn')}><Icon name={sum.error ? 'alert' : 'info'} /></span>
                <span><b>{p.name} · {v.label || v.slug}</b><small>필수 {sum.error}개 · 권장 {sum.warn}개 · {live ? '게시 중' : '비공개'}</small></span>
                <span className="go"><Icon name="back" /></span>
              </Link>
            )) : <div className="empty"><b>모두 준비됐어요</b></div>}
          </div>
        </section>
        <section className="card"><div className="card-head"><div><h2>이렇게 쓰면 돼요</h2><p>배너 광고 하나에 페이지 하나를 연결해요.</p></div></div>
          <ol style={{ margin: 0, paddingLeft: 20, display: 'grid', gap: 10 }}>
            <li><b>상품 만들기</b> — 이름과 영문 주소만 정하면 바로 페이지 편집으로 넘어가요.</li>
            <li><b>페이지 편집에서 채우기</b> — 오른쪽 미리보기에 바로 보여요. 저장은 언제든 돼요.</li>
            <li><b>빈 칸 자동 채우기</b> — 8·9번 검색·AI 칸 초안을 한 번에.</li>
            <li><b>필수를 다 채우면 공개</b> — 페이지 관리 목록의 스위치로 켜요.</li>
          </ol>
        </section>
      </div>
    </>
  )
}
