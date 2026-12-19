export interface TelemetryEvent {
  name: string;
  properties?: Record<string, string | number | boolean>;
  timestamp?: string;
}

export const telemetry = {
  track(event: TelemetryEvent): void {
    if (import.meta.env.DEV) {
      console.debug('[telemetry]', event.name, event.properties ?? {});
    }
  },
};
