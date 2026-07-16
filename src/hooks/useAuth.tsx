import { useState, useEffect, createContext, useContext, useCallback } from "react";
import { getAuthToken } from "@/lib/auth";

type AuthUser = {
  id: string;
  email: string;
  name?: string | null;
};

type AuthSession = {
  token: string;
};

type AuthError = {
  message: string;
};

interface AuthContextType {
  user: AuthUser | null;
  session: AuthSession | null;
  loading: boolean;
  isAdmin: boolean;
  signUp: (email: string, password: string, fullName: string) => Promise<{ error: AuthError | null }>;
  signIn: (email: string, password: string) => Promise<{ error: AuthError | null }>;
  signOut: () => Promise<void>;
}

const AuthContext = createContext<AuthContextType | undefined>(undefined);

export const AuthProvider = ({ children }: { children: React.ReactNode }) => {
  const apiBaseUrl = (import.meta.env.VITE_API_URL as string | undefined) ?? "http://127.0.0.1:8000";
  const [user, setUser] = useState<AuthUser | null>(null);
  const [session, setSession] = useState<AuthSession | null>(null);
  const [loading, setLoading] = useState(true);
  const [isAdmin, setIsAdmin] = useState(false);
  const tokenKey = "rouh_auth_token";

  useEffect(() => {
    const bootstrap = async () => {
      const token = getAuthToken();
      if (!token) {
        setLoading(false);
        return;
      }

      const response = await fetch(`${apiBaseUrl}/api/auth/me`, {
        headers: {
          Accept: "application/json",
          Authorization: `Bearer ${token}`,
        },
      });

      const data = await response.json();
      if (!response.ok || !data?.ok || !data?.user) {
        window.localStorage.removeItem(tokenKey);
        setSession(null);
        setUser(null);
        setIsAdmin(false);
      } else {
        setSession({ token });
        setUser(data.user as AuthUser);
        setIsAdmin(Boolean(data?.isAdmin));
      }
      setLoading(false);
    };

    void bootstrap();
  }, [apiBaseUrl]);

  const signUp = async (email: string, password: string, fullName: string) => {
    try {
      const response = await fetch(`${apiBaseUrl}/api/auth/register`, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
          Accept: "application/json",
        },
        body: JSON.stringify({
          name: fullName,
          email,
          password,
        }),
      });

      const data = await response.json();
      if (!response.ok || !data?.ok || !data?.token || !data?.user) {
        return { error: { message: data?.message || "Registration failed" } };
      }

      const token = String(data.token);
      const nextUser = data.user as AuthUser;
      window.localStorage.setItem(tokenKey, token);
      setSession({ token });
      setUser(nextUser);
      setIsAdmin(Boolean(data?.isAdmin));
      return { error: null };
    } catch (error: unknown) {
      return { error: { message: error instanceof Error ? error.message : String(error) } };
    }
  };

  const signIn = async (email: string, password: string) => {
    try {
      const response = await fetch(`${apiBaseUrl}/api/auth/login`, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
          Accept: "application/json",
        },
        body: JSON.stringify({ email, password }),
      });

      const data = await response.json();
      if (!response.ok || !data?.ok || !data?.token || !data?.user) {
        return { error: { message: data?.message || "Login failed" } };
      }

      const token = String(data.token);
      const nextUser = data.user as AuthUser;
      window.localStorage.setItem(tokenKey, token);
      setSession({ token });
      setUser(nextUser);
      setIsAdmin(Boolean(data?.isAdmin));
      return { error: null };
    } catch (error: unknown) {
      return { error: { message: error instanceof Error ? error.message : String(error) } };
    }
  };

  const signOut = async () => {
    const token = window.localStorage.getItem(tokenKey);
    if (token) {
      try {
        await fetch(`${apiBaseUrl}/api/auth/logout`, {
          method: "POST",
          headers: {
            Accept: "application/json",
            Authorization: `Bearer ${token}`,
          },
        });
      } catch {
        // Ignore network failures on logout.
      }
    }

    window.localStorage.removeItem(tokenKey);
    setSession(null);
    setUser(null);
    setIsAdmin(false);
  };

  return (
    <AuthContext.Provider value={{ user, session, loading, isAdmin, signUp, signIn, signOut }}>
      {children}
    </AuthContext.Provider>
  );
};

export const useAuth = () => {
  const context = useContext(AuthContext);
  if (!context) throw new Error("useAuth must be used within AuthProvider");
  return context;
};
