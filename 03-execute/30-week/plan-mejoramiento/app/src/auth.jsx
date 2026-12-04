import { createContext, useCallback, useContext, useEffect, useMemo, useState } from 'react';
import { api, clearSession, readSession, saveSession } from './api.js';

const AuthContext = createContext(null);

export function AuthProvider({ children }) {
  const [session, setSession] = useState(readSession);

  useEffect(() => {
    const onExpired = () => setSession(null);
    window.addEventListener('archive:session-expired', onExpired);
    return () => window.removeEventListener('archive:session-expired', onExpired);
  }, []);

  const login = useCallback(async (username, password) => {
    const result = await api.login(username, password);
    const next = {
      token: result.access_token,
      role: result.role,
      username: username.trim().toLowerCase(),
      expiresAt: Date.now() + result.expires_in * 1000,
    };
    saveSession(next);
    setSession(next);
  }, []);

  const logout = useCallback(() => {
    clearSession();
    setSession(null);
  }, []);

  const value = useMemo(
    () => ({ session, isAdmin: session?.role === 'admin', login, logout }),
    [session, login, logout],
  );

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}

export const useAuth = () => useContext(AuthContext);
