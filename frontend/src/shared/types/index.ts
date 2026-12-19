export interface ApiResponse<T> {
  data: T;
}

export interface ModuleRouteDefinition {
  path: string;
  label: string;
  permission?: string;
}
