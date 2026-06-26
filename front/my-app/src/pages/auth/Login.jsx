import { useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { useAuth } from '../../context/AuthContext'
import Field from '../../components/ui/Field'
import Button from '../../components/ui/Button'
import Alert from '../../components/ui/Alert'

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
      navigate(user.role === 'admin' ? '/admin/providers' : user.role === 'provider' ? '/provider/bookings' : '/')
    } catch (err) {
      setError(err.response?.data?.message || 'تعذّر تسجيل الدخول')
    } finally {
      setBusy(false)
    }
  }

  return (
    <form onSubmit={submit} className="mx-auto max-w-sm space-y-4 rounded-xl bg-white p-6 shadow">
      <h1 className="text-xl font-bold">تسجيل الدخول</h1>
      <Alert type="error">{error}</Alert>
      <Field label="البريد الإلكتروني أو الهاتف" value={form.login} onChange={(e) => setForm({ ...form, login: e.target.value })} required />
      <Field label="كلمة المرور" type="password" value={form.password} onChange={(e) => setForm({ ...form, password: e.target.value })} required />
      <Button type="submit" disabled={busy} className="w-full">{busy ? '...' : 'دخول'}</Button>
    </form>
  )
}
