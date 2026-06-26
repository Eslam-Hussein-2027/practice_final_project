export default function Alert({ type = 'info', children }) {
  if (!children) return null
  const styles = {
    info: 'bg-teal/10 text-teal-dark',
    error: 'bg-red-50 text-red-700',
    success: 'bg-green-50 text-green-700',
  }
  return <div className={`rounded-lg px-4 py-3 text-sm ${styles[type]}`}>{children}</div>
}
