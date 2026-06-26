import { useState } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import { useAuth } from '../../context/AuthContext'
import Field from '../../components/ui/Field'
import Button from '../../components/ui/Button'
import Alert from '../../components/ui/Alert'

const DEMO = [
  { label: 'عميل', login: 'ali@herfaa.ly' },
  { label: 'حِرفي', login: 'provider1@herfaa.ly' },
  { label: 'مشرف', login: 'admin@herfaa.ly' },
]

export default function Login() {
  const { login } = useAuth()
  const navigate = useNavigate()
  const [form, setForm] = useState({ login: '', password: '' })
  const [error, setError] = useState('')
  const [busy, setBusy] = useState(false)

  const submit = async (e) => {
    e.preventDefault()
    setBusy(true)
    setError('')
    try {
      const user = await login(form)
      navigate(user.role === 'admin' ? '/admin/providers' : '/')
    } catch (err) {
      setError(err.response?.data?.message || 'تعذّر تسجيل الدخول. تحقّق من بياناتك')
    } finally {
      setBusy(false)
    }
  }

  const fillDemo = (login) => () => setForm({ login, password: 'password' })

  return (
    <div className="mx-auto my-6 grid max-w-4xl overflow-hidden rounded-2xl bg-white shadow-lg md:grid-cols-2">
      {/* Brand panel (desktop only) */}
      <div className="relative hidden flex-col justify-between bg-gradient-to-br from-teal to-teal-dark p-8 text-white md:flex">
        <div>
          <span className="text-3xl font-bold">حِرفة</span>
          <p className="mt-3 leading-relaxed text-white/85">
            منصّة الخدمات الحِرفية في ليبيا — تواصل مع أمهر الحِرفيين الموثوقين.
          </p>
        </div>
        <ul className="space-y-3 text-sm text-white/90">
          <li>✓ ابحث عن حِرفيين معتمدين</li>
          <li>✓ احجز خدمتك بسهولة</li>
          <li>✓ احفظ المفضّلين لديك</li>
        </ul>
        <div className="pointer-events-none absolute -left-10 -top-10 h-40 w-40 rounded-full bg-gold/20" />
      </div>

      {/* Form */}
      <div className="p-8">
        <div className="mb-6 text-center md:text-right">
          <h1 className="text-2xl font-bold text-ink">مرحباً بعودتك 👋</h1>
          <p className="mt-1 text-sm text-gray-500">سجّل دخولك للمتابعة</p>
        </div>

        <form onSubmit={submit} className="space-y-4">
          {error && <Alert type="error">{error}</Alert>}
          <Field
            label="البريد الإلكتروني أو الهاتف"
            value={form.login}
            onChange={(e) => setForm({ ...form, login: e.target.value })}
            placeholder="example@herfaa.ly"
            required
          />
          <Field
            label="كلمة المرور"
            type="password"
            value={form.password}
            onChange={(e) => setForm({ ...form, password: e.target.value })}
            placeholder="••••••••"
            required
          />
          <Button type="submit" disabled={busy} className="w-full">
            {busy ? 'جارٍ الدخول...' : 'تسجيل الدخول'}
          </Button>
        </form>

        <p className="mt-6 text-center text-sm text-gray-500">
          ليس لديك حساب؟{' '}
          <Link to="/register" className="font-medium text-teal hover:underline">
            أنشئ حساباً جديداً
          </Link>
        </p>

        <div className="mt-6 rounded-lg bg-cream p-3 text-xs text-gray-600">
          <p className="mb-2 font-medium">حسابات للتجربة (كلمة المرور: password):</p>
          <div className="flex flex-wrap gap-2">
            {DEMO.map((d) => (
              <button
                key={d.login}
                type="button"
                onClick={fillDemo(d.login)}
                className="rounded-md border border-teal/30 px-3 py-1 text-teal transition hover:bg-teal/10"
              >
                {d.label}
              </button>
            ))}
          </div>
        </div>
      </div>
    </div>
  )
}
