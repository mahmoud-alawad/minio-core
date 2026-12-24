/** Signs out through the admin's own logout route (a form post so the server can redirect to the login). */
export function submitLogout(prefix: string): void {
  const form = document.createElement('form')
  form.method = 'POST'
  form.action = `${prefix}/logout`

  const token = document.createElement('input')
  token.type = 'hidden'
  token.name = '_token'
  token.value = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? ''
  form.append(token)
  document.body.append(form)
  form.submit()
}
