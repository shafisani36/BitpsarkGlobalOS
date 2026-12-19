import { useState } from 'react';
import { moduleRegistry } from '../../kernel/module-registry/registry';
import { MainLayout } from '../layouts/MainLayout';

export function AppRouter() {
  const modules = moduleRegistry.all();
  const [activePath, setActivePath] = useState<string>(modules[0]?.route.path ?? '/crm');

  const activeModule = modules.find((mod) => mod.route.path === activePath) ?? modules[0];

  return (
    <MainLayout activePath={activePath} onNavigate={setActivePath}>
      {activeModule ? activeModule.render() : <p>No modules registered.</p>}
    </MainLayout>
  );
}
