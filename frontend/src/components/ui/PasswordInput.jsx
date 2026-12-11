import { Eye, EyeOff } from 'lucide-react'
import { useState } from 'react'
import Input from './Input.jsx'

export default function PasswordInput({ label, ...props }) {
  const [visible, setVisible] = useState(false)
  const Icon = visible ? EyeOff : Eye
  const action = visible ? 'Sembunyikan' : 'Tampilkan'

  return (
    <Input
      {...props}
      label={label}
      type={visible ? 'text' : 'password'}
      autoCapitalize="none"
      spellCheck={false}
      endAdornment={
        <button
          type="button"
          aria-label={`${action} ${label.toLowerCase()}`}
          className="absolute inset-y-0 right-0 inline-flex w-11 items-center justify-center rounded-r-lg text-slate-600 hover:text-brand-600 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-brand-600"
          onClick={() => setVisible((current) => !current)}
        >
          <Icon size={18} aria-hidden="true" />
        </button>
      }
    />
  )
}
