import { useState, type ReactNode } from 'react'
import { Header, type Crumb } from './Header'
import { Sidebar } from './Sidebar'

const STORAGE_KEY = 'minio.admin.nav'

function initialNavOpen(): boolean {
  if (window.matchMedia('(max-width: 1024px)').matches) {
    return false
  }

  try {
    return localStorage.getItem(STORAGE_KEY) !== 'closed'
  } catch {
    return true
  }
}

export function Layout({ crumbs, children }: { crumbs: Crumb[]; children: ReactNode }) {
  const [navOpen, setNavOpen] = useState(initialNavOpen)

  const toggle = (open: boolean) => {
    setNavOpen(open)

    try {
      localStorage.setItem(STORAGE_KEY, open ? 'open' : 'closed')
    } catch {
      /* storage can be unavailable */
    }
  }

  return (
    <div className="app" data-nav={navOpen ? 'open' : 'closed'}>
      <Sidebar open={navOpen} onToggle={() => toggle(!navOpen)} />
      <div className="app__main">
        <Header crumbs={crumbs} onMenu={() => toggle(!navOpen)} />
        <main className="app__content" id="admin-main-content">
          {children}
        </main>
      </div>
    </div>
  )
}
