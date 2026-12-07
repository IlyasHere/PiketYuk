import { Link, useNavigate } from 'react-router'
import ApiFeedback from '../../components/common/ApiFeedback.jsx'
import Button from '../../components/ui/Button.jsx'
import Input from '../../components/ui/Input.jsx'
import PasswordInput from '../../components/ui/PasswordInput.jsx'
import { useAuth } from '../../context/AuthContext.jsx'
import { validateRegistration } from '../../utils/authValidation.js'
import { useAuthForm } from '../../utils/useAuthForm.js'

export default function RegisterPage() {
  const { register } = useAuth()
  const navigate = useNavigate()
  const { pending, error, fields, submit, edit } = useAuthForm(validateRegistration, async (details) => {
    await register(details)
    navigate('/login', { replace: true, state: { registered: true } })
  })

  return (
    <section className="space-y-4">
      <div className="space-y-1"><p className="text-sm font-semibold text-brand-600">Bergabung dengan PiketYuk</p><h1 className="text-2xl font-semibold tracking-tight text-slate-900 sm:text-[28px]">Registrasi penghuni</h1></div>
      <p className="text-sm text-slate-600">Gunakan kode registrasi dari pengelola kos.</p>
      <form className="space-y-4" noValidate aria-busy={pending} onSubmit={submit} onChange={edit}>
        <Input label="Kode registrasi" name="kode_registrasi" placeholder="PY8K2X" autoCapitalize="characters" spellCheck={false} error={fields.kode_registrasi} required />
        <Input label="Email" name="email" type="email" autoComplete="username" error={fields.email} required />
        <PasswordInput label="Kata sandi" name="password" autoComplete="new-password" error={fields.password} required />
        <PasswordInput label="Konfirmasi kata sandi" name="password_confirmation" autoComplete="new-password" error={fields.password_confirmation} required />
        <Button className="w-full" type="submit" disabled={pending}>Daftar</Button>
      </form>
      <ApiFeedback pending={pending} error={error} loadingText="Sedang mendaftar…" />
      <Link className="inline-block rounded text-sm font-semibold text-brand-700 underline underline-offset-4 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600" to="/login">Kembali ke halaman masuk</Link>
    </section>
  )
}
