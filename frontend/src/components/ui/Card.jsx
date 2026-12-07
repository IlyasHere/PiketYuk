export default function Card({ className = '', children }) {
  return <div className={`glass-card ui-card min-w-0 rounded-3xl border border-slate-200/80 p-5 sm:p-6 ${className}`}>{children}</div>
}
