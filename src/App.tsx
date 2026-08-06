import { QueryClient, QueryClientProvider } from "@tanstack/react-query";
import { BrowserRouter, Outlet, Route, Routes } from "react-router-dom";
import { Toaster as Sonner } from "@/components/ui/sonner";
import { TooltipProvider } from "@/components/ui/tooltip";
import { LanguageProvider } from "@/contexts/LanguageContext";
import { CartProvider } from "@/contexts/CartContext";
import { WishlistProvider } from "@/contexts/WishlistContext";
import { ComparisonProvider } from "@/contexts/ComparisonContext";
import { ErrorProvider } from "@/contexts/ErrorContext";
import { AuthProvider } from "@/hooks/useAuth";
import Navbar from "@/components/Navbar";
import Footer from "@/components/Footer";
import WhatsAppButton from "@/components/WhatsAppButton";
import { ScrollToTop } from "@/components/ScrollToTop";
import FloatingAddToCart from "@/components/FloatingAddToCart";
import Index from "./pages/Index";
import Shop from "./pages/Shop";
import ProductDetails from "./pages/ProductDetails";
import About from "./pages/About";
import Contact from "./pages/Contact";
import Cart from "./pages/Cart";
import Checkout from "./pages/Checkout";
import Auth from "./pages/Auth";
import AdminLayout from "./components/admin/AdminLayout";
import Dashboard from "./pages/admin/Dashboard";
import AdminProducts from "./pages/admin/AdminProducts";
import AdminCategories from "./pages/admin/AdminCategories";
import AdminOrders from "./pages/admin/AdminOrders";
import OrderPreparation from "./pages/admin/OrderPreparation";
import ManufacturingManagement from "./pages/admin/ManufacturingManagement";
import AdminUsers from "./pages/admin/AdminUsers";
import Quiz from "./pages/Quiz";
import OrderSuccess from "./pages/OrderSuccess";
import Wishlist from "./pages/Wishlist";
import TrackOrder from "./pages/TrackOrder";
import AdminReviews from "./pages/admin/AdminReviews";
import AdminCoupons from "./pages/admin/AdminCoupons";
import BulkImport from "./pages/admin/BulkImport";
import CustomerManagement from "./pages/admin/CustomerManagement";
import SystemDebug from "./pages/admin/SystemDebug";
import FinishedGoods from "./pages/admin/FinishedGoods";
import NotFound from "./pages/NotFound";
import Compare from "./pages/Compare";
import Bundles from "./pages/Bundles";
import FAQ from "./pages/FAQ";

const queryClient = new QueryClient();

const PublicLayout = () => (
  <>
    <Navbar />
    <Outlet />
    <Footer />
    <WhatsAppButton />
    <ScrollToTop />
    <FloatingAddToCart />
  </>
);

const App = () => (
  <QueryClientProvider client={queryClient}>
    <TooltipProvider>
      <ErrorProvider>
        <LanguageProvider>
          <AuthProvider>
            <CartProvider>
              <WishlistProvider>
                <ComparisonProvider>
                  <Sonner />
                  <BrowserRouter>
                    <Routes>
                      {/* Admin routes - no Navbar/Footer */}
                      <Route path="/admin" element={<AdminLayout />}>
                        <Route index element={<Dashboard />} />
                        <Route path="products" element={<AdminProducts />} />
                        <Route path="categories" element={<AdminCategories />} />
                        <Route path="orders" element={<AdminOrders />} />
                        <Route path="order-preparation" element={<OrderPreparation />} />
                        <Route path="manufacturing" element={<ManufacturingManagement />} />
                        <Route path="customers" element={<CustomerManagement />} />
                        <Route path="users" element={<AdminUsers />} />
                        <Route path="reviews" element={<AdminReviews />} />
                        <Route path="coupons" element={<AdminCoupons />} />
<Route path="bulk-import" element={<BulkImport />} />
                        <Route path="system-debug" element={<SystemDebug />} />
                        <Route path="finished-goods" element={<FinishedGoods />} />
                      </Route>

                      <Route path="/auth" element={<Auth />} />

                      <Route element={<PublicLayout />}>
                        <Route index element={<Index />} />
                        <Route path="shop" element={<Shop />} />
                        <Route path="product/:id" element={<ProductDetails />} />
                        <Route path="about" element={<About />} />
                        <Route path="contact" element={<Contact />} />
                        <Route path="cart" element={<Cart />} />
                        <Route path="checkout" element={<Checkout />} />
                        <Route path="quiz" element={<Quiz />} />
                        <Route path="wishlist" element={<Wishlist />} />
                        <Route path="compare" element={<Compare />} />
                        <Route path="bundles" element={<Bundles />} />
                        <Route path="track" element={<TrackOrder />} />
                        <Route path="faq" element={<FAQ />} />
                        <Route path="order-success/:id" element={<OrderSuccess />} />
                        <Route path="*" element={<NotFound />} />
                      </Route>
                    </Routes>
                  </BrowserRouter>
                </ComparisonProvider>
              </WishlistProvider>
            </CartProvider>
          </AuthProvider>
        </LanguageProvider>
      </ErrorProvider>
    </TooltipProvider>
  </QueryClientProvider>
);

export default App;
