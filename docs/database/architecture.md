# Database Architecture

BitSpark uses a single **PostgreSQL 16** database (`bitspark`) with logical schema ownership:

- `platform` / `public`: Users, organizations, memberships, module registry, organization module activations, outbox/inbox, failed jobs.
- `crm`: Customers, leads, opportunities, pipelines.
- `hr`: Employees, attendance, leave records, shifts.
- `finance`: Invoices, expenses, accounting records.
- `projects`: Projects, tasks, activities.
- `inventory`: Products, warehouses, stock movements.
- `integration` & `audit`: External connections, webhooks, audit logs.
