# Implementation Plan: Incremental Upgrade of Git Deployment Module (UGM-Inspired Primitives)

## 1. Objective
- **User request:** Integrate live-server code update capabilities inspired by `https://github.com/maccpro/universal-git-management` cleanly into `d:\acb.maccpro.com`, maintaining zero duplicate code, Laravel Modular Monolith architecture, SOLID principles, zero hardcoding, and full backward compatibility.
- **Confirmed User Decisions:**
  1. **Architecture:** Option 1 — Incrementally upgrade the existing built-in `GitManagerService` (`App\Modules\SuperAdmin\Services\Git\GitManagerService`) with UGM's best execution primitives (Lock Manager, Orchestrator, Deployment History, 1-Click Rollback, Signed Webhook Auto-Deploy, Standalone Admin UI).
  2. **Target Environment:** Configurable for BOTH **Webuzo/cPanel Shared Hosting** (`shared_hosting`) and **Dedicated Linux VPS** (`vps`) via `config/git_deploy.php` & `.env`.

## 2. Scope & Proposed Changes
| Step | File/module | Proposed change | Reason |
|---|---|---|---|
| 1 | `config/git_deploy.php` [NEW] | Env-driven config & hosting profiles (`shared_hosting` \| `vps`) | Zero hardcoding |
| 2 | `database/migrations/tenant/2026_12_31_000001_create_deployment_runs_table.php` [NEW] | Audit-grade deployment history table with `down()` | Tracks every deploy & rollback |
| 3 | `app/Ship/Deployment/Models/DeploymentRun.php` [NEW] | Shared tenant-scoped model with typed constants | Shared across SuperAdmin & Settings |
| 4 | `app/Ship/Deployment/Services/DeploymentLockManager.php` [NEW] & `Exceptions/DeploymentLockException.php` [NEW] | Cache + `flock` exclusive lock | Prevents concurrent deployments |
| 5 | `app/Modules/SuperAdmin/Services/Git/GitManagerService.php` | Dynamic secret, profile defaults, composer step, standalone skip, rollback, binary discovery, secret masking | Reuses existing Git engine |
| 6 | `app/Ship/Deployment/Services/DeploymentOrchestrator.php` [NEW] | Locked deploy/rollback/history/status coordinator | Single source of truth |
| 7 | `app/Ship/Deployment/Jobs/ExecuteGitDeploymentJob.php` [NEW] & `Http/Controllers/GitDeployWebhookController.php` [NEW] + `routes/api.php` | Signed `X-Hub-Signature-256` webhook auto-deploy | Push-to-deploy automation |
| 8 | `ExecuteGitPullAction.php`, `GitManagementController.php`, `routes/web.php` | Delegate pull to orchestrator; add SuperAdmin `history`/`rollback` | Unified behavior |
| 9 | `StandaloneGitDeploymentController.php` [NEW], `routes/tenant.php`, `resources/views/settings/git-deploy.blade.php` [NEW], `settings/index.blade.php` | Standalone-only Admin UI for deploy, history, rollback & webhook info | Easy live updates |

## 3. Approval
- **Plan status:** Approved (2026-12-31)
- **Approved scope:** Option 1 incremental upgrade with configurable `shared_hosting` and `vps` profiles, EGM plugin audit, verification, and local Conventional Commit.
