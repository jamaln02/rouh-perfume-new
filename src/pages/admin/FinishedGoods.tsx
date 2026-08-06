import { useState, useEffect } from "react";
import { useLanguage } from "@/contexts/LanguageContext";
import { withAuthHeaders } from "@/lib/auth";
import { toast } from "sonner";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import {
  Dialog,
  DialogContent,
  DialogHeader,
  DialogTitle,
  DialogFooter,
} from "@/components/ui/dialog";
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from "@/components/ui/select";
import { Edit, Trash2, Plus, Package, AlertTriangle } from "lucide-react";

const FinishedGoods = () => {
  const { lang } = useLanguage();
  const apiBaseUrl = (import.meta.env.VITE_API_URL as string | undefined) ?? "http://127.0.0.1:8000";
  const [loading, setLoading] = useState(false);
  const [finishedGoods, setFinishedGoods] = useState<any[]>([]);
  const [dialog, setDialog] = useState(false);
  const [editingItem, setEditingItem] = useState<any>(null);
  const [form, setForm] = useState({
    product_id: '',
    product_name: '',
    size_type: '',
    size_ml: 50,
    current_stock: 0,
    min_stock: 0,
    cost_per_unit: 0,
    currency: 'SYP',
    exchange_rate: 13500,
    notes: ''
  });
  const [products, setProducts] = useState<any[]>([]);

  const t = {
    title: lang === "ar" ? "المنتجات التامة" : "Finished Goods",
    subtitle: lang === "ar" ? "إدارة مخزون المنتجات الجاهزة" : "Manage finished products inventory",
    add: lang === "ar" ? "إضافة" : "Add",
    edit: lang === "ar" ? "تعديل" : "Edit",
    delete: lang === "ar" ? "حذف" : "Delete",
    save: lang === "ar" ? "حفظ" : "Save",
    cancel: lang === "ar" ? "إلغاء" : "Cancel",
    
    // Form fields
    selectProduct: lang === "ar" ? "اختر المنتج" : "Select Product",
    sizeType: lang === "ar" ? "نوع الحجم" : "Size Type",
    sizeMl: lang === "ar" ? "الحجم (مل)" : "Size (ml)",
    currentStock: lang === "ar" ? "المخزون الحالي" : "Current Stock",
    minStock: lang === "ar" ? "الحد الأدنى" : "Min Stock",
    costPerUnit: lang === "ar" ? "تكلفة الوحدة" : "Cost Per Unit",
    currency: lang === "ar" ? "العملة" : "Currency",
    exchangeRate: lang === "ar" ? "سعر الصرف" : "Exchange Rate",
    notes: lang === "ar" ? "الملاحظات" : "Notes",
    
    // Status
    noItems: lang === "ar" ? "لا توجد منتجات تامة" : "No finished goods",
    lowStock: lang === "ar" ? "مخزون منخفض" : "Low Stock",
    
    // Sizes
    size50: lang === "ar" ? "50ml" : "50ml",
    size100: lang === "ar" ? "100ml" : "100ml",
    size150: lang === "ar" ? "150ml" : "150ml",
    size200: lang === "ar" ? "200ml" : "200ml",
  };

  const formatNumber = (num: number) => num.toLocaleString();

  useEffect(() => {
    loadFinishedGoods();
    loadProducts();
  }, []);

  const loadFinishedGoods = async () => {
    try {
      setLoading(true);
      const response = await window.fetch(`${apiBaseUrl}/api/admin/inventory/finished-products`, {
        headers: withAuthHeaders({ Accept: "application/json" }),
      });
      const data = await response.json();
      setFinishedGoods(data);
    } catch (error) {
      console.error("Failed to load finished goods", error);
      toast.error(lang === "ar" ? "فشل تحميل المنتجات التامة" : "Failed to load finished goods");
    } finally {
      setLoading(false);
    }
  };

  const loadProducts = async () => {
    try {
      const response = await window.fetch(`${apiBaseUrl}/api/admin/products`, {
        headers: withAuthHeaders({ Accept: "application/json" }),
      });
      const data = await response.json();
      setProducts(data.products || []);
    } catch (error) {
      console.error("Failed to load products", error);
    }
  };

  const handleSubmit = async () => {
    // Validation
    if (!form.product_id) {
      toast.error(lang === "ar" ? "يرجى اختيار المنتج" : "Please select a product");
      return;
    }
    if (!form.size_type) {
      toast.error(lang === "ar" ? "يرجى إدخال نوع الحجم" : "Please enter size type");
      return;
    }
    if (form.current_stock < 0) {
      toast.error(lang === "ar" ? "يرجى إدخال مخزون صحيح" : "Please enter valid stock");
      return;
    }

    try {
      setLoading(true);
      const url = editingItem 
        ? `${apiBaseUrl}/api/admin/inventory/finished-products/${editingItem.id}`
        : `${apiBaseUrl}/api/admin/inventory/finished-products`;
      
      const method = editingItem ? 'PATCH' : 'POST';
      
      const response = await window.fetch(url, {
        method,
        headers: withAuthHeaders({ 'Content-Type': 'application/json' }),
        body: JSON.stringify(form),
      });

      const data = await response.json();
      
      if (response.ok) {
        toast.success(`Finished product ${editingItem ? "updated" : "added"} successfully`);
        setDialog(false);
        setEditingItem(null);
        setForm({
          product_id: '',
          product_name: '',
          size_type: '',
          size_ml: 50,
          current_stock: 0,
          min_stock: 0,
          cost_per_unit: 0,
          currency: 'SYP',
          exchange_rate: 13500,
          notes: ''
        });
        loadFinishedGoods();
      } else {
        console.error('Failed to save finished product:', data);
        toast.error(`${lang === "ar" ? "فشل الحفظ" : "Failed to save"}: ${data.message || data.error || 'Unknown error'}`);
      }
    } catch (error) {
      console.error('Error saving finished product:', error);
      toast.error(lang === "ar" ? "خطأ في الحفظ" : "Error saving");
    } finally {
      setLoading(false);
    }
  };

  const handleEdit = (item: any) => {
    setEditingItem(item);
    setForm({
      product_id: item.product_id?.toString() || '',
      product_name: item.product_name || '',
      size_type: item.size_type || '',
      size_ml: item.size_ml || 50,
      current_stock: item.current_stock || 0,
      min_stock: item.min_stock || 0,
      cost_per_unit: item.cost_per_unit || 0,
      currency: item.currency || 'SYP',
      exchange_rate: item.exchange_rate || 13500,
      notes: item.notes || ''
    });
    setDialog(true);
  };

  const handleDelete = async (id: string) => {
    if (!confirm(lang === "ar" ? "هل أنت متأكد من حذف هذا العنصر؟" : "Are you sure you want to delete this item?")) {
      return;
    }
    
    try {
      setLoading(true);
      const response = await window.fetch(`${apiBaseUrl}/api/admin/inventory/finished-products/${id}`, {
        method: 'DELETE',
        headers: withAuthHeaders({}),
      });

      if (response.ok) {
        toast.success(lang === "ar" ? "تم حذف المنتج التام" : "Finished product deleted");
        loadFinishedGoods();
      } else {
        toast.error(lang === "ar" ? "فشل الحذف" : "Failed to delete");
      }
    } catch (error) {
      toast.error(lang === "ar" ? "خطأ في الحذف" : "Error deleting");
    } finally {
      setLoading(false);
    }
  };

const handleProductChange = (productId: string) => {
    const product = products.find(p => String(p.id) === productId);
    if (product) {
      setForm(prev => ({
        ...prev,
        product_id: productId,
        product_name: product.name || product.name_ar || '',
        cost_per_unit: product.price || 0
      }));
    }
  };

  const isLowStock = (item: any) => item.current_stock <= item.min_stock;

  return (
    <div className="min-h-screen bg-gray-50">
      <div className="container mx-auto py-8 px-4">
        <div className="mb-8">
          <h1 className="text-3xl font-bold text-gray-800 mb-2">{t.title}</h1>
          <p className="text-gray-600">{t.subtitle}</p>
        </div>

        <div className="bg-white rounded-lg shadow-lg p-6">
          <div className="flex justify-between items-center mb-6">
            <h2 className="text-xl font-semibold">{t.title}</h2>
            <Button onClick={() => {
              setEditingItem(null);
              setForm({
                product_id: '',
                product_name: '',
                size_type: '',
                size_ml: 50,
                current_stock: 0,
                min_stock: 0,
                cost_per_unit: 0,
                currency: 'SYP',
                exchange_rate: 13500,
                notes: ''
              });
              setDialog(true);
            }}>
              <Plus className="w-4 h-4 mr-2" />
              {t.add}
            </Button>
          </div>

          {loading ? (
            <div className="flex items-center justify-center py-8">
              <div className="animate-spin h-8 w-8 border-2 border-primary border-t-transparent rounded-full" />
            </div>
          ) : finishedGoods.length === 0 ? (
            <div className="text-center text-gray-500 py-8">
              <Package className="w-12 h-12 mx-auto mb-4 text-gray-300" />
              <p>{t.noItems}</p>
            </div>
          ) : (
            <div className="space-y-2">
              {finishedGoods.map((item) => (
                <div key={item.id} className={`flex flex-col sm:flex-row items-start sm:items-center justify-between p-4 border rounded-lg transition-colors gap-3 ${
                  isLowStock(item) ? 'border-yellow-300 bg-yellow-50' : 'border-gray-200 hover:bg-gray-50'
                }`}>
                  <div className="flex-1 w-full">
                    <div className="flex items-center gap-2">
                      <span className="font-medium">{item.product_name}</span>
                      {isLowStock(item) && (
                        <span className="flex items-center gap-1 text-xs text-yellow-600 bg-yellow-100 px-2 py-1 rounded">
                          <AlertTriangle className="w-3 h-3" />
                          {t.lowStock}
                        </span>
                      )}
                    </div>
                    <div className="text-sm text-gray-600">
                      {item.size_type} Â· {item.current_stock} units Â· Min: {item.min_stock}
                    </div>
                    <div className="text-sm text-gray-600 mt-1">
                      <span className="font-semibold">{formatNumber(Math.round(item.cost_per_unit))} {item.currency || 'SYP'}/unit</span>
                      {item.currency === 'USD' && item.exchange_rate && (
                        <span className="ml-2">({formatNumber(Math.round(item.cost_per_unit * item.exchange_rate))} SYP @ {formatNumber(Math.round(item.exchange_rate))} rate)</span>
                      )}
                    </div>
                  </div>
                  <div className="flex items-center gap-2 shrink-0">
                    <Button variant="ghost" size="sm" onClick={() => handleEdit(item)}>
                      <Edit className="w-4 h-4" />
                    </Button>
                    <Button variant="ghost" size="sm" onClick={() => handleDelete(item.id)}>
                      <Trash2 className="w-4 h-4" />
                    </Button>
                  </div>
                </div>
              ))}
            </div>
          )}
        </div>

        {/* Add/Edit Dialog */}
        <Dialog open={dialog} onOpenChange={setDialog}>
          <DialogContent className="max-w-2xl max-h-[90vh] overflow-y-auto">
            <DialogHeader>
              <DialogTitle>{editingItem ? t.edit : t.add} {t.title}</DialogTitle>
            </DialogHeader>
            <div className="space-y-4">
              <div className="space-y-2">
                <Label>{t.selectProduct} *</Label>
                <Select value={form.product_id} onValueChange={handleProductChange} disabled={!!editingItem}>
                  <SelectTrigger>
                    <SelectValue placeholder={t.selectProduct} />
                  </SelectTrigger>
                  <SelectContent>
                    {products.map((product) => (
                      <SelectItem key={product.id} value={product.id.toString()}>
                        {product.name || product.name_ar} - {formatNumber(Math.round(product.price))} SYP
                      </SelectItem>
                    ))}
                  </SelectContent>
                </Select>
              </div>
              
              <div className="grid grid-cols-2 gap-4">
                <div className="space-y-2">
                  <Label>{t.sizeType} *</Label>
                  <Input
                    value={form.size_type}
                    onChange={(e) => setForm({...form, size_type: e.target.value})}
                    placeholder="e.g., 50ml, 100ml"
                  />
                </div>
                <div className="space-y-2">
                  <Label>{t.sizeMl} *</Label>
                  <Input
                    type="text" inputMode="numeric"
                    value={form.size_ml}
                    onChange={(e) => setForm({...form, size_ml: parseInt(e.target.value) || 50})}
                  />
                </div>
              </div>

              <div className="grid grid-cols-2 gap-4">
                <div className="space-y-2">
                  <Label>{t.currentStock} *</Label>
                  <Input
                    type="text" inputMode="numeric"
                    value={form.current_stock}
                    onChange={(e) => setForm({...form, current_stock: parseInt(e.target.value) || 0})}
                  />
                </div>
                <div className="space-y-2">
                  <Label>{t.minStock} *</Label>
                  <Input
                    type="text" inputMode="numeric"
                    value={form.min_stock}
                    onChange={(e) => setForm({...form, min_stock: parseInt(e.target.value) || 0})}
                  />
                </div>
              </div>

              <div className="grid grid-cols-2 gap-4">
                <div className="space-y-2">
                  <Label>{t.costPerUnit} *</Label>
                  <Input
                    type="text" inputMode="numeric"
                    value={form.cost_per_unit}
                    onChange={(e) => setForm({...form, cost_per_unit: parseFloat(e.target.value) || 0})}
                  />
                </div>
                <div className="space-y-2">
                  <Label>{t.currency} *</Label>
                  <Select value={form.currency} onValueChange={(value) => setForm({...form, currency: value})}>
                    <SelectTrigger>
                      <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                      <SelectItem value="SYP">SYP</SelectItem>
                      <SelectItem value="USD">USD</SelectItem>
                    </SelectContent>
                  </Select>
                </div>
              </div>

              {form.currency === 'USD' && (
                <div className="space-y-2">
                  <Label>{t.exchangeRate} *</Label>
                  <Input
                    type="text" inputMode="numeric"
                    value={form.exchange_rate}
                    onChange={(e) => setForm({...form, exchange_rate: parseFloat(e.target.value) || 0})}
                  />
                </div>
              )}

              <div className="space-y-2">
                <Label>{t.notes}</Label>
                <Input
                  value={form.notes}
                  onChange={(e) => setForm({...form, notes: e.target.value})}
                />
              </div>
            </div>
            <DialogFooter>
              <Button variant="outline" onClick={() => setDialog(false)}>{t.cancel}</Button>
              <Button onClick={handleSubmit} disabled={loading}>{t.save}</Button>
            </DialogFooter>
          </DialogContent>
        </Dialog>
      </div>
    </div>
  );
};

export default FinishedGoods;
