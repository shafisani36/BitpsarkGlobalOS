import type {
  CreateProjectInput,
  HealthContract,
  ProjectContract,
} from '../../contracts/src/index.ts';

export class BitsparkClient {
  constructor(private readonly baseUrl: string) {}

  async health(): Promise<HealthContract> {
    return this.request<HealthContract>('/health');
  }

  async listProjects(): Promise<ProjectContract[]> {
    const res = await this.request<{ data: ProjectContract[] }>('/projects');
    return res.data;
  }

  async createProject(input: CreateProjectInput): Promise<ProjectContract> {
    const res = await this.request<{ data: ProjectContract }>('/projects', {
      method: 'POST',
      body: JSON.stringify(input),
    });
    return res.data;
  }

  private async request<T>(path: string, init?: RequestInit): Promise<T> {
    const response = await fetch(`${this.baseUrl}${path}`, {
      headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
        ...init?.headers,
      },
      ...init,
    });

    if (!response.ok) {
      throw new Error(`Bitspark SDK error: ${response.status} ${response.statusText}`);
    }

    return response.json() as Promise<T>;
  }
}
