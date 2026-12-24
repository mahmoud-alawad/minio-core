import { useState } from 'react'
import { Icon } from '../components/Icon'
import { Button } from '../components/ui'
import { useT } from '../lib/app'
import type { FieldDef, FieldValue } from '../lib/types'
import { errorAt, useForm } from './context'
import { move } from './Repeater'

type Row = Record<string, FieldValue>
type Option = { value: string; label: string }

const OPTION_TYPES = new Set(['select', 'radio', 'checkbox'])

const PRESETS: { key: string; type: string; icon: string }[] = [
  { key: 'name', type: 'text', icon: 'user' },
  { key: 'email', type: 'email', icon: 'mail' },
  { key: 'phone', type: 'tel', icon: 'phone' },
  { key: 'message', type: 'textarea', icon: 'file-text' },
  { key: 'consent', type: 'consent', icon: 'shield' },
]

function subfield(field: FieldDef, name: string): FieldDef | undefined {
  return (field.subfields as FieldDef[] | undefined)?.find((sub) => sub.name === name)
}

/**
 * Compact builder for the fields of a form, shown on the create screen so a
 * form and its fields are made in one go. Values are the same row objects a
 * repeater posts, so serialisation and validation stay generic.
 */
export function FormFieldsBuilder({ field, value, path, onChange }: { field: FieldDef; value: FieldValue; path: string; onChange: (value: FieldValue) => void }) {
  const t = useT()
  const { errors, locale, disabled } = useForm()
  const rows = Array.isArray(value) ? (value as Row[]) : []
  const [open, setOpen] = useState<Set<number>>(new Set())
  const types = ((subfield(field, 'type')?.options as Option[] | undefined) ?? []).map((option) => option)
  const widths = ((subfield(field, 'width')?.options as Option[] | undefined) ?? []).map((option) => option)

  const update = (index: number, changes: Row) => onChange(rows.map((row, i) => (i === index ? { ...row, ...changes } : row)))
  const add = (row: Row) => onChange([...rows, { type: 'text', width: '100', required: false, ...row }])
  const toggleOpen = (index: number) =>
    setOpen((current) => {
      const next = new Set(current)

      if (next.has(index)) {
        next.delete(index)
      } else {
        next.add(index)
      }

      return next
    })

  return (
    <div className="field ffb">
      <span className="field__label">{field.label}</span>
      {field.description ? <p className="field__help">{String(field.description)}</p> : null}

      {rows.length === 0 ? (
        <div className="ffb__empty">
          <Icon name="list" size={22} />
          <p>{t('forms.builder.empty')}</p>
        </div>
      ) : (
        <ol className="ffb__list">
          {rows.map((row, index) => {
            const rowPath = `${path}.${index}`
            const type = String(row.type ?? 'text')
            const expanded = open.has(index) || errorAt(errors, `${rowPath}.name`, locale) !== undefined
            const labelError = errorAt(errors, `${rowPath}.label`, locale)
            const nameError = errorAt(errors, `${rowPath}.name`, locale)

            return (
              <li className="ffb__row" key={index}>
                <span className="ffb__num" aria-hidden="true">
                  {index + 1}
                </span>

                <div className="ffb__body">
                  <div className="ffb__main">
                    <input
                      className="input ffb__label"
                      value={String(row.label ?? '')}
                      placeholder={t('forms.builder.untitled')}
                      aria-label={t('forms.field.fields.label')}
                      aria-invalid={labelError ? true : undefined}
                      disabled={disabled}
                      onChange={(event) => update(index, { label: event.target.value })}
                    />
                    <select className="input ffb__type" value={type} aria-label={t('forms.field.fields.type')} disabled={disabled} onChange={(event) => update(index, { type: event.target.value })}>
                      {types.map((option) => (
                        <option key={option.value} value={option.value}>
                          {option.label}
                        </option>
                      ))}
                    </select>
                    <label className="choice ffb__required">
                      <input type="checkbox" checked={Boolean(row.required)} disabled={disabled} onChange={(event) => update(index, { required: event.target.checked })} />
                      <span>{t('forms.builder.required')}</span>
                    </label>
                  </div>
                  {labelError ? <p className="field__error">{labelError}</p> : null}

                  {OPTION_TYPES.has(type) ? (
                    <div className="field">
                      <textarea
                        className="input"
                        rows={3}
                        placeholder={'sales|Sales\nhelp|Help'}
                        aria-label={t('forms.field.fields.options')}
                        value={String(row.options ?? '')}
                        disabled={disabled}
                        onChange={(event) => update(index, { options: event.target.value })}
                      />
                      <p className="field__help">{t('forms.builder.options_hint')}</p>
                    </div>
                  ) : null}

                  {expanded ? (
                    <div className="ffb__more">
                      <div className="field">
                        <label className="field__label">{t('forms.field.fields.name')}</label>
                        <input
                          className="input"
                          value={String(row.name ?? '')}
                          placeholder={t('forms.builder.key_auto')}
                          disabled={disabled}
                          aria-invalid={nameError ? true : undefined}
                          onChange={(event) => update(index, { name: event.target.value })}
                        />
                        {nameError ? <p className="field__error">{nameError}</p> : null}
                      </div>
                      <div className="field">
                        <label className="field__label">{t('forms.field.fields.width')}</label>
                        <select className="input" value={String(row.width ?? '100')} disabled={disabled} onChange={(event) => update(index, { width: event.target.value })}>
                          {widths.map((option) => (
                            <option key={option.value} value={option.value}>
                              {option.label}
                            </option>
                          ))}
                        </select>
                      </div>
                      <div className="field">
                        <label className="field__label">{t('forms.field.fields.placeholder')}</label>
                        <input className="input" value={String(row.placeholder ?? '')} disabled={disabled} onChange={(event) => update(index, { placeholder: event.target.value })} />
                      </div>
                    </div>
                  ) : null}

                  <button type="button" className="ffb__toggle" aria-expanded={expanded} onClick={() => toggleOpen(index)}>
                    {expanded ? t('forms.builder.less') : t('forms.builder.more')}
                  </button>
                </div>

                {disabled ? null : (
                  <div className="ffb__actions">
                    <button type="button" className="icon-btn icon-btn--sm" aria-label={t('actions.move_up')} disabled={index === 0} onClick={() => onChange(move(rows, index, index - 1))}>
                      <Icon name="chevron-up" size={15} />
                    </button>
                    <button type="button" className="icon-btn icon-btn--sm" aria-label={t('actions.move_down')} disabled={index === rows.length - 1} onClick={() => onChange(move(rows, index, index + 1))}>
                      <Icon name="chevron-down" size={15} />
                    </button>
                    <button type="button" className="icon-btn icon-btn--sm icon-btn--danger" aria-label={t('forms.builder.remove')} onClick={() => onChange(rows.filter((_, i) => i !== index))}>
                      <Icon name="trash" size={15} />
                    </button>
                  </div>
                )}
              </li>
            )
          })}
        </ol>
      )}

      {disabled ? null : (
        <div className="ffb__add">
          <div className="ffb__presets" role="group" aria-label={t('forms.builder.quick_add')}>
            <span className="muted">{t('forms.builder.quick_add')}</span>
            {PRESETS.map((preset) => (
              <button key={preset.key} type="button" className="ffb__preset" onClick={() => add({ type: preset.type, label: t(`forms.builder.presets_${preset.key}`), required: preset.key === 'email' || preset.key === 'consent' })}>
                <Icon name={preset.icon} size={14} />
                {t(`forms.builder.presets_${preset.key}`)}
              </button>
            ))}
          </div>
          <Button variant="secondary" size="sm" icon="plus" onClick={() => add({})}>
            {t('forms.builder.add_field')}
          </Button>
        </div>
      )}
    </div>
  )
}
