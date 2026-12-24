import { useState, type FormEvent } from 'react'
import { Button } from '../components/ui'
import { useApp, useT } from '../lib/app'

/** The admin's own sign-in screen; a plain form post so the server can redirect to the intended page. */
export function LoginView() {
  const { app, login } = useApp()
  const t = useT()
  const [busy, setBusy] = useState(false)
  const errors = login?.errors ?? []
  const csrf = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? ''

  const submit = (event: FormEvent<HTMLFormElement>) => {
    if (busy) {
      event.preventDefault()

      return
    }

    setBusy(true)
  }

  return (
    <div className="login">
      <div className="login__wrap">
        <div className="login__brand">
          <span className="crumbs__home login__mark" aria-hidden="true">
            {app.name.charAt(0).toUpperCase()}
          </span>
          <span className="login__name">{app.name}</span>
        </div>

        {login?.status ? (
          <p className="login__notice" role="status">
            {login.status}
          </p>
        ) : null}

        {errors.length > 0 ? (
          <div className="login__errors" role="alert">
            {errors.map((message) => (
              <p key={message}>{message}</p>
            ))}
          </div>
        ) : null}

        <form method="post" action={login?.action} onSubmit={submit}>
          <input type="hidden" name="_token" value={csrf} />

          <div className="field">
            <label className="field__label" htmlFor="login-email">
              {t('login.email')}
              <span className="field__required">*</span>
            </label>
            <input id="login-email" className="input" type="email" name="email" defaultValue={login?.email} autoComplete="username" autoFocus required />
          </div>

          <div className="field">
            <label className="field__label" htmlFor="login-password">
              {t('login.password')}
              <span className="field__required">*</span>
            </label>
            <input id="login-password" className="input" type="password" name="password" autoComplete="current-password" required />
          </div>

          <label className="login__remember">
            <input type="checkbox" name="remember" value="1" />
            {t('login.remember')}
          </label>

          <Button type="submit" size="lg" loading={busy} className="login__submit">
            {t('login.submit')}
          </Button>
        </form>

        <a className="login__back" href="/">
          {t('login.back_to_site')}
        </a>
      </div>
    </div>
  )
}
