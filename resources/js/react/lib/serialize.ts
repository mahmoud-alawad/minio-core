import type { FieldDef, FieldValue } from './types'

export interface SerializeContext {
  files: Record<string, File>
  removed: Set<string>
  mediaIds?: Record<string, number>
  /** Locale being edited: translatable uploads are posted as `name[locale]`. */
  locale?: string
}

/** "content.blocks.0.title" -> "content[blocks][0][title]" (what the server expects). */
export function bracketName(path: string): string {
  const [head, ...rest] = path.split('.')

  return head + rest.map((part) => `[${part}]`).join('')
}

type Block = { id?: string; type: string; data?: Record<string, FieldValue> }

/**
 * Appends one field (recursively for repeaters and content builders) to the
 * form body, mirroring the input names the Blade admin posts.
 */
export function appendField(body: FormData, path: string, field: FieldDef, value: FieldValue, ctx: SerializeContext): void {
  const key = bracketName(path)
  const type = field.input_type

  if (type === 'image' || type === 'file') {
    const removed = ctx.removed.has(path)

    if (ctx.files[path]) {
      body.append(field.translatable && ctx.locale ? `${key}[${ctx.locale}]` : key, ctx.files[path])
    }

    if (ctx.mediaIds?.[path]) {
      body.append(`${key}_media_id`, String(ctx.mediaIds[path]))
    }

    if (removed) {
      body.append(`${key}_remove`, '1')
    }

    if (path.includes('.') && type === 'image') {
      body.append(`${key}_path`, removed || typeof value !== 'string' ? '' : value)
    }

    return
  }

  if (type === 'repeater') {
    const rows = Array.isArray(value) ? (value as Record<string, FieldValue>[]) : []

    rows.forEach((row, index) =>
      (field.subfields as FieldDef[] | undefined)?.forEach((sub) =>
        appendField(body, `${path}.${index}.${sub.name}`, sub, row?.[sub.name], ctx),
      ),
    )

    return
  }

  if (type === 'gallery') {
    const items = Array.isArray(value) ? (value as { path?: string }[]) : []

    items.forEach((item, index) => {
      const itemPath = `${path}.${index}`

      body.append(`${bracketName(itemPath)}[path]`, item.path ?? '')

      if (ctx.files[itemPath]) {
        body.append(`${bracketName(itemPath)}[file]`, ctx.files[itemPath])
      }
    })

    return
  }

  if (type === 'conditions') {
    const rows = Array.isArray(value) ? (value as { field?: string; operator?: string; value?: string }[]) : []

    rows.forEach((row, index) => {
      body.append(`${key}[${index}][field]`, row.field ?? '')
      body.append(`${key}[${index}][operator]`, row.operator ?? '==')
      body.append(`${key}[${index}][value]`, row.value ?? '')
    })

    return
  }

  if (type === 'content_builder') {
    const content = (value ?? {}) as { mode?: string; rich_text?: Record<string, string>; builder?: Record<string, { html?: string; css?: string; project?: string }>; blocks?: Block[] }
    const blockTypes = (field.block_types as { key: string; fields: FieldDef[] }[] | undefined) ?? []

    body.append(`${key}[mode]`, content.mode === 'blocks' || content.mode === 'builder' ? content.mode : 'rich_text')
    Object.entries(content.rich_text ?? {}).forEach(([locale, html]) => body.append(`${key}[rich_text][${locale}]`, html ?? ''))

    Object.entries(content.builder ?? {}).forEach(([locale, page]) => {
      body.append(`${key}[builder][${locale}][html]`, page.html ?? '')
      body.append(`${key}[builder][${locale}][css]`, page.css ?? '')
      body.append(`${key}[builder][${locale}][project]`, page.project ?? '')
    })

    ;(content.blocks ?? []).forEach((block, index) => {
      const blockType = blockTypes.find((candidate) => candidate.key === block.type)

      body.append(`${key}[blocks][${index}][type]`, block.type)
      body.append(`${key}[blocks][${index}][id]`, block.id ?? '')
      blockType?.fields.forEach((sub) =>
        appendField(body, `${path}.blocks.${index}.data.${sub.name}`, sub, block.data?.[sub.name], ctx),
      )
    })

    return
  }

  if (field.translatable) {
    Object.entries((value as Record<string, unknown> | null) ?? {}).forEach(([locale, text]) =>
      body.append(`${key}[${locale}]`, text === null || text === undefined ? '' : String(text)),
    )

    return
  }

  if (Array.isArray(value)) {
    value.forEach((item) => body.append(`${key}[]`, String(item)))

    if (value.length === 0 && type !== 'checkboxes') {
      body.append(key, '')
    }

    return
  }

  if (type === 'checkbox') {
    if (value && String(value) !== '0') {
      body.append(key, String(field.value ?? 1))
    }

    return
  }

  if (type === 'password' && (value === null || value === undefined || value === '')) {
    return
  }

  if (type === 'toggle') {
    const checkedValue = field.checked_value ?? 1
    const on = value === true || String(value ?? '') === String(checkedValue)

    if (on) {
      body.append(key, String(checkedValue))
    } else if (field.unchecked_value !== null && field.unchecked_value !== undefined) {
      body.append(key, String(field.unchecked_value))
    }

    return
  }

  body.append(key, value === null || value === undefined ? '' : String(value))
}

export function buildFormData(fields: FieldDef[], values: Record<string, FieldValue>, ctx: SerializeContext): FormData {
  const body = new FormData()

  fields.forEach((field) => appendField(body, field.name, field, values[field.name], ctx))

  return body
}
