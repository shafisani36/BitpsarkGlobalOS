import { Card } from '../../shared/components/Card';
import type { FrontendModuleManifest } from '../../kernel/module-registry/registry';

export function CrmPage() {
  return (
    <Card title="CRM">
      <p style={{ margin: 0, color: '#475569' }}>
        Manage customers, leads, opportunities, and sales pipelines.
      </p>
    </Card>
  );
}

export const crmModule: FrontendModuleManifest = {
  id: 'crm',
  name: 'CRM',
  route: { path: '/crm', label: 'CRM', permission: 'crm.customers.read' },
  render: () => <CrmPage />,
};
