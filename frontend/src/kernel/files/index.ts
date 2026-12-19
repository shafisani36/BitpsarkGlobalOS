export type FileClassification =
  | 'public_internal'
  | 'internal'
  | 'confidential'
  | 'restricted';

export type FileStatus =
  | 'quarantined'
  | 'active'
  | 'infected'
  | 'deletion_pending'
  | 'deleted';

export interface ManagedFileDto {
  id: number;
  uuid: string;
  tenant_id: number;
  original_name: string;
  mime_type: string;
  extension: string;
  size_bytes: number;
  classification: FileClassification;
  status: FileStatus;
  legal_hold: boolean;
  created_at: string;
}

export interface FileShareResponse {
  share_id: number;
  expires_at: string;
  token: string;
}
