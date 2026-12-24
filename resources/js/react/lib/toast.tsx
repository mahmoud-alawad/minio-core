import { createContext, useCallback, useContext, useState, type ReactNode } from 'react'
import { Icon } from '../components/Icon'

type Kind = 'success' | 'error' | 'info'

interface Toast {
  id: number
  kind: Kind
  message: string
}

const ToastContext = createContext<(kind: Kind, message: string) => void>(() => {})

let counter = 0

export function ToastProvider({ children }: { children: ReactNode }) {
  const [toasts, setToasts] = useState<Toast[]>([])

  const push = useCallback((kind: Kind, message: string) => {
    const id = ++counter

    setToasts((current) => [...current, { id, kind, message }])
    window.setTimeout(() => setToasts((current) => current.filter((t) => t.id !== id)), 5000)
  }, [])

  return (
    <ToastContext.Provider value={push}>
      {children}
      <div className="toasts" role="region" aria-live="polite">
        {toasts.map((toast) => (
          <div key={toast.id} className={`toast toast--${toast.kind}`} role="status">
            <Icon name={toast.kind === 'error' ? 'alert' : 'check'} size={16} />
            <span>{toast.message}</span>
            <button
              type="button"
              className="toast__close"
              aria-label="Close"
              onClick={() => setToasts((current) => current.filter((t) => t.id !== toast.id))}
            >
              <Icon name="x" size={14} />
            </button>
          </div>
        ))}
      </div>
    </ToastContext.Provider>
  )
}

export function useToast() {
  const push = useContext(ToastContext)

  return {
    success: (message: string) => push('success', message),
    error: (message: string) => push('error', message),
    info: (message: string) => push('info', message),
  }
}
