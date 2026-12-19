import type { ReactNode } from 'react';
import type { ModuleRouteDefinition } from '../../shared/types';

export interface FrontendModuleManifest {
  id: string;
  name: string;
  route: ModuleRouteDefinition;
  render: () => ReactNode;
}

class FrontendModuleRegistry {
  private modules = new Map<string, FrontendModuleManifest>();

  register(manifest: FrontendModuleManifest): void {
    this.modules.set(manifest.id, manifest);
  }

  all(): FrontendModuleManifest[] {
    return Array.from(this.modules.values());
  }

  get(id: string): FrontendModuleManifest | undefined {
    return this.modules.get(id);
  }
}

export const moduleRegistry = new FrontendModuleRegistry();
