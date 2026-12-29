-- Cronograma de hitos de los proyectos de cliente (30/11/2026).
-- Aplicado como migración «client_project_milestones». Referencia, no volver a ejecutar.
--
-- Una fila por hito. Solo se muestra con el proyecto aprobado: get_client_project añade
-- 'milestones' al final (v_result || jsonb_build_object(...)) y devuelve [] si no lo está.
-- Escribe únicamente ajax_proyecto_admin.php (acción save_milestones) con la service key:
-- Desde el 29/12/2026 (migración «milestones_visible_before_approval») se devuelve también
-- sin aprobar; la página lo rotula como previsión.
-- RLS activada, sin políticas y sin permisos para anon/authenticated.

create table if not exists public.client_project_milestones (
  id uuid primary key default gen_random_uuid(),
  project_id uuid not null references public.client_projects(id) on delete cascade,
  phase text not null default 'general' check (phase in ('general','diseno','taller','contenido','in_situ')),
  start_date date not null,
  end_date date,                                   -- NULL = hito de un día
  title_es text not null default '', title_en text not null default '',
  desc_es text not null default '', desc_en text not null default '',   -- texto del tooltip
  status text not null default 'pendiente' check (status in ('pendiente','en_curso','hecho')),
  client_action boolean not null default false,    -- se necesita la revisión o aprobación del cliente
  media_url text,                                  -- fotos/vídeo de la etapa (p. ej. carpeta de Drive)
  sort_order int not null default 0,
  created_at timestamptz not null default now(),
  updated_at timestamptz not null default now(),
  constraint client_project_milestones_dates check (end_date is null or end_date >= start_date)
);
create index if not exists client_project_milestones_project_idx on public.client_project_milestones(project_id, start_date);
alter table public.client_project_milestones enable row level security;
revoke all on public.client_project_milestones from anon, authenticated;

-- Consultar el cronograma de un proyecto:
-- select m.* from client_project_milestones m join client_projects p on p.id = m.project_id
--  where p.ref ilike '%31C%' order by m.start_date, m.sort_order;
