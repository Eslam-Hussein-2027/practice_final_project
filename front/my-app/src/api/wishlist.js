import api from '../lib/axios'

export const wishlistApi = {
  list: () => api.get('/wishlist').then((r) => r.data.data),
  add: (providerId) => api.post('/wishlist', { provider_profile_id: providerId }).then((r) => r.data),
  remove: (providerId) => api.delete(`/wishlist/${providerId}`).then((r) => r.data),
}
