import { useCallback, useEffect, useState } from "react";

const STORAGE_KEY = "rouh_recently_viewed";
const MAX = 8;

export const useRecentlyViewed = () => {
  const [ids, setIds] = useState<string[]>([]);

  useEffect(() => {
    try {
      const raw = localStorage.getItem(STORAGE_KEY);
      if (raw) setIds(JSON.parse(raw));
    } catch (error) {
      console.warn("Failed to load recently viewed items", error);
    }
  }, []);

  const push = useCallback((id: string) => {
    setIds((prev) => {
      const next = [id, ...prev.filter((x) => x !== id)].slice(0, MAX);
      try {
        localStorage.setItem(STORAGE_KEY, JSON.stringify(next));
      } catch (error) {
        console.warn("Failed to save recently viewed items", error);
      }
      return next;
    });
  }, []);

  return { ids, push };
};