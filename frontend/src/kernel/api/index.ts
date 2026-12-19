import { apiClient } from '../../services/api-client';

export const kernelApi = {
  getHealth: () =>
    apiClient.get<{ status: string; service: string; database: string }>('/health'),
  getModules: () =>
    apiClient.get<{ data: Array<{ name: string; version: string; status: string }> }>('/modules'),
};
