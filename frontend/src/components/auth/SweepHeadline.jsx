import { useState } from 'react'
import maskotSapu from '../../assets/maskot-sapu.png'

export default function SweepHeadline() {
  const [ready, setReady] = useState(false)

  async function showMascot(event) {
    const image = event.currentTarget
    try {
      await image.decode()
    } catch {
      // Gambar sudah dimuat meskipun decode() tidak didukung browser.
    }
    setReady(true)
  }

  return (
    <div className={`auth-sweep${ready ? ' is-ready' : ''}`}>
      <h2 className="auth-sweep-heading">
        <span>Piket bersama,<br />lebih tertata.</span>
      </h2>
      <img className="auth-sweep-mascot" src={maskotSapu} alt="" aria-hidden="true" decoding="async" fetchPriority="high" onLoad={showMascot} />
    </div>
  )
}
