import { useEffect, useRef } from 'react'

export default function Modal({ id, open, onClose, labelledBy, className = '', children }) {
  const dialogRef = useRef(null)

  useEffect(() => {
    const dialog = dialogRef.current
    if (open && !dialog.open) {
      dialog.showModal()
    } else if (!open && dialog.open) {
      dialog.close()
      // Memuat ulang tabel dapat menghapus tombol yang membuka dialog.
      if (document.activeElement === document.body) {
        dialog.closest('main')?.focus()
      }
    }
  }, [open])

  return (
    <dialog
      id={id}
      ref={dialogRef}
      aria-labelledby={labelledBy}
      onCancel={(event) => {
        event.preventDefault()
        onClose()
      }}
      onClick={(event) => {
        if (event.target === event.currentTarget) onClose()
      }}
      className={`border border-zinc-200 bg-white text-zinc-900 backdrop:bg-zinc-900/40 ${className}`}
    >
      {children}
    </dialog>
  )
}
