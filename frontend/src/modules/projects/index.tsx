import { Card } from '../../shared/components/Card';
import type { FrontendModuleManifest } from '../../kernel/module-registry/registry';

export function ProjectsPage() {
  return (
    <Card title="Projects">
      <p style={{ margin: 0, color: '#475569' }}>
        Track workspaces, milestones, and deliverables.
      </p>
    </Card>
  );
}

export const projectsModule: FrontendModuleManifest = {
  id: 'projects',
  name: 'Projects',
  route: { path: '/projects', label: 'Projects' },
  render: () => <ProjectsPage />,
};
