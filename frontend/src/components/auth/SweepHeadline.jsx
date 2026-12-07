import maskotSapu from '../../assets/maskot-sapu.png'

export default function SweepHeadline() {
  return (
    <div className="auth-sweep">
      <h2 className="auth-sweep-heading">
        <span>Piket bersama,<br />lebih tertata.</span>
      </h2>
      <img className="auth-sweep-mascot" src={maskotSapu} alt="" aria-hidden="true" />
    </div>
  )
}
