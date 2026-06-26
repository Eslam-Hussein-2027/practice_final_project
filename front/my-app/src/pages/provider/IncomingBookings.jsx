import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { bookingsApi } from '../../api/bookings'
import Button from '../../components/ui/Button'
import Spinner from '../../components/ui/Spinner'

const STATUS_AR = { pending: 'قيد الانتظار', accepted: 'مقبول', rejected: 'مرفوض', cancelled: 'ملغى' }

export default function IncomingBookings() {
  const qc = useQueryClient()
  const { data: bookings = [], isLoading } = useQuery({ queryKey: ['bookings'], queryFn: bookingsApi.list })
  const accept = useMutation({ mutationFn: bookingsApi.accept, onSuccess: () => qc.invalidateQueries({ queryKey: ['bookings'] }) })
  const reject = useMutation({ mutationFn: bookingsApi.reject, onSuccess: () => qc.invalidateQueries({ queryKey: ['bookings'] }) })

  if (isLoading) return <Spinner />

  return (
    <div className="space-y-4">
      <h1 className="text-xl font-bold">الطلبات الواردة</h1>
      {bookings.length === 0 && <p className="text-gray-500">لا توجد طلبات</p>}
      {bookings.map((b) => (
        <div key={b.id} className="rounded-xl bg-white p-4 shadow">
          <div className="flex items-center justify-between">
            <h3 className="font-bold">{b.customer?.name}</h3>
            <span className="text-sm">{STATUS_AR[b.status]}</span>
          </div>
          <p className="mt-1 text-sm text-gray-600">{b.service_description}</p>
          {b.status === 'pending' && (
            <div className="mt-3 flex gap-2">
              <Button onClick={() => accept.mutate(b.id)}>قبول</Button>
              <Button variant="danger" onClick={() => reject.mutate(b.id)}>رفض</Button>
            </div>
          )}
        </div>
      ))}
    </div>
  )
}
