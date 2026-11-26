import { Link, useLocation } from 'react-router'
import ApiFeedback from '../../components/common/ApiFeedback.jsx'
import Button from '../../components/ui/Button.jsx'
import Input from '../../components/ui/Input.jsx'
import PasswordInput from '../../components/ui/PasswordInput.jsx'
import { useAuth } from '../../context/AuthContext.jsx'
import { validateLogin } from '../../utils/authValidation.js'
import { useAuthForm } from '../../utils/useAuthForm.js'

export default function LoginPage() {
  const { login } = useAuth()
  const location = useLocation()
  const { pending, error, fields, submit, edit } = useAuthForm(validateLogin, login)

  return (
    <section className="space-y-4">
      <h1 className="text-2xl font-bold tracking-tight">Masuk PiketYuk</h1>
      {location.state?.registered && <p className="text-sm text-zinc-700" role="status">Registrasi berhasil. Silakan masuk.</p>}
      <form className="space-y-4" noValidate aria-busy={pending} onSubmit={submit} onChange={edit}>
        <Input label="Email" name="email" type="email" autoComplete="username" error={fields.email} required />
        <PasswordInput label="Kata sandi" name="password" autoComplete="current-password" error={fields.password} required />
        <Button className="w-full" type="submit" disabled={pending}>Masuk</Button>
      </form>
      <ApiFeedback pending={pending} error={error} loadingText="Sedang masuk…" />
      <Link className="inline-block text-sm font-medium underline underline-offset-4" to="/register">Daftar sebagai penghuni</Link>
    </section>
  )
}
