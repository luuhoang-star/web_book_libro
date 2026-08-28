import { useEffect } from "react";
import { Navigate, Outlet } from "react-router-dom";
import { useSelector, useDispatch } from "react-redux";
import { RootState, AppDispatch } from "../store/auth/store";
import { fetchUser } from "../store/auth/authSlice";
import { Loader } from "lucide-react";

const AdminRoute = () => {
  const { user, token } = useSelector((state: RootState) => state.auth);
  const dispatch = useDispatch<AppDispatch>();

  useEffect(() => {
    if (token && !user) {
      dispatch(fetchUser());
    }
  }, [token, user, dispatch]);

  if (!token) return <Navigate to="/admin/login" />;
  if (!user) return <Loader className="animate-spin h-6 w-6 mx-auto mt-20" />;

  const userRole = (user as any)?.role || "";
  const hasAdminAccess = ["admin", "s.admin", "sadmin"].includes(userRole);

  return hasAdminAccess ? <Outlet /> : <Navigate to="/admin/login" />;
};

export default AdminRoute;
