export default function Button({ variant = 'primary', className = '', ...props }) {
  const base = 'inline-flex items-center justify-center rounded-lg px-4 py-2 font-medium transition disabled:opacity-50'
  const variants = {
    primary: 'bg-teal text-white hover:bg-teal-dark',
    gold: 'bg-gold text-white hover:opacity-90',
    ghost: 'bg-transparent text-teal hover:bg-cream',
    danger: 'bg-red-600 text-white hover:bg-red-700',
  }
  return <button className={`${base} ${variants[variant]} ${className}`} {...props} />
}
