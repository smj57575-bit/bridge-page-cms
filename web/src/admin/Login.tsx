// 로그인 (데모: admin / admin1234 — 브라우저 안에서만 확인하는 표시용 로그인)
import { useState } from 'react'
import { useNavigate } from 'react-router'
import { useDb } from '../data/db'
import { asset } from '../lib/core'
import { useStylesheet } from '../lib/head'
import { setAuthed } from './AdminLayout'
import { Icon } from './ui'

export function Login() {
  useStylesheet('admin.css')
  const s = useDb().settings
  const nav = useNavigate()
  const [u, setU] = useState('admin'), [p, setP] = useState(''), [err, setErr] = useState('')
  return (
    <div className="login">
      <form className="card" onSubmit={(e) => { e.preventDefault(); if (u === 'admin' && p === 'admin1234') { setAuthed(true); nav('/admin') } else setErr('아이디 또는 비밀번호가 맞지 않아요.') }}>
        <img className="login-ci" src={asset(s.brand_logo_path)} alt={s.brand_logo_alt} />
        <h1>브릿지페이지 관리자</h1>
        <p>광고 랜딩 페이지를 만들고 관리해요.</p>
        <div className="callout"><Icon name="info" /><div><b>데모 계정</b> admin / admin1234<br />바꾼 내용은 이 브라우저에만 저장돼요.</div></div>
        {err && <div className="callout is-error" role="alert"><Icon name="alert" /><div>{err}</div></div>}
        <div className="field"><label className="lbl" htmlFor="u">아이디</label><input id="u" value={u} onChange={(e) => setU(e.target.value)} autoComplete="username" /></div>
        <div className="field"><label className="lbl" htmlFor="pw">비밀번호</label><input id="pw" type="password" value={p} onChange={(e) => setP(e.target.value)} autoComplete="current-password" placeholder="admin1234" /></div>
        <button className="btn is-primary" type="submit">로그인</button>
      </form>
    </div>
  )
}
