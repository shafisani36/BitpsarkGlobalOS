type MessageHandler = (payload: unknown) => void;

export class WebSocketService {
  private socket: WebSocket | null = null;
  private listeners = new Map<string, Set<MessageHandler>>();

  connect(url: string): void {
    if (this.socket) return;
    this.socket = new WebSocket(url);
    this.socket.onmessage = (event) => {
      try {
        const parsed = JSON.parse(String(event.data)) as { channel?: string; payload?: unknown };
        if (parsed.channel) {
          this.listeners.get(parsed.channel)?.forEach((fn) => fn(parsed.payload));
        }
      } catch {
        // Ignore malformed frames
      }
    };
  }

  subscribe(channel: string, handler: MessageHandler): () => void {
    if (!this.listeners.has(channel)) {
      this.listeners.set(channel, new Set());
    }
    this.listeners.get(channel)!.add(handler);
    return () => this.listeners.get(channel)?.delete(handler);
  }

  disconnect(): void {
    this.socket?.close();
    this.socket = null;
  }
}

export const websocketService = new WebSocketService();
