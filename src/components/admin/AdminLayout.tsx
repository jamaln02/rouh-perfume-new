import { useEffect, useState } from "react";
import { Navigate, Outlet, useLocation, Link, useNavigate } from "react-router-dom";
import { useAuth } from "@/hooks/useAuth";
import { useLanguage } from "@/contexts/LanguageContext";
import { withAuthHeaders } from "@/lib/auth";
import { toast } from "sonner";
import {
  Sidebar,
  SidebarContent,
  SidebarGroup,
  SidebarGroupContent,
  SidebarGroupLabel,
  SidebarMenu,
  SidebarMenuButton,
  SidebarMenuItem,
  SidebarProvider,
  SidebarTrigger,
} from "@/components/ui/sidebar";
import { LayoutDashboard, Package, FolderTree, ShoppingCart, Users, LogOut, Home, Star, Tag, Bell, Upload, User, Bug, PackageCheck, Droplets, Boxes } from "lucide-react";
import { Button } from "@/components/ui/button";

const AdminLayout = () => {
  const { user, loading, isAdmin, signOut } = useAuth();
  const { lang } = useLanguage();
  const apiBaseUrl = (import.meta.env.VITE_API_URL as string | undefined) ?? "http://127.0.0.1:8000";
  const location = useLocation();
  const navigate = useNavigate();
  const [unreadOrders, setUnreadOrders] = useState<number>(0);
  const [latestOrderId, setLatestOrderId] = useState<string | null>(null);

  // Request browser notification permission once
  useEffect(() => {
    if (isAdmin && typeof Notification !== "undefined" && Notification.permission === "default") {
      Notification.requestPermission().catch(() => {});
    }
  }, [isAdmin]);

  useEffect(() => {
    if (!isAdmin) return;

    let isMounted = true;

    const notifyForNewOrder = (o: { id: string; customer_name: string; total: number }) => {
      setUnreadOrders((n) => n + 1);
      try {
        const audioContextClass = (window as unknown as { AudioContext?: typeof AudioContext; webkitAudioContext?: typeof AudioContext }).AudioContext
          || (window as unknown as { AudioContext?: typeof AudioContext; webkitAudioContext?: typeof AudioContext }).webkitAudioContext;
        if (!audioContextClass) throw new Error("AudioContext not available");
        const ctx = new audioContextClass();
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();
        osc.connect(gain);
        gain.connect(ctx.destination);
        osc.frequency.value = 880;
        gain.gain.setValueAtTime(0.0001, ctx.currentTime);
        gain.gain.exponentialRampToValueAtTime(0.2, ctx.currentTime + 0.01);
        gain.gain.exponentialRampToValueAtTime(0.0001, ctx.currentTime + 0.4);
        osc.start();
        osc.stop(ctx.currentTime + 0.4);
      } catch (_) { /* ignore */ }

      try {
        if (typeof Notification !== "undefined" && Notification.permission === "granted") {
          const n = new Notification(
            lang === "ar" ? "🛒 طلب جديد" : "🛒 New Order",
            {
              body: `${o.customer_name} — ${o.total.toLocaleString()} SYP`,
              icon: "/favicon.ico",
              tag: `order-${o.id}`,
            }
          );
          n.onclick = () => {
            window.focus();
            navigate("/admin/orders");
            n.close();
          };
        }
      } catch (_) { /* ignore */ }

      toast.success(
        lang === "ar"
          ? `🛒 طلب جديد من ${o.customer_name}`
          : `🛒 New order from ${o.customer_name}`,
        {
          description: `${o.total.toLocaleString()} SYP`,
          duration: 8000,
          action: {
            label: lang === "ar" ? "عرض" : "View",
            onClick: () => { setUnreadOrders(0); navigate("/admin/orders"); },
          },
        }
      );
    };

    const pollOrders = async () => {
      try {
        const response = await window.fetch(`${apiBaseUrl}/api/admin/orders`, {
          headers: withAuthHeaders({ Accept: "application/json" }),
        });
        const data = await response.json();
        const firstOrder = (data?.orders || [])[0] as { id: string; customer_name: string; total: number } | undefined;

        if (!isMounted || !firstOrder) return;
        if (!latestOrderId) {
          setLatestOrderId(firstOrder.id);
          return;
        }

        if (firstOrder.id !== latestOrderId) {
          setLatestOrderId(firstOrder.id);
          notifyForNewOrder(firstOrder);
        }
      } catch {
        // Ignore polling failures silently.
      }
    };

    void pollOrders();
    const timer = window.setInterval(() => { void pollOrders(); }, 15000);

    return () => {
      isMounted = false;
      window.clearInterval(timer);
    };
  }, [apiBaseUrl, isAdmin, lang, latestOrderId, navigate]);

  // Clear the badge when the admin opens the orders page
  useEffect(() => {
    if (location.pathname === "/admin/orders") setUnreadOrders(0);
  }, [location.pathname]);

  if (loading) return <div className="min-h-screen flex items-center justify-center"><div className="animate-spin h-8 w-8 border-2 border-primary border-t-transparent rounded-full" /></div>;
  if (!user) return <Navigate to="/auth" replace />;
  if (!isAdmin) return <Navigate to="/" replace />;

  const t = {
    dashboard: lang === "ar" ? "لوحة التحكم" : "Dashboard",
    products: lang === "ar" ? "المنتجات" : "Products",
    categories: lang === "ar" ? "التصنيفات" : "Categories",
    orders: lang === "ar" ? "الطلبات" : "Orders",
    orderPreparation: lang === "ar" ? "تجهيز الطلبات" : "Order Preparation",
    users: lang === "ar" ? "المستخدمون" : "Users",
    reviews: lang === "ar" ? "التقييمات" : "Reviews",
    coupons: lang === "ar" ? "الكوبونات" : "Coupons",
bulkImport: lang === "ar" ? "استيراد بالجملة" : "Bulk Import",
    systemDebug: lang === "ar" ? "تصحيح النظام" : "System Debug",
    finishedGoods: lang === "ar" ? "المنتجات التامة" : "Finished Goods",
    customers: lang === "ar" ? "العملاء" : "Customers",
    admin: lang === "ar" ? "إدارة روح" : "Rouh Admin",
    backToSite: lang === "ar" ? "العودة للموقع" : "Back to Site",
    logout: lang === "ar" ? "تسجيل الخروج" : "Sign Out",
  };

  const menuItems = [
    { title: t.dashboard, url: "/admin", icon: LayoutDashboard },
    { title: t.products, url: "/admin/products", icon: Package },
    { title: t.categories, url: "/admin/categories", icon: FolderTree },
    { title: t.orders, url: "/admin/orders", icon: ShoppingCart },
    { title: lang === "ar" ? "إدارة التصنيع" : "Manufacturing", url: "/admin/manufacturing", icon: Droplets },
    { title: t.customers, url: "/admin/customers", icon: User },
    { title: t.users, url: "/admin/users", icon: Users },
    { title: t.reviews, url: "/admin/reviews", icon: Star },
    { title: t.coupons, url: "/admin/coupons", icon: Tag },
{ title: t.bulkImport, url: "/admin/bulk-import", icon: Upload },
    { title: t.finishedGoods, url: "/admin/finished-goods", icon: Boxes },
    { title: t.systemDebug, url: "/admin/system-debug", icon: Bug },
  ];

  const isActive = (url: string) => location.pathname === url;

  return (
    <SidebarProvider>
      <div className="min-h-screen flex w-full bg-background">
        <Sidebar collapsible="icon" className="border-e border-border">
          <SidebarContent>
            <SidebarGroup>
              <SidebarGroupLabel className="text-primary font-display text-base px-3 py-2 truncate">
                {t.admin}
              </SidebarGroupLabel>
              <SidebarGroupContent>
                <SidebarMenu>
                  {menuItems.map((item) => (
                    <SidebarMenuItem key={item.url}>
                      <SidebarMenuButton asChild tooltip={item.title}>
                        <Link
                          to={item.url}
                          className={`flex items-center gap-3 px-3 py-2 rounded-lg transition-colors text-sm ${
                            isActive(item.url)
                              ? "bg-primary/10 text-primary font-medium"
                              : "text-muted-foreground hover:text-foreground hover:bg-muted"
                          }`}
                        >
                          <item.icon className="h-4 w-4 shrink-0" />
                          <span className="truncate">{item.title}</span>
                        </Link>
                      </SidebarMenuButton>
                    </SidebarMenuItem>
                  ))}
                </SidebarMenu>
              </SidebarGroupContent>
            </SidebarGroup>

            <div className="mt-auto p-2 space-y-1">
              <Button variant="ghost" size="sm" className="w-full justify-start gap-2 text-muted-foreground" asChild>
                <Link to="/"><Home className="h-4 w-4" /> {t.backToSite}</Link>
              </Button>
              <Button variant="ghost" size="sm" className="w-full justify-start gap-2 text-destructive" onClick={signOut}>
                <LogOut className="h-4 w-4" /> {t.logout}
              </Button>
            </div>
          </SidebarContent>
        </Sidebar>

        <div className="flex-1 flex flex-col min-w-0">
          <header className="h-14 flex items-center border-b border-border px-3 sm:px-4 sticky top-0 bg-background/95 backdrop-blur z-30">
            <SidebarTrigger />
            <div className="ms-auto flex items-center gap-2">
              <Link
                to="/admin/orders"
                className="relative p-2 rounded-lg hover:bg-muted transition-colors"
                aria-label={lang === "ar" ? "الإشعارات" : "Notifications"}
                title={lang === "ar" ? "الطلبات الجديدة" : "New orders"}
              >
                <Bell className="h-5 w-5 text-muted-foreground" />
                {unreadOrders > 0 && (
                  <span className="absolute -top-0.5 -right-0.5 bg-primary text-primary-foreground text-[10px] min-w-[18px] h-[18px] px-1 rounded-full flex items-center justify-center font-bold leading-none">
                    {unreadOrders}
                  </span>
                )}
              </Link>
            </div>
          </header>
          <main className="flex-1 p-3 sm:p-4 lg:p-6 overflow-x-hidden overflow-y-auto">
            <div className="max-w-full">
              <Outlet />
            </div>
          </main>
        </div>
      </div>
    </SidebarProvider>
  );
};

export default AdminLayout;
