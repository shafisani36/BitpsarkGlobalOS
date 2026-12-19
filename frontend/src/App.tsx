import { bootstrapApp } from './app/bootstrap';
import { AppProviders } from './app/providers/AppProviders';
import { AppRouter } from './app/router/AppRouter';

bootstrapApp();

export default function App() {
  return (
    <AppProviders>
      <AppRouter />
    </AppProviders>
  );
}
