import { useState, useEffect } from "react";

export interface DBProduct {
  id: string;
  name: string;
  name_ar: string;
  description: string | null;
  description_ar: string | null;
  price: number;
  image_url: string | null;
  category_id: string | null;
  fragrance: string | null;
  sizes: string[] | null;
  size_prices?: Record<string, number> | string | null;
  featured: boolean | null;
  is_new: boolean | null;
  best_seller: boolean | null;
  stock: number | null;
}

interface DBCategory {
  id: string;
  name: string;
  name_ar: string;
  slug: string;
}

const apiBaseUrl = (import.meta.env.VITE_API_URL as string | undefined) ?? "http://127.0.0.1:8000";

const resolveImageUrl = (imageUrl: string | null): string => {
  if (!imageUrl || imageUrl.trim() === "") return "/placeholder.svg";
  if (/^https?:\/\//i.test(imageUrl)) return imageUrl;
  if (imageUrl.startsWith("/")) return `${apiBaseUrl}${imageUrl}`;
  return imageUrl;
};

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
      if (typeof value === "number") parsed[key] = value;
      else if (typeof value === "string" && value.trim() !== "" && !Number.isNaN(Number(value))) parsed[key] = Number(value);
    }
  } else if (typeof sizePrices === "string") {
    try {
      const decoded = JSON.parse(sizePrices) as Record<string, unknown>;
      for (const [key, value] of Object.entries(decoded || {})) {
        if (typeof value === "number") parsed[key] = value;
        else if (typeof value === "string" && value.trim() !== "" && !Number.isNaN(Number(value))) parsed[key] = Number(value);
      }
    } catch {
      // ignore invalid JSON
    }
  }

  if (Object.keys(parsed).length === 0) {
    for (const size of sizes) {
      parsed[size] = basePrice;
    }
  }

  return parsed;
};

// Adapter to match the old Product interface used by ProductCard
export interface ProductView {
  id: string;
  name: string;
  nameAr: string;
  description: string;
  descriptionAr: string;
  price: number;
  image: string;
  category: string;
  fragrance: string;
  sizes: string[];
  sizePrices: Record<string, number>;
  featured: boolean;
  isNew: boolean;
  bestSeller: boolean;
  stock: number;
  categoryName?: string;
  categoryNameAr?: string;
}

export const getPriceForSize = (basePrice: number, size: string, sizePrices?: Record<string, number>): number => {
  if (sizePrices && Object.keys(sizePrices).length > 0) {
    if (sizePrices[size] !== undefined) return sizePrices[size];
    const normalized = size.toLowerCase().replace(/\s+/g, "");
    for (const [key, value] of Object.entries(sizePrices)) {
      if (key.toLowerCase().replace(/\s+/g, "") === normalized) return value;
    }
  }

  return basePrice;
};

export const dbToView = (p: DBProduct, categoryName?: string, categoryNameAr?: string): ProductView => {
  const sizes = parseSizes(p.sizes);

  return {
    id: p.id,
    name: p.name,
    nameAr: p.name_ar,
    description: p.description || "",
    descriptionAr: p.description_ar || "",
    price: p.price,
    image: resolveImageUrl(p.image_url),
    category: categoryName || "unisex",
    fragrance: p.fragrance || "oriental",
    sizes,
    sizePrices: parseSizePrices(p.size_prices, sizes, p.price),
    featured: p.featured || false,
    isNew: p.is_new || false,
    bestSeller: p.best_seller || false,
    stock: p.stock || 0,
    categoryName,
    categoryNameAr,
  };
};

export const useProducts = () => {
  const [products, setProducts] = useState<ProductView[]>([]);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    const loadData = async () => {
      const [prodRes, catRes] = await Promise.all([
        window.fetch(`${apiBaseUrl}/api/products`, { headers: { Accept: "application/json" } }),
        window.fetch(`${apiBaseUrl}/api/categories`, { headers: { Accept: "application/json" } }),
      ]);

      const prodData = await prodRes.json();
      const catData = await catRes.json();

      const categories = (catData?.categories || []) as DBCategory[];
      const catMap = new Map(categories.map((c) => [c.id, c]));

      const items = ((prodData?.products || []) as DBProduct[]).map((p) => {
        const cat = p.category_id ? catMap.get(p.category_id) : null;
        return dbToView(p, cat?.slug || cat?.name || "unisex", cat?.name_ar);
      });

      setProducts(items);
      setLoading(false);
    };
    loadData();
  }, []);

  return { products, loading };
};

export const useProduct = (id: string) => {
  const [product, setProduct] = useState<ProductView | null>(null);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    const loadProduct = async () => {
      const response = await window.fetch(`${apiBaseUrl}/api/products/${id}`, {
        headers: { Accept: "application/json" },
      });
      const payload = await response.json();
      const data = payload?.product as DBProduct | null;

      if (data) {
        let cat = null;
        if (data.category_id) {
          const catResponse = await window.fetch(`${apiBaseUrl}/api/categories`, {
            headers: { Accept: "application/json" },
          });
          const catPayload = await catResponse.json();
          const categories = (catPayload?.categories || []) as DBCategory[];
          cat = categories.find((c) => c.id === data.category_id) || null;
        }
        setProduct(dbToView(data, cat?.slug || cat?.name || "unisex", cat?.name_ar));
      }
      setLoading(false);
    };
    loadProduct();
  }, [id]);

  return { product, loading };
};
