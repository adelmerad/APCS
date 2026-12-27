import { Navigate } from 'react-router-dom';
import { useAuth } from '../context/useAuth';
import { hasAccess, getDefaultRoute } from '../api/roleConfig';

const ProtectedRoute = ({ children, path }) => {
  const { isAuthenticated, user } = useAuth();

  if (!isAuthenticated) {
    return <Navigate to="/login" replace />;
  }

  // Check if user has access to this route
  if (path && !hasAccess(user.role, path)) {
    return <Navigate to={getDefaultRoute(user.role)} replace />;
  }

  return children;
};

export default ProtectedRoute;
