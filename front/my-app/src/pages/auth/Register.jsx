import { useState } from 'react'
import { useQuery } from '@tanstack/react-query'
import { useNavigate } from 'react-router-dom'
import { useAuth } from '../../context/AuthContext'
import { providersApi } from '../../api/providers'
import Field from '../../components/ui/Field'
import Button from '../../components/ui/Button'
import Alert from '../../components/ui/Alert'

export default function Register() {
  const { register } = useAuth()
  const navigate = useNavigate()
  const { data: categories = [] } = useQuery({ queryKey: ['categories'], queryFn: providersApi.categories })
  const [form, setForm] = useState({ name: '', email: '', phone: '', password: '', password_confirmation: '', role: 'customer', city: '', category_id: '', headline: '' })
  const [errors, setErrors] = useState({})
  const [busy, setBusy] = useState(false)

  const set = (k) => (e) => setForm({ ...form, [k]: e.target.value })

  const submit = async (e) => {
    e.preventDefault()
    setBusy(true)
    setErrors({})
    try {
      const user = await register(form)
      navigate(user.role === 'provider' ? '/provider/bookings' : '/')
    } catch (err) {
      setErrors(err.response?.data?.errors || { _: [err.response?.data?.message || 'خطأ'] })
    } finally {
      setBusy(false)
    }
  }

  return (
    <form onSubmit={submit} className="mx-auto max-w-md space-y-4 rounded-xl bg-white p-6 shadow">
      <h1 className="text-xl font-bold">إنشاء حساب</h1>
      {errors._ && <Alert type="error">{errors._[0]}</Alert>}
      <Field label="الاسم" value={form.name} onChange={set('name')} error={errors.name?.[0]} required />
      <Field label="البريد الإلكتروني" type="email" value={form.email} onChange={set('email')} error={errors.email?.[0]} required />
      <Field label="الهاتف" value={form.phone} onChange={set('phone')} error={errors.phone?.[0]} />
      <Field label="المدينة" value={form.city} onChange={set('city')} error={errors.city?.[0]} />
      <Field as="select" label="نوع الحساب" value={form.role} onChange={set('role')}>
        <option value="customer">عميل</option>
        <option value="provider">مزوّد خدمة</option>
      </Field>
      {form.role === 'provider' && (
        <>
          <Field as="select" label="التصنيف" value={form.category_id} onChange={set('category_id')} error={errors.category_id?.[0]} required>
            <option value="">اختر تصنيفاً</option>
            {categories.map((c) => <option key={c.id} value={c.id}>{c.name}</option>)}
          </Field>
          <Field label="نبذة مختصرة" value={form.headline} onChange={set('headline')} error={errors.headline?.[0]} />
        </>
      )}
      <Field label="كلمة المرور" type="password" value={form.password} onChange={set('password')} error={errors.password?.[0]} required />
      <Field label="تأكيد كلمة المرور" type="password" value={form.password_confirmation} onChange={set('password_confirmation')} required />
      <Button type="submit" disabled={busy} className="w-full">{busy ? '...' : 'تسجيل'}</Button>
    </form>
  )
}
