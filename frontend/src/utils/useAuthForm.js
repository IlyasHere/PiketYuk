import { useState } from 'react'
import { useApiAction } from './useApiAction.js'

export function useAuthForm(validate, send) {
  const [fields, setFields] = useState({})
  const { pending, error, run, clearError } = useApiAction()

  function showFieldErrors(form, errors) {
    setFields(errors)
    const firstInvalid = Array.from(form.elements).find((input) => Object.hasOwn(errors, input.name))
    firstInvalid?.focus()
  }

  function submit(event) {
    event.preventDefault()
    if (pending) return

    const form = event.currentTarget
    const values = Object.fromEntries(new FormData(form))
    const errors = validate(values, form)

    clearError()
    if (Object.keys(errors).length > 0) {
      showFieldErrors(form, errors)
      return
    }

    setFields({})
    run(async () => {
      try {
        await send(values)
      } catch (requestError) {
        const fieldErrors = Object.fromEntries(
          Object.entries(requestError.fields ?? {})
            .filter(([name]) => Object.hasOwn(values, name))
            .map(([name, messages]) => [name, messages.join(' ')]),
        )
        if (Object.keys(fieldErrors).length === 0) {
          throw requestError
        }

        showFieldErrors(form, fieldErrors)
      }
    })
  }

  function edit(event) {
    const name = event.target.name
    if (fields[name] || (name === 'password' && fields.password_confirmation)) {
      setFields((current) => {
        const next = { ...current }
        delete next[name]
        if (name === 'password') delete next.password_confirmation
        return next
      })
    }
    if (error) clearError()
  }

  return { pending, error, fields, submit, edit }
}
