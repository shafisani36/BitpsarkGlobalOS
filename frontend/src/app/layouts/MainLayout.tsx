import type { ReactNode } from 'react';
import { getNavigationItems } from '../../kernel/navigation';
import { useTenancy } from '../../kernel/tenancy/TenancyContext';

interface MainLayoutProps {
  activePath: string;
  onNavigate: (path: string) => void;
  children: ReactNode;
}

export function MainLayout({ activePath, onNavigate, children }: MainLayoutProps) {
  const { tenant } = useTenancy();
  const navItems = getNavigationItems();

  return (
    <div className="container">
      <header style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '1.5rem' }}>
        <div>
          <h1 style={{ margin: 0 }}>Bitspark Platform</h1>
          <span style={{ fontSize: '0.85rem', color: '#64748b' }}>Tenant: {tenant.name}</span>
        </div>
        <nav style={{ display: 'flex', gap: '0.5rem', flexWrap: 'wrap' }}>
          {navItems.map((item) => (
            <button
              key={item.id}
              type="button"
              onClick={() => onNavigate(item.path)}
              style={{
                padding: '0.45rem 0.85rem',
                borderRadius: '0.5rem',
                border: '1px solid #cbd5e1',
                background: activePath === item.path ? '#2563eb' : '#ffffff',
                color: activePath === item.path ? '#ffffff' : '#0f172a',
                cursor: 'pointer',
              }}
            >
              {item.label}
            </button>
          ))}
        </nav>
      </header>
      <main>{children}</main>
    </div>
  );
}
