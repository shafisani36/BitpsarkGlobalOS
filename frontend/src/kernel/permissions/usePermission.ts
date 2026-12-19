import { useAuth } from '../auth/AuthContext';

export function usePermission(requiredPermission?: string): boolean {
  const { user } = useAuth();
  if (!requiredPermission) return true;
  if (!user) return false;
  return user.permissions.includes('*') || user.permissions.includes(requiredPermission);
}
