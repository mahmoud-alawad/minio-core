import { StrictMode } from 'react'
import { createRoot } from 'react-dom/client'
import './styles/admin.css'
import { App } from './App'
import { BootstrapProvider, readBootstrap } from './lib/app'
import { Router } from './lib/router'
import { LoginView } from './views/LoginView'
import { ToastProvider } from './lib/toast'

const bootstrap = readBootstrap()

document.documentElement.lang = bootstrap.locale
document.documentElement.dir = bootstrap.dir

const root = createRoot(document.getElementById('minio-admin-root')!)

if (bootstrap.guest) {
  root.render(
    <StrictMode>
      <BootstrapProvider value={bootstrap}>
        <LoginView />
      </BootstrapProvider>
    </StrictMode>,
  )
} else {
  root.render(
    <StrictMode>
      <BootstrapProvider value={bootstrap}>
        <Router>
          <ToastProvider>
            <App />
          </ToastProvider>
        </Router>
      </BootstrapProvider>
    </StrictMode>,
  )
}
