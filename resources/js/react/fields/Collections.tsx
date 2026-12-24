import { Icon } from '../components/Icon'
import { Button } from '../components/ui'
import { useMediaUrl, useT } from '../lib/app'
import type { FieldDef, FieldValue } from '../lib/types'
import { useForm } from './context'

interface GalleryItem {
  path?: string
}

/** A list of images: existing ones keep their path, new ones carry a file. */
export function Gallery({
  field,
  value,
  path,
  onChange,
}: {
  field: FieldDef
  value: FieldValue
  path: string
  onChange: (value: FieldValue) => void
}) {
  const t = useT()
  const mediaUrl = useMediaUrl()
  const form = useForm()
  const items: GalleryItem[] = Array.isArray(value) ? (value as unknown[]).map((item) => (typeof item === 'string' ? { path: item } : (item as GalleryItem))) : []

  const remove = (index: number) => {
    // Files are keyed by position: shift the ones after the removed item.
    items.forEach((_, position) => {
      if (position >= index) {
        form.setFile(`${path}.${position}`, null)
      }
    })
    onChange(items.filter((_, position) => position !== index))
  }

  return (
    <div className="field">
      <span className="field__label">{field.label}</span>
      <div className="gallery">
        {items.map((item, index) => (
          <div className="gallery__item" key={`${index}-${item.path ?? 'new'}`}>
            {item.path ? <img src={mediaUrl(item.path)} alt="" className="gallery__thumb" /> : null}
            {item.path ? null : (
              <input
                type="file"
                accept={(field.accept as string | undefined) ?? 'image/*'}
                disabled={form.disabled}
                onChange={(event) => form.setFile(`${path}.${index}`, event.target.files?.[0] ?? null)}
              />
            )}
            {form.disabled ? null : (
              <button type="button" className="icon-btn gallery__remove" aria-label={t('actions.delete')} onClick={() => remove(index)}>
                <Icon name="trash" size={16} />
              </button>
            )}
          </div>
        ))}
      </div>
      {form.disabled ? null : (
        <div>
          <Button variant="secondary" size="sm" icon="plus" onClick={() => onChange([...items, {}])}>
            {t('actions.add')}
          </Button>
        </div>
      )}
    </div>
  )
}

interface Condition {
  field?: string
  operator?: string
  value?: string
}

const OPERATORS = ['==', '!=', 'empty', 'not_empty', 'contains']

/** "Show this field only when…" rules, built from the other fields of the form. */
export function Conditions({
  field,
  value,
  onChange,
}: {
  field: FieldDef
  value: FieldValue
  onChange: (value: FieldValue) => void
}) {
  const t = useT()
  const form = useForm()
  const rows: Condition[] = Array.isArray(value) ? (value as Condition[]) : []
  const options = Object.entries((field.field_options as Record<string, string> | undefined) ?? {})

  const update = (index: number, change: Condition) => onChange(rows.map((row, position) => (position === index ? { ...row, ...change } : row)))

  return (
    <div className="field">
      <span className="field__label">{field.label}</span>
      {field.description ? <p className="field__help">{String(field.description)}</p> : null}
      <div className="rows">
        {rows.map((row, index) => (
          <div className="condition" key={index}>
            <select className="input" value={row.field ?? ''} disabled={form.disabled} onChange={(event) => update(index, { field: event.target.value })}>
              <option value="" />
              {options.map(([name, label]) => (
                <option key={name} value={name}>
                  {label}
                </option>
              ))}
            </select>
            <select className="input" value={row.operator ?? '=='} disabled={form.disabled} onChange={(event) => update(index, { operator: event.target.value })}>
              {OPERATORS.map((operator) => (
                <option key={operator} value={operator}>
                  {operator}
                </option>
              ))}
            </select>
            {['empty', 'not_empty'].includes(row.operator ?? '') ? null : (
              <input className="input" value={row.value ?? ''} disabled={form.disabled} onChange={(event) => update(index, { value: event.target.value })} />
            )}
            {form.disabled ? null : (
              <button type="button" className="icon-btn" aria-label={t('actions.delete')} onClick={() => onChange(rows.filter((_, position) => position !== index))}>
                <Icon name="trash" size={16} />
              </button>
            )}
          </div>
        ))}
      </div>
      {form.disabled ? null : (
        <div>
          <Button variant="secondary" size="sm" icon="plus" onClick={() => onChange([...rows, { field: '', operator: '==', value: '' }])}>
            {t('actions.add')}
          </Button>
        </div>
      )}
    </div>
  )
}
