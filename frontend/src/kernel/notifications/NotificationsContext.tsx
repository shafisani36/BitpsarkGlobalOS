import { createContext, useContext, useState, type ReactNode } from 'react';

export interface NotificationItem {
  id: string;
  message: string;
  level: 'info' | 'success' | 'error';
}

interface NotificationsContextValue {
  items: NotificationItem[];
  notify: (message: string, level?: NotificationItem['level']) => void;
  dismiss: (id: string) => void;
}

const NotificationsContext = createContext<NotificationsContextValue | null>(null);

export function NotificationsProvider({ children }: { children: ReactNode }) {
  const [items, setItems] = useState<NotificationItem[]>([]);

  const notify = (message: string, level: NotificationItem['level'] = 'info') => {
    const id = `${Date.now()}-${Math.random().toString(36).slice(2, 7)}`;
    setItems((prev) => [...prev, { id, message, level }]);
  };

  const dismiss = (id: string) => {
    setItems((prev) => prev.filter((item) => item.id !== id));
  };

  return (
    <NotificationsContext.Provider value={{ items, notify, dismiss }}>
      {children}
    </NotificationsContext.Provider>
  );
}

export function useNotifications(): NotificationsContextValue {
  const ctx = useContext(NotificationsContext);
  if (!ctx) throw new Error('useNotifications must be used inside NotificationsProvider');
  return ctx;
}
