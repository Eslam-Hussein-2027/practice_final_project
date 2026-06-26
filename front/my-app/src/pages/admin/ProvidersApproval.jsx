import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { adminApi } from '../../api/admin'
import Button from '../../components/ui/Button'
import Spinner from '../../components/ui/Spinner'

export default function ProvidersApproval() {
  const qc = useQueryClient()
  const { data, isLoading } = useQuery({ queryKey: ['admin', 'providers', 'pending'], queryFn: () => adminApi.providers('pending') })
  const items = data?.items || []
  const approve = useMutation({ mutationFn: adminApi.approve, onSuccess: () => qc.invalidateQueries({ queryKey: ['admin', 'providers', 'pending'] }) })
  const reject = useMutation({ mutationFn: adminApi.reject, onSuccess: () => qc.invalidateQueries({ queryKey: ['admin', 'providers', 'pending'] }) })

  if (isLoading) return <Spinner />

  return (
    <div className="space-y-4">
      <h1 className="text-xl font-bold">طلبات اعتماد الحِرفيين</h1>
      {items.length === 0 && <p className="text-gray-500">لا توجد طلبات معلّقة</p>}
      {items.map((p) => (
        <div key={p.id} className="flex items-center justify-between rounded-xl bg-white p-4 shadow">
          <div>
            <h3 className="font-bold">{p.name}</h3>
            <p className="text-sm text-gray-500">{p.category?.name} · {p.city}</p>
          </div>
          <div className="flex gap-2">
            <Button onClick={() => approve.mutate(p.id)}>اعتماد</Button>
            <Button variant="danger" onClick={() => reject.mutate(p.id)}>رفض</Button>
          </div>
        </div>
      ))}
    </div>
  )
}
