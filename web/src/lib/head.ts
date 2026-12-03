// <head> 관리 — 화면마다 필요한 CSS 와 메타 태그·JSON-LD 를 넣고 뺀다 (SPA 라서 직접 관리)
import { useEffect } from 'react'
import { BASE } from './core'

/** 화면 묶음(랜딩·관리자)마다 다른 CSS 를 쓴다: 둘을 동시에 넣으면 서로 덮어써서 */
export function useStylesheet(file: string) {
  useEffect(() => {
    const link = document.createElement('link')
    link.rel = 'stylesheet'
    link.href = BASE + 'css/' + file
    document.head.appendChild(link)
    return () => { link.remove() }
  }, [file])
}

export interface HeadTags { title: string; description: string; robots: string; canonical: string; ogTitle: string; ogDesc: string; image: string; siteName: string; jsonld: unknown }

export function useHead(h: HeadTags | null) {
  useEffect(() => {
    if (!h) return
    document.title = h.title
    const els: HTMLElement[] = []
    const meta = (attr: 'name' | 'property', key: string, content: string) => {
      if (!content) return
      const m = document.createElement('meta'); m.setAttribute(attr, key); m.content = content; document.head.appendChild(m); els.push(m)
    }
    meta('name', 'description', h.description)
    meta('name', 'robots', h.robots)
    meta('property', 'og:type', 'website'); meta('property', 'og:locale', 'ko_KR'); meta('property', 'og:site_name', h.siteName)
    meta('property', 'og:title', h.ogTitle); meta('property', 'og:description', h.ogDesc); meta('property', 'og:url', h.canonical); meta('property', 'og:image', h.image)
    meta('name', 'twitter:card', h.image ? 'summary_large_image' : 'summary')
    const link = document.createElement('link'); link.rel = 'canonical'; link.href = h.canonical; document.head.appendChild(link); els.push(link)
    const ld = document.createElement('script'); ld.type = 'application/ld+json'; ld.textContent = JSON.stringify(h.jsonld); document.head.appendChild(ld); els.push(ld)
    return () => els.forEach((e) => e.remove())
  }, [h ? JSON.stringify(h) : ''])
}
