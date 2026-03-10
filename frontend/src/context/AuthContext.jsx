import { createContext, useContext, useState, useEffect } from 'react';
import { API_ENDPOINTS } from '../config/api';

const AuthContext = createContext(null);

export function AuthProvider({ children }) {
  const [user, setUser] = useState(null);
  const [loading, setLoading] = useState(true);

  const getHeaders = () => {
    const token = localStorage.getItem('token');
    return {
      'Content-Type': 'application/json',
      ...(token && { Authorization: `Bearer ${token}` }),
    };
  };

  const checkAuth = async () => {
    const token = localStorage.getItem('token');
    if (!token) {
      setUser(null);
      setLoading(false);
      return;
    }
    try {
      const res = await fetch(API_ENDPOINTS.AUTH, { headers: getHeaders() });
      const data = await res.json();
      if (data.logged_in) {
        setUser(data.user);
      } else {
        localStorage.removeItem('token');
        setUser(null);
      }
    } catch (e) {
      setUser(null);
      localStorage.removeItem('token');
    }
    setLoading(false);
  };

  useEffect(() => {
    checkAuth();
  }, []);

  const login = async (email, password) => {
    const res = await fetch(API_ENDPOINTS.AUTH, {
      method: 'POST',
      headers: getHeaders(),
      body: JSON.stringify({ action: 'login', email, password }),
    });
    const data = await res.json();
    if (data.token) {
      localStorage.setItem('token', data.token);
      setUser(data.user);
      return { ok: true, user: data.user };
    }
    return { ok: false, error: data.error || 'Login failed' };
  };

  const register = async (name, email, password) => {
    const res = await fetch(API_ENDPOINTS.AUTH, {
      method: 'POST',
      headers: getHeaders(),
      body: JSON.stringify({ action: 'register', name, email, password }),
    });
    const data = await res.json();
    if (data.token) {
      localStorage.setItem('token', data.token);
      setUser(data.user);
      return { ok: true };
    }
    return { ok: false, error: data.error || 'Registration failed' };
  };

  const logout = async () => {
    await fetch(API_ENDPOINTS.AUTH, {
      method: 'POST',
      headers: getHeaders(),
      body: JSON.stringify({ action: 'logout' }),
    });
    localStorage.removeItem('token');
    setUser(null);
  };

  const value = {
    user,
    loading,
    login,
    register,
    logout,
    checkAuth,
    getHeaders,
    isAdmin: user?.role === 'admin',
    isUser: user?.role === 'user',
  };

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}

export function useAuth() {
  const ctx = useContext(AuthContext);
  if (!ctx) throw new Error('useAuth must be used within AuthProvider');
  return ctx;
}
