import { useState } from 'react'
import { useParams } from 'react-router-dom'
import { useMutation, useQuery } from '@tanstack/react-query'
import { providersApi } from '../api/providers'
import { bookingsApi } from '../api/bookings'
import { useAuth } from '../context/AuthContext'
import FavoriteButton from '../components/FavoriteButton'
import Field from '../components/ui/Field'
import Button from '../components/ui/Button'
import Alert from '../components/ui/Alert'
import Spinner from '../components/ui/Spinner'

export default function ProviderProfile() {
  const { id } = useParams()
  const { user } = useAuth()
  const { data: provider, isLoading } = useQuery({ queryKey: ['provider', id], queryFn: () => providersApi.show(id) })
  const [open, setOpen] = useState(false)
  const [form, setForm] = useState({ service_description: '', preferred_date: '' })
  const [msg, setMsg] = useState(null)

  const book = useMutation({
    mutationFn: () => bookingsApi.create({ provider_profile_id: Number(id), ...form }),
    onSuccess: () => { setMsg({ type: 'success', text: 'تم إرسال طلب الحجز بنجاح' }); setOpen(false); setForm({ service_description: '', preferred_date: '' }) },
    onError: (err) => setMsg({ type: 'error', text: err.response?.data?.message || 'تعذّر إرسال الطلب' }),
  })

  if (isLoading) return <Spinner />
  if (!provider) return <Alert type="error">الملف غير متوفر</Alert>

  return (
    <div className="mx-auto max-w-2xl space-y-4">
      <div className="rounded-xl bg-white p-6 shadow">
        <div className="flex items-start justify-between">
          <div>
            <h1 className="text-2xl font-bold">{provider.name}</h1>
            <p className="text-gray-500">{provider.category?.name} · {provider.city}</p>
            <p className="mt-1 text-gold">★ {provider.rating_avg} ({provider.rating_count})</p>
          </div>
          <FavoriteButton providerId={provider.id} />
        </div>
        <p className="mt-4">{provider.headline}</p>
        <p className="mt-2 text-sm text-gray-600">{provider.bio}</p>
        {msg && <div className="mt-4"><Alert type={msg.type}>{msg.text}</Alert></div>}
        {user?.role === 'customer' && (
          <Button className="mt-4" onClick={() => setOpen(true)}>احجز الآن</Button>
        )}
      </div>

      {open && (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
          <form onSubmit={(e) => { e.preventDefault(); book.mutate() }} className="w-full max-w-md space-y-4 rounded-xl bg-white p-6">
            <h2 className="text-lg font-bold">طلب حجز</h2>
            <Field as="textarea" label="وصف الخدمة المطلوبة" value={form.service_description} onChange={(e) => setForm({ ...form, service_description: e.target.value })} required />
            <Field type="date" label="التاريخ المفضّل" value={form.preferred_date} onChange={(e) => setForm({ ...form, preferred_date: e.target.value })} />
            <div className="flex gap-2">
              <Button type="submit" disabled={book.isPending}>إرسال</Button>
              <Button type="button" variant="ghost" onClick={() => setOpen(false)}>إلغاء</Button>
            </div>
          </form>
        </div>
      )}
    </div>
  )
}
