export default function Field({ label, error, as = 'input', children, ...props }) {
  const Tag = as
  return (
    <label className="block">
      <span className="mb-1 block text-sm font-medium">{label}</span>
      {as === 'select' ? (
        <select className="w-full rounded-lg border border-gray-300 px-3 py-2" {...props}>
          {children}
        </select>
      ) : (
        <Tag className="w-full rounded-lg border border-gray-300 px-3 py-2" {...props} />
      )}
      {error && <span className="mt-1 block text-sm text-red-600">{error}</span>}
    </label>
  )
}
