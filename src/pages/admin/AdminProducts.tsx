import { useCallback, useEffect, useState } from "react";
import { useLanguage } from "@/contexts/LanguageContext";
import { withAuthHeaders } from "@/lib/auth";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Dialog, DialogContent, DialogHeader, DialogTitle, DialogTrigger } from "@/components/ui/dialog";
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/components/ui/select";
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/components/ui/table";
import { Switch } from "@/components/ui/switch";
import { toast } from "sonner";
import { Plus, Pencil, Trash2, Search, AlertTriangle } from "lucide-react";
import { Badge } from "@/components/ui/badge";

interface Product {
  id: string;
  name: string;
  name_ar: string;
  description: string;
  description_ar: string;
  price: number;
  image_url: string;
  category_id: string | null;
  fragrance: string;
  sizes: string[];
  size_prices: Record<string, number>;
  featured: boolean;
  is_new: boolean;
  best_seller: boolean;
  stock: number;
}

interface Category {
  id: string;
  name: string;
  name_ar: string;
}

const emptyProduct: Omit<Product, "id"> = {
  name: "", name_ar: "", description: "", description_ar: "",
  price: 0, image_url: "", category_id: null, fragrance: "oriental",
  sizes: ["50ml", "100ml"], size_prices: { "50ml": 0, "100ml": 0 }, featured: false, is_new: false, best_seller: false, stock: 0,
};

const AdminProducts = () => {
  const { lang } = useLanguage();
  const apiBaseUrl = (import.meta.env.VITE_API_URL as string | undefined) ?? "http://127.0.0.1:8000";
  const [products, setProducts] = useState<Product[]>([]);
  const [categories, setCategories] = useState<Category[]>([]);
  const [open, setOpen] = useState(false);
  const [editing, setEditing] = useState<Product | null>(null);
  const [form, setForm] = useState(emptyProduct);
  const [loading, setLoading] = useState(true);
  const [search, setSearch] = useState("");

  const parseSizes = (sizes: unknown): string[] => {
    if (Array.isArray(sizes)) return sizes.map(String);
    if (typeof sizes === "string") {
      try {
        const parsed = JSON.parse(sizes);
        if (Array.isArray(parsed)) return parsed.map(String);
      } catch {
        return ["50ml", "100ml"];
      }
    }
    return ["50ml", "100ml"];
  };

  const parseSizePrices = (sizePrices: unknown, sizes: string[], basePrice: number): Record<string, number> => {
    const parsed: Record<string, number> = {};
    if (sizePrices && typeof sizePrices === "object" && !Array.isArray(sizePrices)) {
      for (const [key, value] of Object.entries(sizePrices as Record<string, unknown>)) {
        const num = Number(value);
        if (!Number.isNaN(num)) parsed[key] = num;
      }
    } else if (typeof sizePrices === "string") {
      try {
        const decoded = JSON.parse(sizePrices) as Record<string, unknown>;
        for (const [key, value] of Object.entries(decoded || {})) {
          const num = Number(value);
          if (!Number.isNaN(num)) parsed[key] = num;
        }
      } catch {
        // ignore invalid JSON
      }
    }

    for (const size of sizes) {
      if (parsed[size] === undefined) parsed[size] = basePrice;
    }

    return parsed;
  };

  const resolveBasePrice = (sizes: string[], sizePrices: Record<string, number>): number => {
    const normalized = new Map(
      Object.entries(sizePrices).map(([key, value]) => [key.toLowerCase().replace(/\s+/g, ""), Number(value)])
    );

    const preferred100 = normalized.get("100ml");
    if (preferred100 !== undefined && !Number.isNaN(preferred100)) return preferred100;

    for (const size of sizes) {
      const value = normalized.get(size.toLowerCase().replace(/\s+/g, ""));
      if (value !== undefined && !Number.isNaN(value)) return value;
    }

    const first = Object.values(sizePrices).find((v) => !Number.isNaN(Number(v)));
    return first !== undefined ? Number(first) : 0;
  };

  const fetchData = useCallback(async () => {
    const [p, c] = await Promise.all([
      window.fetch(`${apiBaseUrl}/api/admin/products`, { headers: withAuthHeaders({ Accept: "application/json" }) }),
      window.fetch(`${apiBaseUrl}/api/admin/categories`, { headers: withAuthHeaders({ Accept: "application/json" }) }),
    ]);

    const productsPayload = await p.json();
    const categoriesPayload = await c.json();

    const normalizedProducts = ((productsPayload?.products || []) as Product[]).map((product) => {
      const sizes = parseSizes(product.sizes);
      const price = Number(product.price || 0);
      return {
        ...product,
        sizes,
        size_prices: parseSizePrices(product.size_prices, sizes, price),
        price,
        stock: Number(product.stock || 0),
      };
    });

    setProducts(normalizedProducts);
    setCategories((categoriesPayload?.categories || []) as Category[]);
    setLoading(false);
  }, [apiBaseUrl]);

  useEffect(() => { void fetchData(); }, [fetchData]);

  const handleSave = async () => {
    try {
      const payload = {
        ...form,
        price: resolveBasePrice(form.sizes, form.size_prices),
      };

      if (editing) {
        const response = await window.fetch(`${apiBaseUrl}/api/admin/products/${editing.id}`, {
          method: "PATCH",
          headers: {
            "Content-Type": "application/json",
            Accept: "application/json",
            ...withAuthHeaders(),
          },
          body: JSON.stringify(payload),
        });
        const data = await response.json();
        if (!response.ok || !data?.ok) throw new Error(data?.message || "Failed to update product");
        toast.success(lang === "ar" ? "تم تحديث المنتج" : "Product updated");
      } else {
        const response = await window.fetch(`${apiBaseUrl}/api/admin/products`, {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
            Accept: "application/json",
            ...withAuthHeaders(),
          },
          body: JSON.stringify(payload),
        });
        const data = await response.json();
        if (!response.ok || !data?.ok) throw new Error(data?.message || "Failed to create product");
        toast.success(lang === "ar" ? "تم إضافة المنتج" : "Product added");
      }
      setOpen(false);
      setEditing(null);
      setForm(emptyProduct);
      fetchData();
    } catch (error: unknown) {
      if (error instanceof Error) toast.error(error.message);
      else toast.error(String(error));
    }
  };

  const handleDelete = async (id: string) => {
    if (!confirm(lang === "ar" ? "هل أنت متأكد من الحذف؟" : "Are you sure?")) return;
    const response = await window.fetch(`${apiBaseUrl}/api/admin/products/${id}`, {
      method: "DELETE",
      headers: withAuthHeaders({ Accept: "application/json" }),
    });
    const data = await response.json();
    if (!response.ok || !data?.ok) toast.error(data?.message || "Delete failed");
    else { toast.success(lang === "ar" ? "تم الحذف" : "Deleted"); fetchData(); }
  };

  const openEdit = (p: Product) => {
    setEditing(p);
    setForm({
      name: p.name,
      name_ar: p.name_ar,
      description: p.description || "",
      description_ar: p.description_ar || "",
      price: p.price,
      image_url: p.image_url || "",
      category_id: p.category_id,
      fragrance: p.fragrance || "oriental",
      sizes: p.sizes || [],
      size_prices: p.size_prices || {},
      featured: p.featured,
      is_new: p.is_new,
      best_seller: p.best_seller,
      stock: p.stock,
    });
    setOpen(true);
  };

  const t = {
    title: lang === "ar" ? "إدارة المنتجات" : "Manage Products",
    add: lang === "ar" ? "إضافة منتج" : "Add Product",
    edit: lang === "ar" ? "تعديل المنتج" : "Edit Product",
    save: lang === "ar" ? "حفظ" : "Save",
    name: lang === "ar" ? "الاسم (EN)" : "Name (EN)",
    nameAr: lang === "ar" ? "الاسم (AR)" : "Name (AR)",
    desc: lang === "ar" ? "الوصف (EN)" : "Description (EN)",
    descAr: lang === "ar" ? "الوصف (AR)" : "Description (AR)",
    price: lang === "ar" ? "السعر" : "Price",
    image: lang === "ar" ? "رابط الصورة" : "Image URL",
    category: lang === "ar" ? "التصنيف" : "Category",
    fragrance: lang === "ar" ? "نوع العطر" : "Fragrance",
    stock: lang === "ar" ? "المخزون" : "Stock",
    sizes: lang === "ar" ? "الأحجام (مفصولة بفاصلة)" : "Sizes (comma separated)",
    sizePrice: lang === "ar" ? "سعر" : "Price",
    featured: lang === "ar" ? "مميز" : "Featured",
    isNew: lang === "ar" ? "جديد" : "New",
    bestSeller: lang === "ar" ? "الأكثر مبيعاً" : "Best Seller",
  };

  if (loading) return <div className="flex justify-center p-8"><div className="animate-spin h-8 w-8 border-2 border-primary border-t-transparent rounded-full" /></div>;

  const filtered = products.filter((p) => {
    if (!search) return true;
    const q = search.toLowerCase();
    return p.name.toLowerCase().includes(q) || p.name_ar.toLowerCase().includes(q);
  });

  return (
    <div>
      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
        <h1 className="text-2xl font-display font-bold">{t.title}</h1>
        <Dialog open={open} onOpenChange={(v) => { setOpen(v); if (!v) { setEditing(null); setForm(emptyProduct); } }}>
          <DialogTrigger asChild>
            <Button className="bg-gradient-gold"><Plus className="h-4 w-4 me-2" />{t.add}</Button>
          </DialogTrigger>
          <DialogContent className="w-[95vw] max-w-2xl max-h-[90vh] overflow-y-auto">
            <DialogHeader>
              <DialogTitle>{editing ? t.edit : t.add}</DialogTitle>
            </DialogHeader>
            <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div><Label>{t.name}</Label><Input value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} /></div>
              <div><Label>{t.nameAr}</Label><Input value={form.name_ar} onChange={(e) => setForm({ ...form, name_ar: e.target.value })} /></div>
              <div className="md:col-span-2"><Label>{t.desc}</Label><Input value={form.description} onChange={(e) => setForm({ ...form, description: e.target.value })} /></div>
              <div className="md:col-span-2"><Label>{t.descAr}</Label><Input value={form.description_ar} onChange={(e) => setForm({ ...form, description_ar: e.target.value })} /></div>
              <div><Label>{t.stock}</Label><Input type="number" value={form.stock} onChange={(e) => setForm({ ...form, stock: Number(e.target.value) })} /></div>
              <div className="md:col-span-2">
                <Label>{t.sizes}</Label>
                <Input
                  value={form.sizes.join(", ")}
                  onChange={(e) => {
                    const nextSizes = e.target.value
                      .split(",")
                      .map((s) => s.trim())
                      .filter(Boolean);
                    const sizePrices = { ...form.size_prices };
                    const fallbackPrice = resolveBasePrice(form.sizes, form.size_prices);
                    for (const size of nextSizes) {
                      if (sizePrices[size] === undefined) sizePrices[size] = fallbackPrice;
                    }
                    for (const key of Object.keys(sizePrices)) {
                      if (!nextSizes.includes(key)) delete sizePrices[key];
                    }
                    setForm({ ...form, sizes: nextSizes, size_prices: sizePrices });
                  }}
                  placeholder="50ml, 100ml"
                />
              </div>
              <div className="md:col-span-2 grid grid-cols-1 md:grid-cols-2 gap-3">
                {form.sizes.map((size) => (
                  <div key={size}>
                    <Label>{`${t.sizePrice} ${size}`}</Label>
                    <Input
                      type="number"
                      value={form.size_prices[size] ?? resolveBasePrice(form.sizes, form.size_prices)}
                      onChange={(e) => {
                        const next = Number(e.target.value);
                        setForm({
                          ...form,
                          size_prices: {
                            ...form.size_prices,
                            [size]: Number.isNaN(next) ? 0 : next,
                          },
                        });
                      }}
                    />
                  </div>
                ))}
              </div>
              <div className="md:col-span-2"><Label>{t.image}</Label><Input value={form.image_url} onChange={(e) => setForm({ ...form, image_url: e.target.value })} /></div>
              <div>
                <Label>{t.category}</Label>
                <Select value={form.category_id || ""} onValueChange={(v) => setForm({ ...form, category_id: v || null })}>
                  <SelectTrigger><SelectValue /></SelectTrigger>
                  <SelectContent>
                    {categories.map((c) => <SelectItem key={c.id} value={c.id}>{lang === "ar" ? c.name_ar : c.name}</SelectItem>)}
                  </SelectContent>
                </Select>
              </div>
              <div>
                <Label>{t.fragrance}</Label>
                <Select value={form.fragrance} onValueChange={(v) => setForm({ ...form, fragrance: v })}>
                  <SelectTrigger><SelectValue /></SelectTrigger>
                  <SelectContent>
                    {["oud", "floral", "woody", "fresh", "oriental"].map((f) => <SelectItem key={f} value={f}>{f}</SelectItem>)}
                  </SelectContent>
                </Select>
              </div>
              <div className="flex items-center gap-4">
                <Label>{t.featured}</Label><Switch checked={form.featured} onCheckedChange={(v) => setForm({ ...form, featured: v })} />
              </div>
              <div className="flex items-center gap-4">
                <Label>{t.isNew}</Label><Switch checked={form.is_new} onCheckedChange={(v) => setForm({ ...form, is_new: v })} />
              </div>
              <div className="flex items-center gap-4">
                <Label>{t.bestSeller}</Label><Switch checked={form.best_seller} onCheckedChange={(v) => setForm({ ...form, best_seller: v })} />
              </div>
            </div>
            <Button onClick={handleSave} className="w-full bg-gradient-gold mt-4">{t.save}</Button>
          </DialogContent>
        </Dialog>
      </div>

      <div className="relative w-full sm:max-w-md mb-4">
        <Search className="absolute start-3 top-1/2 -translate-y-1/2 h-4 w-4 text-muted-foreground pointer-events-none" />
        <Input
          placeholder={lang === "ar" ? "بحث عن منتج..." : "Search products..."}
          value={search}
          onChange={(e) => setSearch(e.target.value)}
          className="ps-9"
        />
      </div>

      <div className="grid grid-cols-1 lg:grid-cols-2 gap-3 xl:hidden">
        {filtered.map((p) => (
          <div key={p.id} className="border rounded-lg p-4 bg-card">
            <div className="flex items-start justify-between gap-3">
              <div className="min-w-0">
                <p className="font-medium truncate">{lang === "ar" ? p.name_ar : p.name}</p>
                <p className="text-sm text-muted-foreground mt-1">{p.price.toLocaleString()} SYP</p>
              </div>
              <div className="flex items-center gap-1 shrink-0">
                <Button size="icon" variant="ghost" onClick={() => openEdit(p)}><Pencil className="h-4 w-4" /></Button>
                <Button size="icon" variant="ghost" className="text-destructive" onClick={() => handleDelete(p.id)}><Trash2 className="h-4 w-4" /></Button>
              </div>
            </div>

            <div className="flex items-center justify-between mt-3 text-sm">
              <span className="text-muted-foreground">{t.stock}</span>
              {p.stock === 0 ? (
                <Badge variant="destructive" className="gap-1"><AlertTriangle className="h-3 w-3" />0</Badge>
              ) : p.stock <= 5 ? (
                <Badge className="bg-orange-500/20 text-orange-600 hover:bg-orange-500/30 gap-1"><AlertTriangle className="h-3 w-3" />{p.stock}</Badge>
              ) : (
                <span>{p.stock}</span>
              )}
            </div>

            <div className="flex items-center justify-between mt-2 text-sm">
              <span className="text-muted-foreground">{t.featured}</span>
              <span>{p.featured ? "✓" : "—"}</span>
            </div>
          </div>
        ))}
        {filtered.length === 0 && (
          <div className="border rounded-lg p-8 text-center text-muted-foreground lg:col-span-2">
            {lang === "ar" ? "لا توجد منتجات" : "No products"}
          </div>
        )}
      </div>

      <div className="hidden xl:block border rounded-lg overflow-x-auto">
        <Table className="min-w-[760px]">
          <TableHeader>
            <TableRow>
              <TableHead>{t.name}</TableHead>
              <TableHead>{t.price}</TableHead>
              <TableHead>{t.stock}</TableHead>
              <TableHead>{t.featured}</TableHead>
              <TableHead></TableHead>
            </TableRow>
          </TableHeader>
          <TableBody>
            {filtered.map((p) => (
              <TableRow key={p.id}>
                <TableCell className="font-medium">{lang === "ar" ? p.name_ar : p.name}</TableCell>
                <TableCell>{p.price.toLocaleString()} SYP</TableCell>
                <TableCell>
                  {p.stock === 0 ? (
                    <Badge variant="destructive" className="gap-1"><AlertTriangle className="h-3 w-3" />0</Badge>
                  ) : p.stock <= 5 ? (
                    <Badge className="bg-orange-500/20 text-orange-600 hover:bg-orange-500/30 gap-1"><AlertTriangle className="h-3 w-3" />{p.stock}</Badge>
                  ) : (
                    <span>{p.stock}</span>
                  )}
                </TableCell>
                <TableCell>{p.featured ? "✓" : "—"}</TableCell>
                <TableCell className="text-end space-x-1">
                  <Button size="icon" variant="ghost" onClick={() => openEdit(p)}><Pencil className="h-4 w-4" /></Button>
                  <Button size="icon" variant="ghost" className="text-destructive" onClick={() => handleDelete(p.id)}><Trash2 className="h-4 w-4" /></Button>
                </TableCell>
              </TableRow>
            ))}
            {filtered.length === 0 && (
              <TableRow><TableCell colSpan={5} className="text-center text-muted-foreground py-8">{lang === "ar" ? "لا توجد منتجات" : "No products"}</TableCell></TableRow>
            )}
          </TableBody>
        </Table>
      </div>
    </div>
  );
};

export default AdminProducts;
