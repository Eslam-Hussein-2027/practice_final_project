import { Link } from 'react-router-dom'
import FavoriteButton from './FavoriteButton'

export default function ProviderCard({ provider }) {
  return (
    <div className="rounded-xl bg-white p-4 shadow transition hover:shadow-md">
      <div className="flex items-start justify-between">
        <div>
          <h3 className="font-bold">{provider.name}</h3>
          <p className="text-sm text-gray-500">{provider.category?.name} · {provider.city}</p>
        </div>
        <FavoriteButton providerId={provider.id} />
      </div>
      <p className="mt-2 text-sm">{provider.headline}</p>
      <div className="mt-3 flex items-center justify-between">
        <span className="text-sm text-gold">★ {provider.rating_avg} ({provider.rating_count})</span>
        <Link to={`/providers/${provider.id}`} className="text-sm font-medium text-teal">عرض الملف</Link>
      </div>
    </div>
  )
}
