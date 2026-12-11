import { useEffect, useRef, useState } from 'react'

export default function FotoBukti({ blob, alt = 'Foto bukti piket', onReady }) {
  const imageRef = useRef(null)
  const [failedBlob, setFailedBlob] = useState(null)
  const invalid = failedBlob === blob

  useEffect(() => {
    const image = imageRef.current
    const url = globalThis.URL.createObjectURL(blob)
    image.src = url
    return () => {
      image.removeAttribute('src')
      globalThis.URL.revokeObjectURL(url)
    }
  }, [blob])

  return (
    <>
      <img
        ref={imageRef}
        alt={alt}
        hidden={invalid}
        className="max-h-[45dvh] w-full rounded-xl border border-slate-200 bg-slate-50 object-contain"
        onLoad={() => {
          setFailedBlob(null)
          onReady?.(true)
        }}
        onError={() => {
          setFailedBlob(blob)
          onReady?.(false)
        }}
      />
      {invalid && <p role="alert" className="text-sm text-slate-700">Foto bukti tidak dapat ditampilkan.</p>}
    </>
  )
}
