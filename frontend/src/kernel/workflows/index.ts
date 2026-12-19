export type WorkflowState =
  | 'pending'
  | 'running'
  | 'waiting'
  | 'completed'
  | 'failed'
  | 'compensating'
  | 'compensated'
  | 'cancelled'
  | 'needs_attention';

export interface WorkflowStepSummary {
  id: number;
  step_order: number;
  step_key: string;
  status: string;
  attempts: number;
  error_message: string | null;
}

export interface WorkflowApprovalSummary {
  id: number;
  required_permission: string;
  status: 'pending' | 'approved' | 'rejected' | 'expired';
  decided_by_user_id: number | null;
  decision_note: string | null;
}

export interface WorkflowInstanceSummary {
  id: number;
  uuid: string;
  state: WorkflowState;
  current_step_order: number;
  correlation_id: string | null;
  steps?: WorkflowStepSummary[];
  approvals?: WorkflowApprovalSummary[];
}
