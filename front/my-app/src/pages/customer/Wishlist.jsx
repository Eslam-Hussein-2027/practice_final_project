import { useQuery } from '@tanstack/react-query'
import { wishlistApi } from '../../api/wishlist'
import ProviderCard from '../../components/ProviderCard'
import Spinner from '../../components/ui/Spinner'

export default function Wishlist() {
  const { data: providers = [], isLoading } = useQuery({ queryKey: ['wishlist'], queryFn: wishlistApi.list })
  if (isLoading) return <Spinner />

  return (
    <div className="space-y-4">
      <h1 className="text-xl font-bold">المفضّلة</h1>
      {providers.length === 0 ? (
        <p className="text-gray-500">قائمة المفضّلة فارغة</p>
      ) : (
        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
          {providers.map((p) => <ProviderCard key={p.id} provider={p} />)}
        </div>
      )}
    </div>
  )
}
