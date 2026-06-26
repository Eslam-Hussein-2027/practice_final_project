import api from '../lib/axios'

export const providersApi = {
  categories: () => api.get('/categories').then((r) => r.data.data),
  list: (params) => api.get('/providers', { params }).then((r) => r.data.data), // {items, meta}
  show: (id) => api.get(`/providers/${id}`).then((r) => r.data.data),
}
