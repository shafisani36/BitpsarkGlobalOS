export interface Project {
  id: number;
  name: string;
  slug: string;
  description: string | null;
  status: 'active' | 'paused' | 'archived';
  created_at: string;
  updated_at: string;
}

export interface HealthResponse {
  status: 'ok' | 'degraded';
  service: string;
  database: string;
  timestamp: string;
}

const API_BASE_URL =
  import.meta.env.VITE_API_BASE_URL ?? 'http://localhost:8000/api/v1';

async function request<T>(path: string, init?: RequestInit): Promise<T> {
  const response = await fetch(`${API_BASE_URL}${path}`, {
    headers: {
      'Content-Type': 'application/json',
      Accept: 'application/json',
      ...init?.headers,
    },
    ...init,
  });

  if (!response.ok) {
    throw new Error(`API request failed: ${response.status} ${response.statusText}`);
  }

  return response.json() as Promise<T>;
}

export const apiClient = {
  getHealth: () => request<HealthResponse>('/health'),
  getProjects: () => request<{ data: Project[] }>('/projects'),
  createProject: (payload: { name: string; description?: string }) =>
    request<{ data: Project }>('/projects', {
      method: 'POST',
      body: JSON.stringify(payload),
    }),
};
