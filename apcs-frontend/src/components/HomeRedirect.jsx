import { Navigate } from 'react-router-dom';
import { useAuth } from '../context/useAuth';
import { getDefaultRoute } from '../api/roleConfig';

// Sends each role to its own first page
const HomeRedirect = () => {
  const { user } = useAuth();
  return <Navigate to={getDefaultRoute(user?.role)} replace />;
};

export default HomeRedirect;
