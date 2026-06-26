import api from '../lib/axios'

export const adminApi = {
  providers: (status = 'pending') => api.get('/admin/providers', { params: { status } }).then((r) => r.data.data),
  approve: (id) => api.patch(`/admin/providers/${id}/approve`).then((r) => r.data.data),
  reject: (id) => api.patch(`/admin/providers/${id}/reject`).then((r) => r.data.data),
}
