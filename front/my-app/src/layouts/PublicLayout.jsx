import { Link, Outlet, useNavigate } from 'react-router-dom'
import { useAuth } from '../context/AuthContext'
import Button from '../components/ui/Button'

export default function PublicLayout() {
  const { user, logout } = useAuth()
  const navigate = useNavigate()

  const onLogout = async () => {
    await logout()
    navigate('/')
  }

  return (
    <div className="min-h-screen">
      <header className="bg-white shadow">
        <div className="mx-auto flex max-w-6xl items-center justify-between px-4 py-3">
          <Link to="/" className="text-xl font-bold text-teal">حِرفة</Link>
          <nav className="flex items-center gap-3 text-sm">
            <Link to="/search">ابحث</Link>
            {user?.role === 'customer' && <><Link to="/bookings">طلباتي</Link><Link to="/wishlist">المفضّلة</Link></>}
            {user?.role === 'provider' && <Link to="/provider/bookings">الطلبات الواردة</Link>}
            {user?.role === 'admin' && <Link to="/admin/providers">لوحة الإدارة</Link>}
            {user ? (
              <Button variant="ghost" onClick={onLogout}>خروج</Button>
            ) : (
              <><Link to="/login">دخول</Link><Link to="/register"><Button>حساب جديد</Button></Link></>
            )}
          </nav>
        </div>
      </header>
      <main className="mx-auto max-w-6xl px-4 py-6">
        <Outlet />
      </main>
    </div>
  )
}
