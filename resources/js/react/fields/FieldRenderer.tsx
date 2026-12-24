import { useId, useRef, useState, type ReactNode } from 'react'
import { Icon } from '../components/Icon'
import { useMediaUrl, useT } from '../lib/app'
import { errorAt, useForm } from './context'
import { ContentBuilder } from './ContentBuilder'
import { FormFieldsBuilder } from './FormFieldsBuilder'
import { Repeater } from './Repeater'
import { Conditions, Gallery } from './Collections'
import { RichTextField } from './RichTextField'
import { MediaPicker } from '../components/MediaPicker'
import type { FieldDef, FieldValue } from '../lib/types'

interface Props {
  field: FieldDef
  value: FieldValue
  /** Dotted path of the field inside the form ("content.blocks.0.data.title"). */
  path: string
  onChange: (value: FieldValue) => void
}

function Wrapper({
  field,
  id,
  error,
  children,
  inline,
}: {
  field: FieldDef
  id: string
  error?: string
  children: ReactNode
  inline?: boolean
}) {
  const t = useT()
  const help = (field.help ?? field.description) as string | undefined

  return (
    <div className={`field${error ? ' has-error' : ''}${inline ? ' field--inline' : ''}`}>
      {inline ? null : (
        <label className="field__label" htmlFor={id}>
          {field.label}
          {field.required ? (
            <span className="field__required" title={t('form.required')}>
              *
            </span>
          ) : null}
        </label>
      )}
      {children}
      {help ? <p className="field__help">{help}</p> : null}
      {error ? (
        <p className="field__error" role="alert">
          {error}
        </p>
      ) : null}
    </div>
  )
}

export function FieldRenderer({ field, value, path, onChange }: Props) {
  const form = useForm()
  const { locale } = form
  const error = errorAt(form.errors, path, locale)
  const disabled = form.disabled
  const removeFlag = form.removed.has(path)
  const onRemoveFlag = (remove: boolean) => form.setRemoved(path, remove)
  const onFile = (file: File | null) => form.setFile(path, file)
  const t = useT()
  const id = useId()
  const type = field.input_type
  const readOnly = disabled || field.readonly === true || field.disabled === true

  // Translatable fields hold { locale: text }; only the active locale is edited.
  const text = (): string => {
    const raw = field.translatable ? ((value as Record<string, unknown> | null) ?? {})[locale] : value

    return raw === null || raw === undefined ? '' : String(raw)
  }

  const setText = (next: string) => {
    onChange(field.translatable ? { ...((value as Record<string, unknown> | null) ?? {}), [locale]: next } : next)
  }

  const common = {
    id,
    disabled: readOnly,
    'aria-invalid': error ? true : undefined,
  }

  switch (type) {
    case 'repeater':
      if (field.ui === 'form_builder') {
        return <FormFieldsBuilder field={field} value={value} path={path} onChange={onChange} />
      }

      return <Repeater field={field} value={value} path={path} onChange={onChange} />

    case 'gallery':
      return <Gallery field={field} value={value} path={path} onChange={onChange} />

    case 'conditions':
      return <Conditions field={field} value={value} onChange={onChange} />

    case 'content_builder':
      return <ContentBuilder field={field} value={value} path={path} onChange={onChange} />

    case 'rich_text':
      return (
        <Wrapper field={field} id={id} error={error}>
          <RichTextField
            key={field.translatable ? locale : 'single'}
            initial={text()}
            placeholder={field.placeholder}
            disabled={readOnly}
            onChange={setText}
          />
        </Wrapper>
      )

    case 'textarea':
      return (
        <Wrapper field={field} id={id} error={error}>
          <textarea
            {...common}
            className="input input--area"
            rows={(field.rows as number | undefined) ?? 5}
            placeholder={field.placeholder}
            value={text()}
            onChange={(event) => setText(event.target.value)}
          />
        </Wrapper>
      )

    case 'select':
      return (
        <Wrapper field={field} id={id} error={error}>
          <select {...common} className="input" value={text()} onChange={(event) => setText(event.target.value)}>
            <option value="">{field.placeholder ?? t('form.select_placeholder')}</option>
            {field.options.map((option) => (
              <option key={option.value} value={option.value}>
                {option.label}
              </option>
            ))}
          </select>
        </Wrapper>
      )

    case 'radio':
      return (
        <Wrapper field={field} id={id} error={error}>
          <div className="choices" role="radiogroup">
            {field.options.map((option) => (
              <label key={option.value} className="choice">
                <input
                  type="radio"
                  name={field.name}
                  disabled={readOnly}
                  checked={String(value ?? '') === option.value}
                  onChange={() => onChange(option.value)}
                />
                <span>{option.label}</span>
              </label>
            ))}
          </div>
        </Wrapper>
      )

    case 'checkbox':
      return (
        <Wrapper field={field} id={id} error={error} inline>
          <label className="choice">
            <input
              {...common}
              type="checkbox"
              checked={Boolean(value) && String(value) !== '0'}
              onChange={(event) => onChange(event.target.checked)}
            />
            <span>
              {field.label}
              {field.required ? <span className="field__required">*</span> : null}
            </span>
          </label>
        </Wrapper>
      )

    case 'toggle': {
      const checkedValue = field.checked_value ?? 1
      const on = String(value ?? '') === String(checkedValue) || value === true

      return (
        <Wrapper field={field} id={id} error={error} inline>
          <label className="toggle">
            <input
              {...common}
              type="checkbox"
              role="switch"
              checked={on}
              onChange={(event) => onChange(event.target.checked ? checkedValue : (field.unchecked_value ?? null))}
            />
            <span className="toggle__track" aria-hidden="true" />
            <span className="toggle__label">{field.label}</span>
          </label>
        </Wrapper>
      )
    }

    case 'checkboxes':
    case 'relationship-checkboxes': {
      const options = type === 'relationship-checkboxes' ? (field.relation_options ?? []) : field.options
      const selected = new Set(((value as unknown[]) ?? []).map(String))

      const toggle = (optionValue: string) => {
        const next = new Set(selected)

        if (next.has(optionValue)) {
          next.delete(optionValue)
        } else {
          next.add(optionValue)
        }

        onChange([...next])
      }

      const groups = new Map<string, typeof options>()

      options.forEach((option) => {
        const group: string = ('group' in option && typeof option.group === 'string' ? option.group : '') || ''

        groups.set(group, [...(groups.get(group) ?? []), option])
      })

      return (
        <Wrapper field={field} id={id} error={error}>
          {options.length === 0 ? (
            <p className="field__help">{t('form.no_options')}</p>
          ) : (
            <div className="checklist">
              {[...groups.entries()].map(([group, items]) => (
                <fieldset key={group} className="checklist__group">
                  {group ? <legend>{group}</legend> : null}
                  <div className="checklist__items">
                    {items.map((option) => (
                      <label key={option.value} className="choice">
                        <input
                          type="checkbox"
                          disabled={readOnly}
                          checked={selected.has(option.value)}
                          onChange={() => toggle(option.value)}
                        />
                        <span>{option.label}</span>
                      </label>
                    ))}
                  </div>
                </fieldset>
              ))}
            </div>
          )}
        </Wrapper>
      )
    }

    case 'image':
    case 'file':
      return <FileInput field={field} id={id} path={path} value={value} error={error} readOnly={readOnly} />

    default: {
      const inputType = ['email', 'password', 'number', 'date', 'url', 'tel', 'datetime'].includes(type)
        ? type === 'datetime'
          ? 'datetime-local'
          : type
        : 'text'

      return (
        <Wrapper field={field} id={id} error={error}>
          <input
            {...common}
            className="input"
            type={inputType}
            placeholder={field.placeholder}
            autoComplete={type === 'password' ? 'new-password' : undefined}
            min={field.min as number | undefined}
            max={field.max as number | undefined}
            step={field.step as number | undefined}
            value={text()}
            onChange={(event) => setText(event.target.value)}
          />
        </Wrapper>
      )
    }
  }
}

function FileInput({
  field,
  id,
  path,
  value,
  error,
  readOnly,
}: {
  field: FieldDef
  id: string
  path: string
  value: FieldValue
  error?: string
  readOnly: boolean
}) {
  const t = useT()
  const mediaUrl = useMediaUrl()
  const form = useForm()
  const [picking, setPicking] = useState(false)
  const [pickedUrl, setPickedUrl] = useState<string | null>(null)
  const [dragging, setDragging] = useState(false)
  const fileInput = useRef<HTMLInputElement>(null)
  const isImage = field.input_type === 'image'
  const removed = form.removed.has(path)
  const stored = field.translatable ? ((value as Record<string, unknown> | null) ?? {})[form.locale] : value
  const current = pickedUrl ?? (typeof stored === 'string' && stored !== '' && !removed ? stored : null)

  return (
    <Wrapper field={field} id={id} error={error}>
      {current ? (
        <div className="upload__current">
          {isImage ? <img src={pickedUrl ? current : mediaUrl(current)} alt="" className="upload__thumb" /> : <Icon name="file" />}
          <span className="upload__name">{current.split('/').pop()}</span>
          {!readOnly ? (
            <button
              type="button"
              className="btn btn--tertiary btn--sm"
              onClick={() => {
                setPickedUrl(null)
                form.setMediaId(path, null)
                form.setRemoved(path, true)
              }}
            >
              {t('actions.remove_image')}
            </button>
          ) : null}
        </div>
      ) : null}
      <div
        className={`filedrop${dragging ? ' is-dragging' : ''}${readOnly ? ' is-disabled' : ''}`}
        onDragOver={(event) => {
          if (!readOnly) {
            event.preventDefault()
            setDragging(true)
          }
        }}
        onDragLeave={() => setDragging(false)}
        onDrop={(event) => {
          event.preventDefault()
          setDragging(false)

          const dropped = event.dataTransfer.files?.[0]

          if (!readOnly && dropped) {
            form.setFile(path, dropped)
            form.setMediaId(path, null)
            setPickedUrl(null)
            form.setRemoved(path, false)
          }
        }}
      >
        <input
          id={id}
          ref={fileInput}
          type="file"
          hidden
          disabled={readOnly}
          accept={(field.accept as string | undefined) ?? (isImage ? 'image/*' : undefined)}
          onChange={(event) => {
            form.setFile(path, event.target.files?.[0] ?? null)
            form.setMediaId(path, null)
            setPickedUrl(null)
            form.setRemoved(path, false)
          }}
        />
        <div className="filedrop__row">
          <button type="button" className="btn btn--secondary btn--sm" disabled={readOnly} onClick={() => fileInput.current?.click()}>
            {t('media.choose_file')}
          </button>
          {isImage && !readOnly ? (
            <>
              <span className="filedrop__or">{t('media.or')}</span>
              <button type="button" className="btn btn--secondary btn--sm" onClick={() => setPicking(true)}>
                {t('media.choose_from_library')}
              </button>
            </>
          ) : null}
        </div>
        <p className="filedrop__hint">{form.files[path] ? form.files[path].name : t('media.drag_drop')}</p>
      </div>
      {isImage && !readOnly ? (
        <>
          <MediaPicker
            open={picking}
            onClose={() => setPicking(false)}
            onPick={(item) => {
              form.setFile(path, null)
              form.setMediaId(path, item.id)
              form.setRemoved(path, false)
              setPickedUrl(item.url)
              setPicking(false)
            }}
          />
        </>
      ) : null}
    </Wrapper>
  )
}
