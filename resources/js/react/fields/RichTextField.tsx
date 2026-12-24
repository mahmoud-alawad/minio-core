import { useEffect, useRef } from 'react'
import EditorJS, { type ToolConstructable } from '@editorjs/editorjs'
import Header from '@editorjs/header'
import List from '@editorjs/list'
import InlineCode from '@editorjs/inline-code'
import Marker from '@editorjs/marker'
import Paragraph from '@editorjs/paragraph'
import { editorJsToHtml, htmlToEditorJs } from '../lib/richtext'

/**
 * Block editor storing HTML (the same format the classic admin saved).
 * `initial` is only read on mount: remount with a `key` to load other content.
 */
export function RichTextField({
  initial,
  placeholder,
  disabled,
  onChange,
}: {
  initial: string
  placeholder?: string
  disabled?: boolean
  onChange: (html: string) => void
}) {
  const holder = useRef<HTMLDivElement>(null)
  const callback = useRef(onChange)

  callback.current = onChange

  useEffect(() => {
    if (!holder.current) {
      return
    }

    let destroyed = false
    // Each editor instance gets its own element: under React StrictMode (dev)
    // the first instance is destroyed asynchronously and would otherwise wipe
    // the holder that the second instance is already using.
    const element = document.createElement('div')

    holder.current.appendChild(element)

    const editor = new EditorJS({
      holder: element,
      data: initial.trim() ? htmlToEditorJs(initial) : undefined,
      placeholder,
      readOnly: disabled,
      tools: {
        paragraph: { class: Paragraph as unknown as ToolConstructable, inlineToolbar: true },
        header: { class: Header as unknown as ToolConstructable, inlineToolbar: true, config: { levels: [2, 3], defaultLevel: 2 } },
        list: { class: List as unknown as ToolConstructable, inlineToolbar: true },
        inlineCode: { class: InlineCode as unknown as ToolConstructable, inlineToolbar: true },
        marker: { class: Marker as unknown as ToolConstructable, inlineToolbar: true },
      },
      onChange: async () => {
        const output = await editor.save()

        if (!destroyed) {
          callback.current(editorJsToHtml(output))
        }
      },
    })

    return () => {
      destroyed = true
      void editor.isReady
        .then(() => editor.destroy())
        .catch(() => undefined)
        .finally(() => element.remove())
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [])

  return <div ref={holder} className="richtext" />
}
