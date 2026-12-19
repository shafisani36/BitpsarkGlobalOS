export type OrganizationModuleStatus =
  | 'available'
  | 'installation_pending'
  | 'installed'
  | 'enabling'
  | 'enabled'
  | 'disabling'
  | 'disabled'
  | 'suspended'
  | 'uninstalling'
  | 'uninstalled'
  | 'failed';

export type ModuleHealthStatus = 'healthy' | 'degraded' | 'unhealthy' | 'unknown';

export interface OrganizationModuleSummary {
  id: number;
  organization_id: number;
  module_name: string;
  status: OrganizationModuleStatus;
  health_status: ModuleHealthStatus;
  installed_at: string | null;
  enabled_at: string | null;
}

export interface ModuleImpactReport {
  module: string;
  active_dependents: string[];
}
