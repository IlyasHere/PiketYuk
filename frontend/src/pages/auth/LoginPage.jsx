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
      <div className="space-y-1"><p className="text-sm font-semibold text-brand-600">Selamat datang kembali</p><h1 className="text-2xl font-semibold tracking-tight text-slate-900 sm:text-[28px]">Masuk PiketYuk</h1></div>
      {location.state?.registered && <p className="rounded-lg border border-emerald-100 bg-emerald-50 px-3 py-2 text-sm text-emerald-700" role="status">Registrasi berhasil. Silakan masuk.</p>}
      <form className="space-y-4" noValidate aria-busy={pending} onSubmit={submit} onChange={edit}>
        <Input label="Email" name="email" type="email" autoComplete="username" error={fields.email} required />
        <PasswordInput label="Kata sandi" name="password" autoComplete="current-password" error={fields.password} required />
        <Button className="w-full" type="submit" disabled={pending}>Masuk</Button>
      </form>
      <ApiFeedback pending={pending} error={error} loadingText="Sedang masuk…" />
      <Link className="inline-block rounded text-sm font-semibold text-brand-700 underline underline-offset-4 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600" to="/register">Daftar sebagai penghuni</Link>
    </section>
  )
}
