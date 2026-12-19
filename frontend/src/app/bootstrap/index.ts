import { moduleRegistry } from '../../kernel/module-registry/registry';
import { crmModule } from '../../modules/crm';
import { financeModule } from '../../modules/finance';
import { hrModule } from '../../modules/hr';
import { inventoryModule } from '../../modules/inventory';
import { projectsModule } from '../../modules/projects';

let bootstrapped = false;

export function bootstrapApp(): void {
  if (bootstrapped) return;

  moduleRegistry.register(crmModule);
  moduleRegistry.register(hrModule);
  moduleRegistry.register(financeModule);
  moduleRegistry.register(projectsModule);
  moduleRegistry.register(inventoryModule);

  bootstrapped = true;
}
