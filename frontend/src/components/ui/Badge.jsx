export default function Badge({ children }) {
  return (
    <span className="inline-flex w-fit items-center rounded-md bg-zinc-100 px-2 py-1 text-xs leading-5 font-medium text-zinc-700">
      {children}
    </span>
  )
}
