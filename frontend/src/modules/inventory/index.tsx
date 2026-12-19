import { Card } from '../../shared/components/Card';
import type { FrontendModuleManifest } from '../../kernel/module-registry/registry';

export function InventoryPage() {
  return (
    <Card title="Inventory">
      <p style={{ margin: 0, color: '#475569' }}>
        Manage stock levels, warehouses, and purchase orders.
      </p>
    </Card>
  );
}

export const inventoryModule: FrontendModuleManifest = {
  id: 'inventory',
  name: 'Inventory',
  route: { path: '/inventory', label: 'Inventory' },
  render: () => <InventoryPage />,
};
