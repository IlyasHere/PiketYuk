export default function Card({ className = '', children }) {
  return <div className={`min-w-0 rounded-xl border border-zinc-200 bg-white p-4 sm:p-5 ${className}`}>{children}</div>
}
