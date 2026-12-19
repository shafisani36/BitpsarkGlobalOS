import { createContext, useContext, useState, type ReactNode } from 'react';

export interface Tenant {
  id: string;
  name: string;
}

interface TenancyContextValue {
  tenant: Tenant;
  setTenant: (tenant: Tenant) => void;
}

const TenancyContext = createContext<TenancyContextValue | null>(null);

export function TenancyProvider({ children }: { children: ReactNode }) {
  const [tenant, setTenant] = useState<Tenant>({
    id: 'default',
    name: 'Bitspark Core',
  });

  return (
    <TenancyContext.Provider value={{ tenant, setTenant }}>
      {children}
    </TenancyContext.Provider>
  );
}

export function useTenancy(): TenancyContextValue {
  const ctx = useContext(TenancyContext);
  if (!ctx) throw new Error('useTenancy must be used inside TenancyProvider');
  return ctx;
}
