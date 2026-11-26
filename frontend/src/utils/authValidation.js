export function validateLogin(values, form) {
  const errors = {}
  if (!values.email.trim()) {
    errors.email = 'Email wajib diisi.'
  } else if (form.elements.namedItem('email').validity.typeMismatch || values.email.length > 254) {
    errors.email = 'Masukkan email yang valid dengan maksimal 254 karakter.'
  }

  if (!values.password.trim()) {
    errors.password = 'Kata sandi wajib diisi.'
  } else if (new globalThis.TextEncoder().encode(values.password).length > 72 || values.password.includes('\0')) {
    errors.password = 'Kata sandi maksimal 72 byte dan tidak boleh mengandung karakter null.'
  }

  return errors
}

export function validateRegistration(values, form) {
  const errors = validateLogin(values, form)
  if (!/^PY[ABCDEFGHJKMNPQRSTUVWXYZ2-9]{4}$/i.test(values.kode_registrasi.trim())) {
    errors.kode_registrasi = 'Masukkan kode 6 karakter yang diawali PY, seperti PY8K2X.'
  }
  if (!errors.password && Array.from(values.password).length < 8) {
    errors.password = 'Kata sandi minimal 8 karakter.'
  }
  if (!values.password_confirmation) {
    errors.password_confirmation = 'Konfirmasi kata sandi wajib diisi.'
  } else if (values.password_confirmation !== values.password) {
    errors.password_confirmation = 'Konfirmasi kata sandi tidak cocok.'
  }

  return errors
}
