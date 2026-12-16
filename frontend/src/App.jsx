import { Route, Routes } from 'react-router-dom'
import Layout from './components/Layout.jsx'
import ProtectedRoute from './components/ProtectedRoute.jsx'
import AdminCategoriesPage from './pages/admin/AdminCategoriesPage.jsx'
import AdminOrderDetailPage from './pages/admin/AdminOrderDetailPage.jsx'
import AdminOrdersPage from './pages/admin/AdminOrdersPage.jsx'
import AdminProductFormPage from './pages/admin/AdminProductFormPage.jsx'
import AdminProductsPage from './pages/admin/AdminProductsPage.jsx'
import CartPage from './pages/CartPage.jsx'
import CheckoutSuccessPage from './pages/CheckoutSuccessPage.jsx'
import LoginPage from './pages/LoginPage.jsx'
import MyOrdersPage from './pages/MyOrdersPage.jsx'
import NotFoundPage from './pages/NotFoundPage.jsx'
import ProductDetailPage from './pages/ProductDetailPage.jsx'
import ProductsPage from './pages/ProductsPage.jsx'
import RegisterPage from './pages/RegisterPage.jsx'

function AdminOnly({ children }) {
  return <ProtectedRoute adminOnly>{children}</ProtectedRoute>
}

export default function App() {
  return (
    <Routes>
      <Route element={<Layout />}>
        <Route index element={<ProductsPage />} />
        <Route path="products/:slug" element={<ProductDetailPage />} />
        <Route path="cart" element={<CartPage />} />
        <Route path="checkout/success" element={<ProtectedRoute><CheckoutSuccessPage /></ProtectedRoute>} />
        <Route path="orders" element={<ProtectedRoute><MyOrdersPage /></ProtectedRoute>} />
        <Route path="login" element={<LoginPage />} />
        <Route path="register" element={<RegisterPage />} />

        <Route path="admin/products" element={<AdminOnly><AdminProductsPage /></AdminOnly>} />
        <Route path="admin/products/new" element={<AdminOnly><AdminProductFormPage /></AdminOnly>} />
        <Route path="admin/products/:id/edit" element={<AdminOnly><AdminProductFormPage /></AdminOnly>} />
        <Route path="admin/categories" element={<AdminOnly><AdminCategoriesPage /></AdminOnly>} />
        <Route path="admin/orders" element={<AdminOnly><AdminOrdersPage /></AdminOnly>} />
        <Route path="admin/orders/:id" element={<AdminOnly><AdminOrderDetailPage /></AdminOnly>} />

        <Route path="*" element={<NotFoundPage />} />
      </Route>
    </Routes>
  )
}
