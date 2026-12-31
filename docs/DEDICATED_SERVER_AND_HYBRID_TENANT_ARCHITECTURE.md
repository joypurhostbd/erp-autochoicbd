# MACCPRO ERP — Dedicated Server With Database & Hybrid Multi-Tenant Architecture Guide

## 1. Executive Summary & Problem Formulation

### 1.1 Current Architecture
**MACCPRO (Multi Accounting Program)** বর্তমানে একটি পরিপক্ক **Multi-Tenant Shared-Codebase, Multi-Database SaaS** আর্কিটেকচারে পরিচালিত হচ্ছে:
- সেন্ট্রাল লারাভেল কোডবেস (`/public_html/pos-2`) সমস্ত সাধারণ টেন্যান্ট শেয়ার করে।
- ডোমেইন ভিত্তিক টেন্যান্ট রেজোলিউশন (`stancl/tenancy` v3.10) প্রতিটি রিকোয়েস্টে সংশ্লিষ্ট টেন্যান্টের ডাটাবেজ (`tenant_xxx` বা এক্সটার্নাল ডিবি) ডাইনামিকালি সংযুক্ত করে।
- শেয়ার্ড সার্ভার ও সিআই/সিডি স্ক্রিপ্ট (`deploy-webuzo.sh`) দিয়ে প্ল্যাটফর্মের আপডেট সম্পন্ন হয়।

### 1.2 The VIP / Enterprise Customization Dilemma
বাস্তব ব্যবসায়িক প্রয়োজনে কিছু বিশেষ ভিআইপি (VIP) বা এন্টারপ্রাইজ ক্লায়েন্টদের জন্য **বেস্পোক বিজনেস রুলস (Bespoke Logic)**, কাস্টম রিসিপ্ট/ইনভয়েস ক্যালকুলেশন, নিজস্ব এপিআই ইন্টিগ্রেশন বা স্পেশালাইজড অ্যাকাউন্টিং পলিসির প্রয়োজন হয়। 

শেয়ার্ড কোডবেসে এই পরিবর্তনগুলো পরিচালনা করার ক্ষেত্রে তিনটি মারাত্মক ঝুঁকি দেখা দেয়:
1. **Global SaaS Contamination (কোড বিশৃঙ্খলা ও রিগ্রেশন ঝুঁকি)**:
   শেয়ার্ড কোডবেসের ফাইলে বিশেষ ক্লায়েন্টের জন্য কন্ডিশনাল কোড (`if tenant == 'vip_client'`) লিখলে কোডবেস দ্রুত জটিল, স্প্যাগেটি ও ভঙ্গুর হয়ে পড়ে। একটি ক্লায়েন্টের কাস্টম লজিকের ভুলে অন্য সাধারণ শত শত ক্লায়েন্টের সিস্টেম ডাউন বা বাগাক্রান্ত হতে পারে।
2. **Involuntary Overwrite on Global Upgrades (অনিচ্ছাকৃত আপগ্রেড বিপর্যয়)**:
   সেন্ট্রাল SaaS-এ যখন নিয়মিত নতুন ফিচার বা সিকিউরিটি ফিক্স রিলিজ করা হয় (`git pull origin main`), তখন শেয়ার্ড কোডবেসের পরিবর্তন উক্ত কাস্টম ক্লায়েন্টের ফাইলকে ওভাররাইট করে ফেলতে পারে বা তাদের কাস্টমাইজেশন ভেঙে দিতে পারে।
3. **Database Schema Divergence (ডাটাবেজ স্কিমা অসঙ্গতি)**:
   কাস্টম টেন্যান্টের জন্য কোনো টেবিলে নতুন কলাম বা অল্টারেশন করলে সেন্ট্রাল মাইগ্রেশন কমান্ড (`tenants:artisan "migrate"`) রান করার সময় অন্য টেন্যান্টদের ডিবিতে কনফ্লিক্ট তৈরি হতে পারে।

---

## 2. The Solution: Dual-Tier Hybrid SaaS Architecture

আমরা সিস্টেমটিকে দুটি সুস্পষ্ট টায়ারে বিভক্ত করার আর্কিটেকচারাল সমাধান গ্রহণ করেছি:

```mermaid
flowchart TD
    subgraph Central Control Plane [Central SaaS Control Master: SuperAdmin]
        CP1[SuperAdmin Panel: /super-admin/tenants/create]
        CP2[Central Postgres DB: Plans, Billing, Licenses, SSH Metadata]
        CP3[SMS Gateway Master & Payment Webhooks]
        CP4[Automated SSH / VHost Provisioning Engine]
    end

    subgraph Tier 1: Shared Public Cluster [Standard Tenants: 95% of Clients]
        S1[Shared Web Codebase: /var/www/pos-shared]
        S2[Stancl Tenancy Router: tenant1.pos.com, tenant2.pos.com]
        S3[Shared Queue Workers]
        S4[Tenant DB 1, Tenant DB 2, Tenant DB 3...]
    end

    subgraph Tier 2: Dedicated Enterprise Instances [VIP / Custom Tenants: 5% of Clients]
        D1[Dedicated Directory: /home/tenants/megastore/public_html]
        D2[Git Branch: enterprise/megastore]
        D3[Dedicated Postgres DB]
        D4[Dedicated PHP-FPM Pool & Supervisor Queue Worker]
        D5[Custom Domain: erp.megastore.com.bd]
    end

    CP1 -->|Standard Provisioning| Tier1
    CP4 -->|SSH Automation + Git Clone + Setup| Tier2
    Tier2 -.->|Daily License Ping & SMS Sync| Central Control Plane
```

### 2.1 Tier 1: Shared Public Cluster (95% Clients)
- সাধারণ ক্লায়েন্টরা শেয়ার্ড সার্ভার ও কমন কোডবেসে থাকবেন।
- সেন্ট্রাল সিআই/সিডি কেবল এই শেয়ার্ড ক্লাস্টারকে আপডেট করবে।

### 2.2 Tier 2: Dedicated Enterprise Instances (5% VIP Clients)
- ভিআইপি ক্লায়েন্টদের জন্য আলাদা ফাইল সার্ভার (রিমোট VPS অথবা একই সার্ভারের আলাদা VHost ডিরেক্টরি) তৈরি হবে।
- প্রতিটি ভিআইপি ক্লায়েন্টের জন্য ডেডিকেটেড গিট ব্রাঞ্চ (`enterprise/{client_slug}`) থাকবে।
- গ্লোবাল SaaS আপগ্রেড হলে এই ডেডিকেটেড ইনস্ট্যান্সের কোনো কোড বা ডাটাবেজ স্পর্শ করা হবে না।

---

## 3. SuperAdmin UI: "Dedicated Server With Database Configuration" Card

`http://maccpro-mon.test/super-admin/tenants/create` পেজে বিদ্যমান **Dedicated Database Configuration (Optional)** কার্ডের নিচেই নতুন প্রিমিয়াম কার্ডটি যুক্ত হবে।

```mermaid
graph TD
    subgraph UI Layout [super-admin/tenants/create.blade.php]
        C1[Tenant Details & Admin Account]
        C2[Plan & Resource Limits]
        C3[Card 1: Dedicated Database Configuration - Existing]
        C4[Card 2: Dedicated Server & Codebase Configuration - NEW VIP CARD]
        C5[Storage Allocation & Governance]
    end

    C4 --> F1[Toggle: Enable Dedicated Server / Isolated Codebase]
    F1 -- Checked --> F2[Deployment Mode: Remote VPS via SSH vs Local Isolated VHost]
    F1 -- Checked --> F3[Git Branch: enterprise/client-slug & Base Ref]
    F1 -- Checked --> F4[SSH Host, Port, User, Auth Key / Password]
    F1 -- Checked --> F5[Remote Web Path & Auto Nginx VHost]
    F1 -- Checked --> F6[Button: Test SSH Connection & Environment]
```

### 3.1 Card Structure & Fields Specification

| ফিল্ডের নাম | টাইপ | ডিফল্ট মান | বিবরণ |
| :--- | :--- | :--- | :--- |
| `use_dedicated_server` | Checkbox | `0` (Unchecked) | ভিআইপি টেন্যান্টের জন্য ডেডিকেটেড সার্ভার ও কোডবেস সক্রিয় করার মাস্টার টগল। |
| `server_deployment_mode` | Select / Radio | `remote_ssh` | `remote_ssh` (আলাদা রিমোট VPS) অথবা `local_vhost` (একই সার্ভারের আলাদা পাথ)। |
| `git_branch` | Text | `enterprise/{id}` | টেন্যান্টের নির্দিষ্ট গিট ব্রাঞ্চ (Tenant ID থেকে স্বয়ংক্রিয়ভাবে জেনারেট হবে)। |
| `git_base_ref` | Text | `dev` | কোন মূল রিলিজ বা ট্যাগ থেকে ব্রাঞ্চ তৈরি হবে (যেমন: `dev`, `main`, `v1.2.0`)। |
| `ssh_host` | Text | খালি | রিমোট VPS-এর আইপি এড্রেস বা ডোমেইন। |
| `ssh_port` | Number | `22` | SSH পোর্ট নম্বর। |
| `ssh_username` | Text | `root` | SSH ইউজারনেম (`root`, `ubuntu`, `webuzo`)। |
| `ssh_auth_type` | Select | `key` | অথেনটিকেশন টাইপ: `key` (প্রাইভেট কী - প্রস্তাবিত) বা `password`। |
| `ssh_credential` | Password / Textarea | খালি | SSH প্রাইভেট কী অথবা পাসওয়ার্ড (ডাটাবেজে এনক্রিপ্টেড সেভ হবে)। |
| `remote_app_path` | Text | `/home/tenants/{id}/public_html` | টার্গেট সার্ভারে লারাভেল অ্যাপ্লিকেশনের ইনস্টলেশন ডিরেক্টরি। |
| `auto_configure_vhost` | Checkbox | `1` (Checked) | Nginx Server Block এবং SSL স্বয়ংক্রিয়ভাবে কনফিগার করার নির্দেশ। |
| `bundle_with_dedicated_db` | Checkbox | `1` (Checked) | উপরের Dedicated Database কার্ডের ক্রেডেনশিয়ালগুলোর সাথে অটো-সিঙ্ক। |

### 3.2 Real-time "Test SSH & Server Environment" Probe
অ্যাডমিন ফর্ম সাবমিট করার আগেই একটি AJAX বাটনে ক্লিক করে রিমোট সার্ভার ডায়াগনস্টিক সম্পন্ন করতে পারবেন:
- SSH হ্যান্ডশেক ভ্যালিডেশন
- অপারেটিং সিস্টেম ও কার্নেল চেক (`uname -a`)
- PHP সংস্করণ ও এক্সটেনশন অডিট (`php -v`, `pdo_pgsql`, `bcmath`, `fileinfo`)
- Composer ও Git ইনস্টলেশন স্ট্যাটাস
- রিমোট ডিরেক্টরির রাইট পারমিশন (`test -w {path}`)

---

## 4. Backend Technical Architecture & Flow

```mermaid
sequenceDiagram
    autonumber
    actor Admin as Super Admin
    participant UI as Browser (/super-admin/tenants/create)
    participant Ctrl as TenantServerController & TenantController
    participant Action as CreateTenantAction
    participant Queue as Laravel Horizon / Background Queue
    participant Remote as Remote Server / VHost via SSH
    participant CentralDB as Central Database (PostgreSQL)

    Admin->>UI: Fill Form & Click "Test SSH & Server Environment"
    UI->>Ctrl: POST /super-admin/tenants/test-server-connection
    Ctrl->>Remote: SSH Probe (uname, php -v, composer, git, write permissions)
    Remote-->>Ctrl: Probe Success (OS, PHP 8.4, Composer 2.7, Writable: OK)
    Ctrl-->>UI: 200 OK with Environment Audit Badge

    Admin->>UI: Submit Create Tenant Form
    UI->>Ctrl: POST /super-admin/tenants
    Ctrl->>Action: CreateTenantAction::run(dto)
    Action->>CentralDB: Save Tenant Record (deployment_type='dedicated', server_status='provisioning')
    Action->>Queue: Dispatch ProvisionDedicatedServerJob(tenant_id)
    Action-->>UI: Redirect with "Tenant created. Server provisioning in background."

    Queue->>Remote: SSH Connection (Encrypted Central Key)
    Note over Remote: Step 1: Create Linux User & Web Path (/home/{slug}/public_html)<br/>Step 2: Git Clone repo into target path<br/>Step 3: Checkout branch enterprise/{slug}<br/>Step 4: Generate .env with Dedicated DB & TENANCY_STANDALONE_MODE=true<br/>Step 5: composer install --no-dev & npm run build<br/>Step 6: php artisan key:generate & php artisan migrate --force<br/>Step 7: Configure Nginx VHost & Reload PHP-FPM<br/>Step 8: Setup Supervisor Queue Worker (pos-worker-{slug})
    Remote-->>Queue: Provisioning Completed (Exit Code 0)
    Queue->>CentralDB: Update Tenant (server_status='active', server_provisioned_at=now())
    Queue->>Admin: Send Notification: "Dedicated Tenant is Live!"
```

---

## 5. Technical Challenges & Deep Architectural Solutions

### 5.1 Stancl Tenancy Standalone Mode Compatibility
**সমস্যা**: কোডবেসটিতে `stancl/tenancy` প্যাকেজ এবং `routes/tenant.php` রয়েছে, যা সেন্ট্রাল ডেটাবেজে ডোমেইন খুঁজে টেন্যান্ট ইনিশিয়ালাইজ করে। ডেডিকেটেড সিঙ্গেল ইনস্ট্যান্সে দূরবর্তী সেন্ট্রাল ডেটাবেজের সংযোগ ফেল করলে সাইট ডাউন হতে পারে।  
**সমাধান**:  
আমরা `config/tenancy.php`-এ একটি `standalone_mode` কনফিগারেশন যোগ করব:
```php
'standalone_mode' => env('TENANCY_STANDALONE_MODE', false),
'standalone_tenant_id' => env('TENANCY_STANDALONE_TENANT_ID', null),
```
যখন ডেডিকেটেড সার্ভারের `.env` ফাইলে `TENANCY_STANDALONE_MODE=true` থাকবে:
- অ্যাপ্লিকেশন বুটের সময় স্বয়ংক্রিয়ভাবে `tenancy()->initialize(env('TENANCY_STANDALONE_TENANT_ID'))` এক্সিকিউট হবে।
- কোনো রিমোট ডোমেইন রেজোলিউশন মিডলওয়্যারের প্রয়োজন হবে না।
- ফলস্বরূপ, অ্যাপ্লিকেশনের সমস্ত `tenant('id')`, `tenant_asset()`, মডেল স্কোপিং, এবং ১৪টি মডিউলের **১টি লাইন কোডও পরিবর্তন না করে সরাসরি কাজ করবে**।

### 5.2 Git Branching & Upstream Isolation Policy
- **Main / Dev Branches**: পাবলিক SaaS কোডবেস। গ্লোবাল ডিপ্লয়মেন্ট স্ক্রিপ্ট কেবল `main` থেকে কোড আপডেট করবে।
- **Enterprise Client Branches**: প্রতিটি ডেডিকেটেড টেন্যান্টের জন্য আলাদা ব্রাঞ্চ (`enterprise/{client_slug}`) থাকবে।
- **কাস্টম কোড সুরক্ষা**: ডেভেলপাররা উক্ত ক্লায়েন্টের কাস্টম ফিচার কেবল তাদের নির্দিষ্ট ব্রাঞ্চে পুশ ও ডেপ্লয় করবেন।
- **সিলেক্টিভ আপস্ট্রিম মার্জ**: যদি ভবিষ্যতে কোনো কোর বাগফিক্স বা সিকিউরিটি প্যাচ ক্লায়েন্ট ইনস্ট্যান্সে দিতে হয়, তা ম্যানুয়ালি টেস্ট করে মার্জ করা যাবে:
  ```bash
  git checkout enterprise/client_megastore
  git fetch origin dev
  git merge origin/dev --no-commit
  # Resolve conflicts, run tests, and deploy to that dedicated server only
  ```

### 5.3 Central Billing Governance, Licensing & Kill-Switch
সার্ভার আলাদা হলেও ক্লায়েন্ট যাতে সাবস্ক্রিপশন ফি ফাঁকি দিতে না পারে:
1. **License Heartbeat Middleware**:
   - ডেডিকেটেড ইনস্ট্যান্সে `ValidateEnterpriseLicense` মিডলওয়্যার থাকবে।
   - প্রতি ২৪ ঘণ্টায় ব্যাকগ্রাউন্ড শিডিউলার সেন্ট্রাল মাস্টারের `/api/v1/license/verify` এন্ডপয়েন্টে সাইনড টোকেনসহ পিং পাঠাবে।
2. **Remote Kill-Switch / Suspension**:
   - সুপার অ্যাডমিন সেন্ট্রাল প্যানেল থেকে টেন্যান্ট 'Suspend' করলে পরবর্তী হার্টবিট বা তাৎক্ষণিক রিমোট ওয়েবহুকের মাধ্যমে ডেডিকেটেড সাইটটিতে অ্যাক্সেস বন্ধ হয়ে পেমেন্ট ডিউ স্ক্রিন প্রদর্শিত হবে।
3. **SMS Wallet Centralization**:
   - এসএমএস ব্যালেন্স সেন্ট্রাল অ্যাকাউন্ট থেকেই ডেবিট হবে। রিমোট ইনস্ট্যান্স সেন্ট্রাল গেটওয়ে দিয়ে এসএমএস পাঠাবে, ফলে রেভিনিউ লিকেজের সুযোগ থাকবে না।

---

## 6. Linux Server & Infrastructure Security (JoypurHost Standards)

1. **SSH Key Governance**:
   - সেন্ট্রাল সার্ভার রিমোট সার্ভারগুলোতে একটি ডেডিকেটেড **Ed25519 Deployment Key** দিয়ে সংযোগ স্থাপন করবে।
   - পাসওয়ার্ড ডেটাবেজে সম্পূর্ণ এনক্রিপ্টেড (`Crypt::encryptString`) থাকবে।
2. **Process & Memory Isolation (PHP-FPM Pool)**:
   - প্রতিটি ডেডিকেটেড টেন্যান্টের জন্য আলাদা **PHP-FPM Pool** (`/etc/php-fpm.d/{tenant_slug}.conf`) তৈরি হবে যাতে মেমোরি লিমিট ও এক্সিকিউশন টাইম অন্য কোনো প্রসেসকে প্রভাবিত করতে না পারে।
3. **Automated Remote Backups**:
   - সেন্ট্রাল ব্যাকআপ ইঞ্জিনের মাধ্যমে ডেডিকেটেড টেন্যান্টের ডাটাবেজ এবং স্টোরেজ ডিরেক্টরি সেন্ট্রাল Cloudflare R2 বা AWS S3-এ এনক্রিপ্টেড অবস্থায় ব্যাকআপ সংরক্ষিত হবে।

---

## 7. Implementation Roadmap & Steps

1. **Database Migration**:
   `database/migrations/2026_09_17_000001_add_dedicated_server_columns_to_tenants_table.php` তৈরি করা।
2. **Backend Controller & Actions**:
   `TenantServerController`, `TestTenantServerRequest`, এবং `TestTenantServerConnectionAction` প্রস্তুত করা।
3. **UI Integration**:
   `resources/views/super-admin/tenants/create.blade.php`-এ নতুন VIP কার্ড ও সংশ্লিষ্ট জাভাস্ক্রিপ্ট যুক্ত করা।
4. **Provisioning Job & Standalone Tenancy Setup**:
   `ProvisionDedicatedServerJob` এবং `config/tenancy.php`-এ স্ট্যান্ডঅ্যালোন মোড নিশ্চিত করা।
5. **Quality & Verification**:
   Pest/PHPUnit টেস্ট রান করা ও Laravel Pint দিয়ে কোড ফরম্যাটিং সম্পন্ন করা।
