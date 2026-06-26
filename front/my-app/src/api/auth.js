import api from '../lib/axios'

export const authApi = {
  register: (payload) => api.post('/register', payload).then((r) => r.data.data),
  login: (payload) => api.post('/login', payload).then((r) => r.data.data),
  logout: () => api.post('/logout').then((r) => r.data),
  me: () => api.get('/me').then((r) => r.data.data),
}
