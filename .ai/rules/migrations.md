---
paths:
  - 'database/migrations/**'
---

# Migrations

## Mandatory Tenant Migration Location and Reversibility
Tenant schema migrations must strictly reside in database/migrations/tenant/ and be executed via tenants:artisan. All migrations must implement both up() and down() methods. Direct raw SQL or manual schema edits are forbidden.
