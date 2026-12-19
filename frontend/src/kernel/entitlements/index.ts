export type SubscriptionStatus =
  | 'trialing'
  | 'active'
  | 'past_due'
  | 'grace_period'
  | 'suspended'
  | 'canceled'
  | 'expired';

export interface EntitlementEntry {
  type: 'boolean' | 'integer';
  value: string;
}

export interface SubscriptionSummary {
  id: number;
  organization_id: number;
  plan_version_id: number;
  status: SubscriptionStatus;
  trial_ends_at: string | null;
  current_period_end: string | null;
}

export interface UsageMetricSummary {
  used: number;
  limit: number;
}
