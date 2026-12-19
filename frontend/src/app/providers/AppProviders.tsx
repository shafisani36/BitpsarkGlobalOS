import type { ReactNode } from 'react';
import { AuthProvider } from '../../kernel/auth/AuthContext';
import { NotificationsProvider } from '../../kernel/notifications/NotificationsContext';
import { TenancyProvider } from '../../kernel/tenancy/TenancyContext';

export function AppProviders({ children }: { children: ReactNode }) {
  return (
    <AuthProvider>
      <TenancyProvider>
        <NotificationsProvider>{children}</NotificationsProvider>
      </TenancyProvider>
    </AuthProvider>
  );
}
