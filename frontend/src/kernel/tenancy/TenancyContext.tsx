import { createContext, useContext, useState, type ReactNode } from 'react';
import { apiClient } from '../../services/api-client';

export interface Tenant {
  id: string;
  name: string;
  status?: string;
}

interface TenancyContextValue {
  tenant: Tenant;
  switching: boolean;
  error: string | null;
  setTenant: (tenant: Tenant) => void;
  switchOrganization: (organizationId: string) => Promise<void>;
}

const TenancyContext = createContext<TenancyContextValue | null>(null);

export function TenancyProvider({ children }: { children: ReactNode }) {
  const [tenant, setTenant] = useState<Tenant>({
    id: '1',
    name: 'Bitspark Core',
    status: 'active',
  });
  const [switching, setSwitching] = useState(false);
  const [error, setError] = useState<string | null>(null);

  const switchOrganization = async (organizationId: string) => {
    setSwitching(true);
    setError(null);
    try {
      const res = await apiClient.post<{
        data: { active_organization_id: number; name: string; status: string };
      }>('/organizations/switch', { organization_id: Number(organizationId) });

      setTenant({
        id: String(res.data.active_organization_id),
        name: res.data.name,
        status: res.data.status,
      });
    } catch (err: unknown) {
      setError(err instanceof Error ? err.message : 'Failed to switch organization');
    } finally {
      setSwitching(false);
    }
  };

  return (
    <TenancyContext.Provider value={{ tenant, switching, error, setTenant, switchOrganization }}>
      {children}
    </TenancyContext.Provider>
  );
}

export function useTenancy(): TenancyContextValue {
  const ctx = useContext(TenancyContext);
  if (!ctx) throw new Error('useTenancy must be used inside TenancyProvider');
  return ctx;
}
