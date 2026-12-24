export class ApiError extends Error {
  status: number
  errors: Record<string, string[]>

  constructor(status: number, message: string, errors: Record<string, string[]> = {}) {
    super(message)
    this.status = status
    this.errors = errors
  }
}

function csrfToken(): string {
  return document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? ''
}

export interface RequestOptions {
  method?: 'GET' | 'POST' | 'PUT' | 'DELETE'
  body?: FormData | Record<string, unknown>
  signal?: AbortSignal
}

/**
 * Talks to the regular admin endpoints in their JSON mode. PUT/DELETE go out
 * as POST with `_method`, like a browser form would.
 */
export async function api<T>(url: string, options: RequestOptions = {}): Promise<T> {
  const method = options.method ?? 'GET'
  const headers: Record<string, string> = {
    Accept: 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
    'X-CSRF-TOKEN': csrfToken(),
  }

  let body: BodyInit | undefined

  if (options.body instanceof FormData) {
    body = options.body
    if (method !== 'POST') {
      body.append('_method', method)
    }
  } else if (options.body) {
    headers['Content-Type'] = 'application/json'
    body = JSON.stringify(method === 'POST' ? options.body : { ...(options.body as object), _method: method })
  }

  const response = await fetch(url, {
    method: method === 'GET' ? 'GET' : 'POST',
    headers: method !== 'GET' && !(options.body instanceof FormData) && !body
      ? { ...headers, 'X-HTTP-Method-Override': method }
      : headers,
    body: method !== 'GET' && !body ? new URLSearchParams({ _method: method }) : body,
    credentials: 'same-origin',
    signal: options.signal,
  })

  if (response.status === 401 || response.status === 419) {
    window.location.reload()
    throw new ApiError(response.status, 'Session expired')
  }

  const text = await response.text()
  let data: unknown = null

  try {
    data = text ? JSON.parse(text) : null
  } catch {
    data = null
  }

  if (!response.ok) {
    const payload = (data ?? {}) as { message?: string; errors?: Record<string, string[]> }
    throw new ApiError(response.status, payload.message ?? response.statusText, payload.errors ?? {})
  }

  return data as T
}

export function buildQuery(params: Record<string, string | number | null | undefined>): string {
  const search = new URLSearchParams()

  Object.entries(params).forEach(([key, value]) => {
    if (value !== null && value !== undefined && value !== '') {
      search.set(key, String(value))
    }
  })

  const out = search.toString()

  return out ? `?${out}` : ''
}
