import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { wishlistApi } from '../api/wishlist'
import { useAuth } from '../context/AuthContext'

export default function FavoriteButton({ providerId }) {
  const { user } = useAuth()
  const qc = useQueryClient()
  const enabled = user?.role === 'customer'
  const { data: wishlist = [] } = useQuery({ queryKey: ['wishlist'], queryFn: wishlistApi.list, enabled })
  const isSaved = wishlist.some((p) => p.id === providerId)

  const toggle = useMutation({
    mutationFn: () => (isSaved ? wishlistApi.remove(providerId) : wishlistApi.add(providerId)),
    onSuccess: () => qc.invalidateQueries({ queryKey: ['wishlist'] }),
  })

  if (!enabled) return null
  return (
    <button type="button" onClick={() => toggle.mutate()} className="text-xl" aria-label="favorite">
      {isSaved ? '❤️' : '🤍'}
    </button>
  )
}
