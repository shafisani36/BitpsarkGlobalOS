import { useEffect, useState } from 'react';
import { apiClient, type HealthResponse, type Project } from '../api/client';
import { ProjectCard } from '../components/ProjectCard';

export function Dashboard() {
  const [health, setHealth] = useState<HealthResponse | null>(null);
  const [projects, setProjects] = useState<Project[]>([]);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    Promise.all([apiClient.getHealth(), apiClient.getProjects()])
      .then(([healthRes, projectsRes]) => {
        setHealth(healthRes);
        setProjects(projectsRes.data);
      })
      .catch((err: unknown) => {
        setError(err instanceof Error ? err.message : 'Failed to load platform data');
      });
  }, []);

  return (
    <main className="container">
      <header style={{ marginBottom: '2rem' }}>
        <h1 style={{ marginBottom: '0.25rem' }}>Bitspark Platform</h1>
        <p style={{ color: '#475569', marginTop: 0 }}>
          API status: {health ? `${health.status} (${health.database})` : 'checking...'}
        </p>
      </header>

      {error && (
        <div className="card" style={{ borderColor: '#fca5a5', color: '#991b1b' }}>
          {error}
        </div>
      )}

      <section>
        <h2>Projects</h2>
        {projects.length === 0 ? (
          <p style={{ color: '#64748b' }}>No projects found.</p>
        ) : (
          projects.map((project) => <ProjectCard key={project.id} project={project} />)
        )}
      </section>
    </main>
  );
}
