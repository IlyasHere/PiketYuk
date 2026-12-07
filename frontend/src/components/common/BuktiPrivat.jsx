import { useCallback } from 'react'
import { jadwalService } from '../../services/jadwalService.js'
import ApiPreview from './ApiPreview.jsx'
import FotoBukti from './FotoBukti.jsx'

export default function BuktiPrivat({ scheduleId, onReady }) {
  const load = useCallback((signal) => jadwalService.getEvidence(scheduleId, signal), [scheduleId])

  return (
    <ApiPreview key={scheduleId} load={load}>
      {(blob) => <FotoBukti blob={blob} onReady={onReady} />}
    </ApiPreview>
  )
}
