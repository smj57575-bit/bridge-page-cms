// 주소 → 화면 연결. GitHub Pages 하위 경로(/bridge-page-cms/)에서도 동작하도록 basename 사용
import { createBrowserRouter } from 'react-router'
import { AdminLayout } from './admin/AdminLayout'
import { Editor } from './admin/Editor'
import { Home } from './admin/Home'
import { Login } from './admin/Login'
import { Pages } from './admin/Pages'
import { Settings } from './admin/Settings'
import { PreviewPage } from './site/PreviewPage'
import { SitePage } from './site/SitePage'

export const router = createBrowserRouter([
  { path: '/', element: <SitePage /> },
  { path: '/preview/:id', element: <PreviewPage /> },
  { path: '/admin/login', element: <Login /> },
  { path: '/admin', element: <AdminLayout />, children: [
    { index: true, element: <Home /> },
    { path: 'pages', element: <Pages /> },
    { path: 'pages/:id', element: <Editor /> },
    { path: 'settings', element: <Settings /> },
  ] },
  { path: '*', element: <SitePage /> },
], { basename: import.meta.env.BASE_URL.replace(/\/$/, '') || '/' })
