import { createBrowserRouter } from 'react-router-dom'
import PublicLayout from './layouts/PublicLayout'
import GuestRoute from './routes/GuestRoute'
import ProtectedRoute from './routes/ProtectedRoute'
import Home from './pages/Home'
import Search from './pages/Search'
import ProviderProfile from './pages/ProviderProfile'
import Login from './pages/auth/Login'
import Register from './pages/auth/Register'
import MyBookings from './pages/customer/MyBookings'
import Wishlist from './pages/customer/Wishlist'
import IncomingBookings from './pages/provider/IncomingBookings'
import ProvidersApproval from './pages/admin/ProvidersApproval'

export const router = createBrowserRouter([
  {
    element: <PublicLayout />,
    children: [
      { path: '/', element: <ProtectedRoute><Home /></ProtectedRoute> },
      { path: '/search', element: <ProtectedRoute><Search /></ProtectedRoute> },
      { path: '/providers/:id', element: <ProtectedRoute><ProviderProfile /></ProtectedRoute> },
      { path: '/login', element: <GuestRoute><Login /></GuestRoute> },
      { path: '/register', element: <GuestRoute><Register /></GuestRoute> },
      { path: '/bookings', element: <ProtectedRoute roles={['customer']}><MyBookings /></ProtectedRoute> },
      { path: '/wishlist', element: <ProtectedRoute roles={['customer']}><Wishlist /></ProtectedRoute> },
      { path: '/provider/bookings', element: <ProtectedRoute roles={['provider']}><IncomingBookings /></ProtectedRoute> },
      { path: '/admin/providers', element: <ProtectedRoute roles={['admin']}><ProvidersApproval /></ProtectedRoute> },
    ],
  },
])
