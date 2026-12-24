import { createContext, useContext } from 'react'

export interface FormContextValue {
  locale: string
  errors: Record<string, string[]>
  disabled: boolean
  files: Record<string, File>
  setFile: (path: string, file: File | null) => void
  removed: Set<string>
  setRemoved: (path: string, remove: boolean) => void
  /** Library items picked instead of uploading a file. */
  mediaIds: Record<string, number>
  setMediaId: (path: string, id: number | null) => void
}

export const FormContext = createContext<FormContextValue | null>(null)

export function useForm(): FormContextValue {
  const value = useContext(FormContext)

  if (!value) {
    throw new Error('FormContext is missing')
  }

  return value
}

/** Laravel reports errors under dotted paths ("content.blocks.0.data.title.it"). */
export function errorAt(errors: Record<string, string[]>, path: string, locale: string): string | undefined {
  const exact = [path, `${path}.${locale}`].find((key) => errors[key])

  if (exact) {
    return errors[exact][0]
  }

  const nested = Object.keys(errors).find((key) => key.startsWith(`${path}.`))

  return nested ? errors[nested][0] : undefined
}
