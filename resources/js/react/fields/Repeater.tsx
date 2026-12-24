import { useState } from 'react'
import { Icon } from '../components/Icon'
import { useT } from '../lib/app'
import type { FieldDef, FieldValue } from '../lib/types'
import { useForm } from './context'
import { FieldRenderer } from './FieldRenderer'

type Row = Record<string, FieldValue>

/** Renders a list of sub-fields (repeater rows, content blocks) in the document grid. */
export function SubFields({
  fields,
  row,
  basePath,
  onChange,
}: {
  fields: FieldDef[]
  row: Row
  basePath: string
  onChange: (next: Row) => void
}) {
  return (
    <div className="doc__grid">
      {fields.map((sub) => (
        <div key={sub.name} className="doc__cell" style={{ '--span': sub.width } as React.CSSProperties}>
          <FieldRenderer
            field={sub}
            path={`${basePath}.${sub.name}`}
            value={row[sub.name]}
            onChange={(value) => onChange({ ...row, [sub.name]: value })}
          />
        </div>
      ))}
    </div>
  )
}

export function RowShell({
  title,
  onUp,
  onDown,
  onRemove,
  children,
}: {
  title: string
  onUp?: () => void
  onDown?: () => void
  onRemove: () => void
  children: React.ReactNode
}) {
  const t = useT()
  const { disabled } = useForm()
  const [collapsed, setCollapsed] = useState(false)

  return (
    <div className={`row-card${collapsed ? ' is-collapsed' : ''}`}>
      <div className="row-card__head">
        <span className="row-card__grip" aria-hidden="true">
          <Icon name="grip" size={16} />
        </span>
        <span className="row-card__title">{title}</span>
        {disabled ? null : (
          <div className="row-card__actions">
            <button type="button" className="icon-btn" aria-label={t('actions.move_up')} disabled={!onUp} onClick={onUp}>
              <Icon name="chevron-up" size={16} />
            </button>
            <button type="button" className="icon-btn" aria-label={t('actions.move_down')} disabled={!onDown} onClick={onDown}>
              <Icon name="chevron-down" size={16} />
            </button>
            <button type="button" className="icon-btn" aria-label={t('actions.delete')} onClick={onRemove}>
              <Icon name="trash" size={16} />
            </button>
          </div>
        )}
        <button type="button" className="icon-btn" aria-expanded={!collapsed} onClick={() => setCollapsed((current) => !current)}>
          <Icon name={collapsed ? 'chevron-down' : 'chevron-up'} size={16} />
        </button>
      </div>
      <div className="row-card__body" hidden={collapsed}>
        {children}
      </div>
    </div>
  )
}

export function move<T>(list: T[], from: number, to: number): T[] {
  const next = [...list]
  const [item] = next.splice(from, 1)

  next.splice(to, 0, item)

  return next
}

export function Repeater({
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
  const { disabled } = useForm()
  const rows = Array.isArray(value) ? (value as Row[]) : []
  const subfields = (field.subfields as FieldDef[] | undefined) ?? []

  return (
    <div className="field">
      <h3 className="field__heading">{field.label}</h3>
      {field.description ? <p className="field__help">{String(field.description)}</p> : null}
      <div className="rows">
        {rows.map((row, index) => (
          <RowShell
            key={index}
            title={`${field.label ?? field.name} ${index + 1}`}
            onUp={index > 0 ? () => onChange(move(rows, index, index - 1)) : undefined}
            onDown={index < rows.length - 1 ? () => onChange(move(rows, index, index + 1)) : undefined}
            onRemove={() => onChange(rows.filter((_, i) => i !== index))}
          >
            <SubFields
              fields={subfields}
              row={row ?? {}}
              basePath={`${path}.${index}`}
              onChange={(next) => onChange(rows.map((current, i) => (i === index ? next : current)))}
            />
          </RowShell>
        ))}
      </div>
      {disabled ? null : (
        <button type="button" className="add-row" onClick={() => onChange([...rows, {}])}>
          <span className="add-row__icon">
            <Icon name="plus" size={14} />
          </span>
          {t('actions.add')}
        </button>
      )}
    </div>
  )
}
