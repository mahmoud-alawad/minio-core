import { createContext, useContext } from 'react'
import type { Bootstrap } from './types'

const BootstrapContext = createContext<Bootstrap | null>(null)

export const BootstrapProvider = BootstrapContext.Provider

export function useApp(): Bootstrap {
  const value = useContext(BootstrapContext)

  if (!value) {
    throw new Error('Bootstrap data is missing')
  }

  return value
}

export function readBootstrap(): Bootstrap {
  const element = document.getElementById('minio-admin-bootstrap')

  return JSON.parse(element?.textContent ?? '{}') as Bootstrap
}

/** Public URL of a stored upload path (absolute URLs pass through). */
export function useMediaUrl() {
  const { mediaBase } = useApp()

  return (path: string): string => (/^(https?:)?\/\//.test(path) || path.startsWith('data:') ? path : `${mediaBase}${path.replace(/^\//, '')}`)
}

/** Translates a dotted key from the `admin` language file, with `:name` replacements. */
export function useT() {
  const { strings, extraStrings } = useApp()

  const lookup = (source: unknown, key: string): unknown =>
    key.split('.').reduce<unknown>((node, part) => (node && typeof node === 'object' ? (node as Record<string, unknown>)[part] : undefined), source)

  return (key: string, replace: Record<string, string | number> = {}): string => {
    const hit = lookup(strings, key)
    const found = typeof hit === 'string' ? hit : lookup(extraStrings, key)

    let text = typeof found === 'string' ? found : key.split('.').pop()!.replace(/_/g, ' ')

    Object.entries(replace)
      .sort(([a], [b]) => b.length - a.length)
      .forEach(([name, value]) => {
      text = text.replaceAll(`:${name}`, String(value))
    })

    return text
  }
}
