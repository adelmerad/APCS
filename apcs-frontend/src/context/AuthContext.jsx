import { useState } from 'react';
import { AuthContext } from './useAuth';
import { menuConfig } from '../api/roleConfig';

// The backend calls the carrier role "transiter"
const toAppRole = (role) => (role === 'transiter' ? 'carrier' : role);

const readStoredUser = () => {
  try {
    const user = JSON.parse(localStorage.getItem('apcs_user'));
    return menuConfig[user?.role] ? user : null;
  } catch {
    return null;
  }
};

export const AuthProvider = ({ children }) => {
  const [user, setUser] = useState(readStoredUser);

  const saveUser = (userData) => {
    localStorage.setItem('apcs_user', JSON.stringify(userData));
    setUser(userData);
    return userData;
  };

  // Real login: user and token returned by POST /api/login
  const login = ({ email, name, role }, token) => {
    localStorage.setItem('token', token);
    return saveUser({ email, name, role: toAppRole(role) });
  };

  // Quick demo access: no backend, the pages show sample data
  const demoLogin = (role) => {
    localStorage.removeItem('token');
    const label = role.charAt(0).toUpperCase() + role.slice(1);
    return saveUser({ email: `${role}@apcs.dz`, name: `${label} User`, role });
  };

  const logout = () => {
    localStorage.removeItem('token');
    localStorage.removeItem('apcs_user');
    setUser(null);
  };

  const value = {
    user,
    login,
    demoLogin,
    logout,
    isAuthenticated: !!user,
    isAdmin: user?.role === 'admin',
    isOperator: user?.role === 'operator',
    isCarrier: user?.role === 'carrier',
  };

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
};
