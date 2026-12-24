export interface MenuItemData {
  id: number
  parent_id: number | null
  label: string
  label_translations: Record<string, string>
  type: string
  item_id: number | null
  url: string | null
  target: string | null
  is_active: boolean
  children: MenuItemData[]
}

export type DropPosition = 'before' | 'after' | 'inside' | 'first-child'

/** Flattens the tree into the {id, parent_id, order} list the reorder endpoint takes. */
export function flatten(items: MenuItemData[], parent: number | null = null): { id: number; parent_id: number | null; order: number }[] {
  return items.flatMap((item, index) => [{ id: item.id, parent_id: parent, order: index + 1 }, ...flatten(item.children, item.id)])
}

export function countItems(items: MenuItemData[]): number {
  return items.reduce((total, item) => total + 1 + countItems(item.children), 0)
}

export function allIds(items: MenuItemData[]): number[] {
  return items.flatMap((item) => [item.id, ...allIds(item.children)])
}

export function idsWithChildren(items: MenuItemData[]): number[] {
  return items.flatMap((item) => (item.children.length > 0 ? [item.id, ...idsWithChildren(item.children)] : []))
}

export function findNode(items: MenuItemData[], id: number): MenuItemData | null {
  for (const item of items) {
    if (item.id === id) {
      return item
    }

    const found = findNode(item.children, id)

    if (found) {
      return found
    }
  }

  return null
}

/** True when `id` is `node` itself or sits anywhere below it. */
export function isWithin(node: MenuItemData, id: number): boolean {
  return node.id === id || node.children.some((child) => isWithin(child, id))
}

export function replaceItem(items: MenuItemData[], next: MenuItemData): MenuItemData[] {
  return items.map((item) => (item.id === next.id ? { ...next, children: item.children } : { ...item, children: replaceItem(item.children, next) }))
}

export function removeItem(items: MenuItemData[], id: number): MenuItemData[] {
  return items.filter((item) => item.id !== id).map((item) => ({ ...item, children: removeItem(item.children, id) }))
}

function extract(items: MenuItemData[], id: number): [MenuItemData[], MenuItemData | null] {
  let found: MenuItemData | null = null

  const walk = (list: MenuItemData[]): MenuItemData[] =>
    list.flatMap((item) => {
      if (item.id === id) {
        found = item

        return []
      }

      return [{ ...item, children: walk(item.children) }]
    })

  const rest = walk(items)

  return [rest, found]
}

function insert(items: MenuItemData[], targetId: number, node: MenuItemData, position: DropPosition): MenuItemData[] {
  return items.flatMap((item) => {
    if (item.id !== targetId) {
      return [{ ...item, children: insert(item.children, targetId, node, position) }]
    }

    switch (position) {
      case 'before':
        return [node, item]
      case 'after':
        return [item, node]
      case 'first-child':
        return [{ ...item, children: [node, ...item.children] }]
      default:
        return [{ ...item, children: [...item.children, node] }]
    }
  })
}

/** Moves `dragId` next to / into `targetId`. Returns null when the move is not allowed. */
export function moveNode(items: MenuItemData[], dragId: number, targetId: number, position: DropPosition): MenuItemData[] | null {
  const dragged = findNode(items, dragId)

  if (!dragged || isWithin(dragged, targetId)) {
    return null
  }

  const [rest, node] = extract(items, dragId)

  return node ? insert(rest, targetId, node, position) : null
}

/** Applies `change` to the sibling list that contains `id`. */
function withSiblings(items: MenuItemData[], id: number, change: (siblings: MenuItemData[], index: number) => MenuItemData[]): MenuItemData[] {
  const index = items.findIndex((item) => item.id === id)

  if (index !== -1) {
    return change(items, index)
  }

  return items.map((item) => ({ ...item, children: withSiblings(item.children, id, change) }))
}

export function shift(items: MenuItemData[], id: number, direction: -1 | 1): MenuItemData[] {
  return withSiblings(items, id, (siblings, index) => {
    const target = index + direction

    if (target < 0 || target >= siblings.length) {
      return siblings
    }

    const next = [...siblings]

    ;[next[index], next[target]] = [next[target], next[index]]

    return next
  })
}

export function canIndent(items: MenuItemData[], id: number): boolean {
  let allowed = false

  withSiblings(items, id, (siblings, index) => {
    allowed = index > 0

    return siblings
  })

  return allowed
}

export function indent(items: MenuItemData[], id: number): MenuItemData[] {
  return withSiblings(items, id, (siblings, index) => {
    if (index === 0) {
      return siblings
    }

    const item = siblings[index]
    const previous = siblings[index - 1]

    return siblings.flatMap((sibling, position) =>
      position === index ? [] : position === index - 1 ? [{ ...previous, children: [...previous.children, item] }] : [sibling],
    )
  })
}

/** Lifts the item so it sits right after its parent. */
export function outdent(items: MenuItemData[], id: number): MenuItemData[] {
  const lift = (list: MenuItemData[]): MenuItemData[] =>
    list.flatMap((entry) => {
      const child = entry.children.find((candidate) => candidate.id === id)

      if (child) {
        return [{ ...entry, children: entry.children.filter((candidate) => candidate.id !== id) }, child]
      }

      return [{ ...entry, children: lift(entry.children) }]
    })

  return lift(items)
}

export function depthOf(items: MenuItemData[], id: number, depth = 0): number {
  for (const item of items) {
    if (item.id === id) {
      return depth
    }

    const found = depthOf(item.children, id, depth + 1)

    if (found !== -1) {
      return found
    }
  }

  return -1
}

/** Ids from the root down to `id` (inclusive), or [] when it is not in the tree. */
export function pathTo(items: MenuItemData[], id: number): number[] {
  for (const item of items) {
    if (item.id === id) {
      return [id]
    }

    const rest = pathTo(item.children, id)

    if (rest.length > 0) {
      return [item.id, ...rest]
    }
  }

  return []
}

/** The ancestor of `id` sitting at `level` (0 = root); `id` itself when level equals its depth. */
export function ancestorAt(items: MenuItemData[], id: number, level: number): number | null {
  return pathTo(items, id)[level] ?? null
}

export function canOutdent(items: MenuItemData[], id: number): boolean {
  return depthOf(items, id) > 0
}

/** The sibling directly above `id`, i.e. the item `indent` would nest it under. */
export function previousSiblingId(items: MenuItemData[], id: number): number | null {
  let previous: number | null = null

  withSiblings(items, id, (siblings, index) => {
    previous = index > 0 ? siblings[index - 1].id : null

    return siblings
  })

  return previous
}
