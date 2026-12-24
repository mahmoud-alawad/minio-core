import {
  createContext,
  useCallback,
  useContext,
  useEffect,
  useMemo,
  useState,
  type AnchorHTMLAttributes,
  type MouseEvent,
  type ReactNode,
} from 'react'

interface RouterState {
  path: string
  search: string
  navigate: (to: string, options?: { replace?: boolean }) => void
}

const RouterContext = createContext<RouterState | null>(null)

/** A tiny History-API router: the admin has few screens and no need for a library. */
export function Router({ children }: { children: ReactNode }) {
  const [location, setLocation] = useState({
    path: window.location.pathname,
    search: window.location.search,
  })

  useEffect(() => {
    const onPop = () =>
      setLocation({ path: window.location.pathname, search: window.location.search })

    window.addEventListener('popstate', onPop)

    return () => window.removeEventListener('popstate', onPop)
  }, [])

  const navigate = useCallback((to: string, options: { replace?: boolean } = {}) => {
    const url = new URL(to, window.location.origin)
    const warning = leaveGuard?.()

    if (warning && (url.pathname !== window.location.pathname || options.replace !== true) && !window.confirm(warning)) {
      return
    }

    if (options.replace) {
      window.history.replaceState(null, '', url)
    } else {
      window.history.pushState(null, '', url)
    }

    setLocation({ path: url.pathname, search: url.search })
    window.scrollTo(0, 0)
  }, [])

  const value = useMemo(() => ({ ...location, navigate }), [location, navigate])

  return <RouterContext.Provider value={value}>{children}</RouterContext.Provider>
}

let leaveGuard: (() => string | null) | null = null

/** Registers a check run before in-app navigation; returning a message asks the user to confirm leaving. */
export function setLeaveGuard(guard: (() => string | null) | null): void {
  leaveGuard = guard
}

export function useRouter(): RouterState {
  const value = useContext(RouterContext)

  if (!value) {
    throw new Error('Router is missing')
  }

  return value
}

export function useSearchParams(): URLSearchParams {
  const { search } = useRouter()

  return useMemo(() => new URLSearchParams(search), [search])
}

export function Link({
  to,
  onClick,
  children,
  ...rest
}: { to: string } & AnchorHTMLAttributes<HTMLAnchorElement>) {
  const { navigate } = useRouter()

  const handle = (event: MouseEvent<HTMLAnchorElement>) => {
    onClick?.(event)

    if (
      event.defaultPrevented ||
      event.button !== 0 ||
      event.metaKey ||
      event.ctrlKey ||
      event.shiftKey ||
      rest.target === '_blank'
    ) {
      return
    }

    event.preventDefault()
    navigate(to)
  }

  return (
    <a href={to} onClick={handle} {...rest}>
      {children}
    </a>
  )
}
