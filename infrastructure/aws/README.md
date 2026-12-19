# AWS Infrastructure

Terraform starter definitions live in `infrastructure/terraform/`.

- Use private subnets for RDS PostgreSQL and ElastiCache Redis.
- Use IAM Roles for Tasks (ECS/EKS) instead of static AWS access keys.
- Never expose MinIO or internal admin consoles publicly in production; use Amazon S3 with private buckets and presigned URLs.
