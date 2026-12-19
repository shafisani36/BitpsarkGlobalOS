export type ProjectStatus = 'active' | 'paused' | 'archived';

export interface ProjectContract {
  id: number;
  name: string;
  slug: string;
  description: string | null;
  status: ProjectStatus;
  created_at: string;
  updated_at: string;
}

export interface CreateProjectInput {
  name: string;
  slug?: string;
  description?: string;
  status?: ProjectStatus;
}

export interface HealthContract {
  status: 'ok' | 'degraded';
  service: string;
  database: string;
  timestamp: string;
}
