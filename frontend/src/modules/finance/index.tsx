import { Card } from '../../shared/components/Card';
import type { FrontendModuleManifest } from '../../kernel/module-registry/registry';

export function FinancePage() {
  return (
    <Card title="Finance">
      <p style={{ margin: 0, color: '#475569' }}>
        Manage invoices, general ledger, and financial reporting.
      </p>
    </Card>
  );
}

export const financeModule: FrontendModuleManifest = {
  id: 'finance',
  name: 'Finance',
  route: { path: '/finance', label: 'Finance', permission: 'finance.invoices.read' },
  render: () => <FinancePage />,
};
