import { useState, useEffect } from "react";
import { Link, useLocation } from "react-router-dom";
import { ShoppingBag, Menu, X, Globe, Search, User, Shield, ChevronDown, Heart, Sparkles } from "lucide-react";
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger, DropdownMenuSeparator, DropdownMenuLabel } from "@/components/ui/dropdown-menu";
import { useLanguage } from "@/contexts/LanguageContext";
import { useCart } from "@/contexts/CartContext";
import { useWishlist } from "@/contexts/WishlistContext";
import { useAuth } from "@/hooks/useAuth";
import { motion, AnimatePresence } from "framer-motion";
import rouhLogo from "@/assets/rouh-logo-transparent.png";

const Navbar = () => {
  const { t, lang, setLang } = useLanguage();
  const apiBaseUrl = (import.meta.env.VITE_API_URL as string | undefined) ?? "http://127.0.0.1:8000";
  const { totalItems } = useCart();
  const { count: wishlistCount } = useWishlist();
  const { user, isAdmin, signOut } = useAuth();
  const [mobileOpen, setMobileOpen] = useState(false);
  const [searchOpen, setSearchOpen] = useState(false);
  const [scrolled, setScrolled] = useState(false);
  const [loyaltyPoints, setLoyaltyPoints] = useState<number | null>(null);
  const location = useLocation();

  useEffect(() => {
    const onScroll = () => setScrolled(window.scrollY > 30);
    window.addEventListener("scroll", onScroll, { passive: true });
    return () => window.removeEventListener("scroll", onScroll);
  }, []);

  // Close mobile menu on route change
  useEffect(() => {
    setMobileOpen(false);
    setSearchOpen(false);
  }, [location.pathname]);

  useEffect(() => {
    if (!user) { setLoyaltyPoints(null); return; }
    fetch(`${apiBaseUrl}/api/profiles/${user.id}`, { headers: { Accept: "application/json" } })
      .then((res) => res.json())
      .then((data) => setLoyaltyPoints(Number(data?.profile?.loyalty_points || 0)))
      .catch(() => setLoyaltyPoints(0));
  }, [apiBaseUrl, user]);

  const links = [
    { to: "/", label: t("home") },
    { to: "/shop", label: t("shop") },
    { to: "/quiz", label: lang === "ar" ? "اختبار العطر" : "Perfume Quiz" },
    { to: "/track", label: t("trackOrder") },
    { to: "/about", label: t("about") },
    { to: "/contact", label: t("contact") },
  ];

  const isHome = location.pathname === "/";
  const navBg = scrolled || !isHome
    ? "bg-background/95 backdrop-blur-2xl border-b border-border shadow-[0_2px_20px_-4px_rgba(0,0,0,0.08)]"
    : "bg-gradient-burgundy";
  const textColor = scrolled || !isHome ? "text-foreground" : "text-secondary-foreground";

  return (
    <nav className={`fixed top-0 left-0 right-0 z-50 transition-all duration-700 ${navBg}`}>
      <div className="container mx-auto px-4 lg:px-8">
        <div className="flex items-center justify-between h-16 lg:h-20">
          {/* Mobile menu button */}
          <button
            onClick={() => setMobileOpen(!mobileOpen)}
            className={`relative z-20 lg:hidden ${textColor} hover:text-primary transition-colors p-1`}
            aria-label="Menu"
          >
            <AnimatePresence mode="wait">
              {mobileOpen ? (
                <motion.div key="close" initial={{ rotate: -90, opacity: 0 }} animate={{ rotate: 0, opacity: 1 }} exit={{ rotate: 90, opacity: 0 }} transition={{ duration: 0.2 }}>
                  <X size={22} />
                </motion.div>
              ) : (
                <motion.div key="menu" initial={{ rotate: 90, opacity: 0 }} animate={{ rotate: 0, opacity: 1 }} exit={{ rotate: -90, opacity: 0 }} transition={{ duration: 0.2 }}>
                  <Menu size={22} />
                </motion.div>
              )}
            </AnimatePresence>
          </button>

          {/* Logo */}
          <Link
            to="/"
            className="absolute left-1/2 -translate-x-1/2 z-10 lg:static lg:translate-x-0 flex items-center shrink-0"
            aria-label={t("brand")}
          >
            <img
              src={rouhLogo}
              alt={t("brand")}
              className="h-14 sm:h-16 lg:h-16 w-auto max-w-[46vw] sm:max-w-[34vw] lg:max-w-none object-contain saturate-110 contrast-110 drop-shadow-[0_4px_12px_rgba(201,168,76,0.4)]"
            />
          </Link>

          {/* Desktop links */}
          <div className="hidden lg:flex items-center gap-1">
            {links.map((link) => (
              <Link
                key={link.to}
                to={link.to}
                className={`relative px-4 py-2 text-sm font-medium rounded-lg transition-all duration-300 ${
                  location.pathname === link.to
                    ? "text-primary"
                    : `${textColor} hover:text-primary hover:bg-primary/5`
                }`}
              >
                {link.label}
                {location.pathname === link.to && (
                  <motion.div
                    layoutId="activeNav"
                    className="absolute bottom-0 left-2 right-2 h-0.5 bg-primary rounded-full"
                    transition={{ type: "spring", stiffness: 400, damping: 30 }}
                  />
                )}
              </Link>
            ))}
          </div>

          {/* Actions */}
          <div className="relative z-20 flex items-center gap-1 lg:gap-2">
            <button
              onClick={() => setSearchOpen(!searchOpen)}
              className={`p-2 rounded-lg ${textColor} hover:text-primary hover:bg-primary/5 transition-all duration-200`}
              aria-label="Search"
            >
              <Search size={18} />
            </button>

            <button
              onClick={() => setLang(lang === "ar" ? "en" : "ar")}
              className={`p-2 rounded-lg ${textColor} hover:text-primary hover:bg-primary/5 transition-all duration-200 flex items-center gap-1`}
              aria-label="Language"
            >
              <Globe size={18} />
              <span className="hidden sm:inline text-xs font-semibold">{lang === "ar" ? "EN" : "عربي"}</span>
            </button>

            {isAdmin && (
              <Link
                to="/admin"
                className="hidden md:flex items-center gap-1.5 px-3 py-2 rounded-lg bg-primary text-primary-foreground hover:bg-primary/90 transition-all duration-200 text-xs font-semibold shadow-sm"
                aria-label="Admin"
                title={lang === "ar" ? "لوحة التحكم" : "Admin Dashboard"}
              >
                <Shield size={16} />
                <span>{lang === "ar" ? "الإدارة" : "Admin"}</span>
              </Link>
            )}

            {user ? (
              <DropdownMenu>
                <DropdownMenuTrigger asChild>
                  <button
                    className={`p-2 rounded-lg ${textColor} hover:text-primary hover:bg-primary/5 transition-all duration-200`}
                    aria-label="Account"
                  >
                    <User size={18} />
                  </button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end" className="w-56 bg-background">
                  <DropdownMenuLabel className="truncate">{user.email}</DropdownMenuLabel>
                  {loyaltyPoints !== null && (
                    <div className="mx-2 my-1 rounded-md bg-gradient-to-r from-primary/15 to-primary/5 border border-primary/20 px-3 py-2 flex items-center gap-2">
                      <Sparkles className="h-4 w-4 text-primary" />
                      <div className="flex-1">
                        <p className="text-[10px] text-muted-foreground leading-none">{lang === "ar" ? "نقاط الولاء" : "Loyalty Points"}</p>
                        <p className="text-sm font-bold text-primary leading-tight">{loyaltyPoints.toLocaleString()}</p>
                      </div>
                    </div>
                  )}
                  <DropdownMenuSeparator />
                  {isAdmin && (
                    <DropdownMenuItem asChild>
                      <Link to="/admin" className="cursor-pointer">
                        <Shield className="h-4 w-4 me-2" />
                        {lang === "ar" ? "لوحة التحكم" : "Admin Dashboard"}
                      </Link>
                    </DropdownMenuItem>
                  )}
                  <DropdownMenuItem asChild>
                    <Link to="/track" className="cursor-pointer">{lang === "ar" ? "تتبع طلباتي" : "Track My Orders"}</Link>
                  </DropdownMenuItem>
                  <DropdownMenuItem asChild>
                    <Link to="/wishlist" className="cursor-pointer">{lang === "ar" ? "المفضلة" : "Wishlist"}</Link>
                  </DropdownMenuItem>
                  <DropdownMenuSeparator />
                  <DropdownMenuItem onClick={signOut} className="text-destructive cursor-pointer">
                    {lang === "ar" ? "تسجيل الخروج" : "Sign Out"}
                  </DropdownMenuItem>
                </DropdownMenuContent>
              </DropdownMenu>
            ) : (
              <Link
                to="/auth"
                className={`p-2 rounded-lg ${textColor} hover:text-primary hover:bg-primary/5 transition-all duration-200`}
                aria-label="Sign In"
              >
                <User size={18} />
              </Link>
            )}

            <Link to="/cart" className={`relative p-2 rounded-lg ${textColor} hover:text-primary hover:bg-primary/5 transition-all duration-200`}>
              <ShoppingBag size={18} />
              {totalItems > 0 && (
                <motion.span
                  initial={{ scale: 0 }}
                  animate={{ scale: 1 }}
                  className="absolute -top-0.5 -right-0.5 bg-primary text-primary-foreground text-[10px] w-4.5 h-4.5 min-w-[18px] min-h-[18px] rounded-full flex items-center justify-center font-bold leading-none"
                >
                  {totalItems}
                </motion.span>
              )}
            </Link>

            <Link to="/wishlist" className={`relative p-2 rounded-lg ${textColor} hover:text-primary hover:bg-primary/5 transition-all duration-200`} aria-label={t("wishlist")}>
              <Heart size={18} />
              {wishlistCount > 0 && (
                <motion.span
                  initial={{ scale: 0 }}
                  animate={{ scale: 1 }}
                  className="absolute -top-0.5 -right-0.5 bg-gold text-accent-foreground text-[10px] min-w-[18px] min-h-[18px] rounded-full flex items-center justify-center font-bold leading-none"
                >
                  {wishlistCount}
                </motion.span>
              )}
            </Link>
          </div>
        </div>
      </div>

      {/* Search bar */}
      <AnimatePresence>
        {searchOpen && (
          <motion.div
            initial={{ height: 0, opacity: 0 }}
            animate={{ height: "auto", opacity: 1 }}
            exit={{ height: 0, opacity: 0 }}
            transition={{ duration: 0.3, ease: "easeInOut" }}
            className="overflow-hidden bg-secondary/98 backdrop-blur-2xl border-t border-primary/5"
          >
            <div className="container mx-auto px-4 py-4">
              <div className="relative max-w-xl mx-auto">
                <Search size={18} className="absolute start-4 top-1/2 -translate-y-1/2 text-muted-foreground" />
                <input
                  type="text"
                  placeholder={t("search")}
                  className="w-full bg-muted text-foreground ps-11 pe-5 py-3 rounded-xl outline-none focus:ring-2 focus:ring-primary placeholder:text-muted-foreground transition-shadow"
                  autoFocus
                />
              </div>
            </div>
          </motion.div>
        )}
      </AnimatePresence>

      {/* Mobile menu */}
      <AnimatePresence>
        {mobileOpen && (
          <motion.div
            initial={{ height: 0, opacity: 0 }}
            animate={{ height: "auto", opacity: 1 }}
            exit={{ height: 0, opacity: 0 }}
            transition={{ duration: 0.3, ease: "easeInOut" }}
            className="lg:hidden overflow-hidden bg-secondary/98 backdrop-blur-2xl border-t border-primary/5"
          >
            <div className="container mx-auto px-4 py-5 flex flex-col gap-1">
              {links.map((link, i) => (
                <motion.div
                  key={link.to}
                  initial={{ opacity: 0, x: -10 }}
                  animate={{ opacity: 1, x: 0 }}
                  transition={{ delay: i * 0.05 }}
                >
                  <Link
                    to={link.to}
                    onClick={() => setMobileOpen(false)}
                    className={`block text-base font-medium py-3 px-4 rounded-xl transition-all duration-200 ${
                      location.pathname === link.to
                        ? "text-primary bg-primary/5"
                        : "text-foreground hover:text-primary hover:bg-primary/5"
                    }`}
                  >
                    {link.label}
                  </Link>
                </motion.div>
              ))}
              {isAdmin && (
                <motion.div initial={{ opacity: 0, x: -10 }} animate={{ opacity: 1, x: 0 }}>
                  <Link
                    to="/admin"
                    onClick={() => setMobileOpen(false)}
                    className="flex items-center gap-2 text-base font-semibold py-3 px-4 rounded-xl bg-primary text-primary-foreground mt-2"
                  >
                    <Shield size={18} />
                    {lang === "ar" ? "لوحة التحكم" : "Admin Dashboard"}
                  </Link>
                </motion.div>
              )}
            </div>
          </motion.div>
        )}
      </AnimatePresence>
    </nav>
  );
};

export default Navbar;
