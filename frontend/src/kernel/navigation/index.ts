import { moduleRegistry } from '../module-registry/registry';
import type { ModuleRouteDefinition } from '../../shared/types';

export function getNavigationItems(): Array<ModuleRouteDefinition & { id: string }> {
  return moduleRegistry.all().map((mod) => ({
    id: mod.id,
    ...mod.route,
  }));
}
