import { Card } from '../../shared/components/Card';
import type { FrontendModuleManifest } from '../../kernel/module-registry/registry';

export function HrPage() {
  return (
    <Card title="Human Resources">
      <p style={{ margin: 0, color: '#475569' }}>
        Manage employees, departments, and attendance.
      </p>
    </Card>
  );
}

export const hrModule: FrontendModuleManifest = {
  id: 'hr',
  name: 'HR',
  route: { path: '/hr', label: 'HR', permission: 'hr.employees.read' },
  render: () => <HrPage />,
};
