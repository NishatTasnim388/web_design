import { Route, Routes } from 'react-router-dom'
import Placeholder from './components/Placeholder'
import ProtectedRoute from './components/ProtectedRoute'
import DashboardLayout from './layouts/DashboardLayout'
import PublicLayout from './layouts/PublicLayout'
import AdminDashboard from './pages/admin/AdminDashboard'
import AdminOrderDetail from './pages/admin/AdminOrderDetail'
import AdminOrders from './pages/admin/AdminOrders'
import Login from './pages/auth/Login'
import Register from './pages/auth/Register'
import CustomerDashboard from './pages/customer/CustomerDashboard'
import MyOrders from './pages/customer/MyOrders'
import OrderDetail from './pages/customer/OrderDetail'
import PlaceOrder from './pages/customer/PlaceOrder'
import Contact from './pages/public/Contact'
import Home from './pages/public/Home'
import Portfolio from './pages/public/Portfolio'
import Services from './pages/public/Services'
import MyTasks from './pages/team/MyTasks'

// The list of pages: which component is shown for which URL.
// A <Route> without a path (element={<Layout />}) wraps its child pages in that layout.
export default function App() {
  return (
    <Routes>
      {/* 1. Public website: anyone can open these */}
      <Route element={<PublicLayout />}>
        <Route path="/" element={<Home />} />
        <Route path="/services" element={<Services />} />
        <Route path="/portfolio" element={<Portfolio />} />
        <Route path="/contact" element={<Contact />} />
      </Route>

      {/* Login and Register have their own full-page design */}
      <Route path="/login" element={<Login />} />
      <Route path="/admin/login" element={<Login adminOnly />} />
      <Route path="/register" element={<Register />} />

      {/* 2. Customer area: only role "customer" */}
      <Route element={<ProtectedRoute roles={['customer']} />}>
        <Route element={<DashboardLayout />}>
          <Route path="/customer" element={<CustomerDashboard />} />
          <Route path="/customer/orders/new" element={<PlaceOrder />} />
          <Route path="/customer/orders" element={<MyOrders />} />
          <Route path="/customer/orders/:id" element={<OrderDetail />} />
          <Route path="/customer/profile" element={<Placeholder title="Profile" />} />
        </Route>
      </Route>

      {/* 3. Admin area: only role "admin" */}
      <Route element={<ProtectedRoute roles={['admin']} />}>
        <Route element={<DashboardLayout />}>
          <Route path="/admin" element={<AdminDashboard />} />
          <Route path="/admin/orders" element={<AdminOrders />} />
          <Route path="/admin/orders/:id" element={<AdminOrderDetail />} />
          <Route path="/admin/team" element={<Placeholder title="Team Members" />} />
          <Route path="/admin/projects" element={<Placeholder title="Projects" />} />
        </Route>
      </Route>

      {/* 4. Team member area: only role "team_member" */}
      <Route element={<ProtectedRoute roles={['team_member']} />}>
        <Route element={<DashboardLayout />}>
          <Route path="/team" element={<MyTasks />} />
        </Route>
      </Route>

      <Route path="*" element={<Placeholder title="Page not found" note="Check the address and try again." />} />
    </Routes>
  )
}
