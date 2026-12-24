/* eslint-disable @typescript-eslint/no-explicit-any */
/** HTML <-> Editor.js conversion, shared with the classic admin's behaviour. */

/*  HTML → EditorJS JSON                                               */
/* ------------------------------------------------------------------ */

export function htmlToEditorJs(html: string) {
  const div = document.createElement('div')
  div.innerHTML = html
  const blocks: any[] = []

  for (const child of div.childNodes) {
    if (child.nodeType === Node.TEXT_NODE) {
      const text = (child.textContent ?? '').trim()

      if (text) {
        blocks.push(makeParagraphBlock(text))
      }

      continue
    }

    if (child.nodeType !== Node.ELEMENT_NODE) {
      continue
    }

    const node = child as HTMLElement
    const tag = node.tagName.toLowerCase()

    if (tag === 'h2') {
      blocks.push({ type: 'header', data: { text: node.innerHTML, level: 2 } })
    } else if (tag === 'h3') {
      blocks.push({ type: 'header', data: { text: node.innerHTML, level: 3 } })
    } else if (tag === 'ul') {
      blocks.push({
        type: 'list',
        data: {
          style: 'unordered',
          items: [...node.querySelectorAll(':scope > li')].map(liToListItem),
        },
      })
    } else if (tag === 'ol') {
      blocks.push({
        type: 'list',
        data: {
          style: 'ordered',
          items: [...node.querySelectorAll(':scope > li')].map(liToListItem),
        },
      })
    } else if (tag === 'blockquote') {
      blocks.push(makeParagraphBlock(node.innerHTML))
    } else if (tag === 'p' || tag === 'div') {
      blocks.push(makeParagraphBlock(node.innerHTML || ''))
    } else if (
      tag === 'strong' ||
      tag === 'b' ||
      tag === 'em' ||
      tag === 'i' ||
      tag === 'a' ||
      tag === 'mark' ||
      tag === 'code'
    ) {
      blocks.push(makeParagraphBlock(node.outerHTML))
    } else {
      blocks.push(makeParagraphBlock(node.innerHTML || node.textContent || ''))
    }
  }

  if (blocks.length === 0) {
    blocks.push(makeParagraphBlock(''))
  }

  return { blocks }
}

function makeParagraphBlock(text: string) {
  return { type: 'paragraph', data: { text } }
}

/**
 * Convert an <li> DOM element to the @editorjs/list v2 item format:
 * { content: string, meta: {}, items: [] }
 */
function liToListItem(li: any): any {
  const nested = li.querySelector(':scope > ul, :scope > ol')
  const children: any[] = []

  if (nested) {
    const childTag = nested.tagName.toLowerCase()
    const childItems = [...nested.querySelectorAll(':scope > li')].map(
      liToListItem,
    )
    children.push({
      type: 'list',
      data: {
        style: childTag === 'ol' ? 'ordered' : 'unordered',
        items: childItems,
      },
    })
  }

  /* Clone the li, remove nested list nodes, then grab innerHTML as
       the text content (this preserves inline formatting like <strong>). */
  const clone = li.cloneNode(true)
  clone
    .querySelectorAll(':scope > ul, :scope > ol')
    .forEach((el: Element) => el.remove())

  return {
    content: clone.innerHTML,
    meta: {},
    items: children,
  }
}

/* ------------------------------------------------------------------ */
/*  EditorJS JSON → HTML                                               */
/* ------------------------------------------------------------------ */

export function editorJsToHtml(outputData: any) {
  if (!outputData?.blocks?.length) {
    return ''
  }

  return outputData.blocks.map((block: any) => blockToHtml(block)).join('\n')
}

function blockToHtml(block: any) {
  const { type, data } = block

  switch (type) {
    case 'paragraph':
      return `<p>${data.text || ''}</p>`

    case 'header': {
      const tag = `h${data.level || 2}`
      return `<${tag}>${data.text || ''}</${tag}>`
    }

    case 'list': {
      const tag = data.style === 'ordered' ? 'ol' : 'ul'
      const items = (data.items || [])
        .map((item: any) => {
          /* @editorjs/list v2: items are {content, meta, items} */
          const text = typeof item === 'string' ? item : item.content || ''
          const nested = item.items?.length
            ? item.items
                .map((child: any) => {
                  const childTag = child.data?.style === 'ordered' ? 'ol' : 'ul'
                  const childItems = (child.data?.items || [])
                    .map(
                      (ci: any) =>
                        `<li>${typeof ci === 'string' ? ci : ci.content || ''}</li>`,
                    )
                    .join('\n')
                  return `<${childTag}>\n${childItems}\n</${childTag}>`
                })
                .join('')
            : ''
          return `<li>${text}${nested}</li>`
        })
        .join('\n')
      return `<${tag}>\n${items}\n</${tag}>`
    }

    case 'linkTool':
      return data.link
        ? `<p><a href="${escAttr(data.link)}" target="_blank" rel="noopener noreferrer">${escHtml(data.meta?.title || data.link)}</a></p>`
        : ''

    case 'inlineCode':
      return `<code>${escHtml(data.text || '')}</code>`

    case 'marker':
      return `<mark>${escHtml(data.text || '')}</mark>`

    default:
      return ''
  }
}

function escHtml(str: string) {
  const el = document.createElement('div')
  el.textContent = str
  return el.innerHTML
}

function escAttr(str: string) {
  return str
    .replace(/&/g, '&amp;')
    .replace(/"/g, '&quot;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
}
