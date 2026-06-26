import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { bookingsApi } from '../../api/bookings'
import Button from '../../components/ui/Button'
import Spinner from '../../components/ui/Spinner'

const STATUS_AR = { pending: 'قيد الانتظار', accepted: 'مقبول', rejected: 'مرفوض', cancelled: 'ملغى' }

export default function MyBookings() {
  const qc = useQueryClient()
  const { data: bookings = [], isLoading } = useQuery({ queryKey: ['bookings'], queryFn: bookingsApi.list })
  const cancel = useMutation({ mutationFn: bookingsApi.cancel, onSuccess: () => qc.invalidateQueries({ queryKey: ['bookings'] }) })

  if (isLoading) return <Spinner />

  return (
    <div className="space-y-4">
      <h1 className="text-xl font-bold">طلباتي</h1>
      {bookings.length === 0 && <p className="text-gray-500">لا توجد طلبات بعد</p>}
      {bookings.map((b) => (
        <div key={b.id} className="rounded-xl bg-white p-4 shadow">
          <div className="flex items-center justify-between">
            <h3 className="font-bold">{b.provider?.name}</h3>
            <span className="text-sm">{STATUS_AR[b.status]}</span>
          </div>
          <p className="mt-1 text-sm text-gray-600">{b.service_description}</p>
          {b.preferred_date && <p className="text-xs text-gray-400">التاريخ: {b.preferred_date}</p>}
          {['pending', 'accepted'].includes(b.status) && (
            <Button variant="danger" className="mt-3" onClick={() => cancel.mutate(b.id)}>إلغاء</Button>
          )}
        </div>
      ))}
    </div>
  )
}
