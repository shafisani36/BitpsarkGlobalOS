import type { Project } from '../api/client';

interface ProjectCardProps {
  project: Project;
}

export function ProjectCard({ project }: ProjectCardProps) {
  return (
    <article className="card">
      <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
        <h3 style={{ margin: 0 }}>{project.name}</h3>
        <span style={{ fontSize: '0.85rem', color: '#475569' }}>{project.status}</span>
      </div>
      <p style={{ color: '#64748b', marginBottom: 0 }}>
        {project.description ?? 'No description provided.'}
      </p>
    </article>
  );
}
