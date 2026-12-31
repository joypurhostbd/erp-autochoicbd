---
paths:
  - 'app/Modules/**'
---

# Modules

## Strict Multi-Tenant Scoping and Isolation
All tenant operations must strictly respect multi-tenancy boundaries using Stancl/Tenancy. Never query cross-tenant data or bypass tenant scopes.
