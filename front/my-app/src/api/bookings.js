import api from '../lib/axios'

export const bookingsApi = {
  list: () => api.get('/bookings').then((r) => r.data.data),
  create: (payload) => api.post('/bookings', payload).then((r) => r.data.data),
  accept: (id) => api.patch(`/bookings/${id}/accept`).then((r) => r.data.data),
  reject: (id) => api.patch(`/bookings/${id}/reject`).then((r) => r.data.data),
  cancel: (id) => api.patch(`/bookings/${id}/cancel`).then((r) => r.data.data),
}
