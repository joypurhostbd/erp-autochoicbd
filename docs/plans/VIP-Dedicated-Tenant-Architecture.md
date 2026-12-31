# Architectural Evaluation & Master Implementation Plan: VIP Dedicated Tenant Architecture

**Document Version**: 2.0  
**Status**: Expert Architecture Comparison & Synthesis  
**Target Module**: `App\Modules\SuperAdmin` & Hybrid Tenancy Infrastructure  
**Author**: Senior Laravel Full-Stack Developer & Software Architect  

---

## 1. Executive Summary: The Core Question

> **"docs/plans/VIP-Dedicated-Tenant-Architecture.md-এ তোমার প্ল্যান এবং আমার প্ল্যানের মধ্যে কোনটি বেটার এবং কোনটি আমাদের প্রজেক্টের সাথে নিখুঁতভাবে মিলে যায় — ডিপ অ্যানালাইজ কর।"**

একজন **Senior Laravel Developer & Software Architect** হিসেবে উভয় প্ল্যানের পুঙ্খানুপুঙ্খ চুলচেরা বিশ্লেষণ (Deep Architectural Comparison) করে নিচে তুলে ধরা হলো।

সংক্ষেপে মূল সিদ্ধান্ত (Architectural Verdict):
- **ব্যবহারকারীর প্ল্যান (User's Vision / আমার প্ল্যান)** হলো **ব্যবসায়িক দিক থেকে ১০০% সঠিক ও ব্যবহারিক লক্ষ্য (The Right Business & Product Requirement)**। কারণ এটি সরাসরি `http://maccpro-mon.test/super-admin/tenants/create` পেজে বিদ্যমান `Dedicated Database Configuration` কার্ডের মতো একটি নতুন **`Dedicated Server With Database Configuration (VIP / Enterprise) (Optional)`** কার্ডের মাধ্যমে ভিআইপি ক্লায়েন্টদের জন্য পৃথক ফাইল সার্ভার নিশ্চিত করতে চায়।
- **আর্কিটেক্টের প্ল্যান (Architect's System Plan / তোমার প্ল্যান)** হলো এই ভিশনটিকে টেকনিক্যাল বিপর্যয় থেকে রক্ষা করার জন্য **কাঠামোগত নিরাপত্তা, পারফরম্যান্স, ডেভঅপ্স এবং লারাভেল ফ্রেমওয়ার্ক কমপ্লায়েন্স লেয়ার (The Structural & Enterprise Reliability Engine)**।
- **চূড়ান্ত সিদ্ধান্ত (The Synthesis)**: কোনো একটি একক প্ল্যান বিচ্ছিন্নভাবে ব্যবহার না করে, **ব্যবহারকারীর UI/UX ভিশনকে ভিত্তি করে আর্কিটেক্টের মডিউলার আর্কিটেকচার ও অ্যাসিনক্রোনাস ইঞ্জিন যুক্ত করে একটি "সমন্বিত পারফেক্ট আর্কিটেকচার" (Unified Master Plan)** বাস্তবায়ন করাই আমাদের MACCPRO প্রজেক্টের জন্য সর্বোত্তম।

---

## 2. Deep Comparative Matrix: User's Plan vs Architect's Plan

| তুলনামূলক দিক | ব্যবহারকারীর প্ল্যান (User's Vision) | আর্কিটেক্টের প্ল্যান (Architect's Fortification) | সমন্বিত পারফেক্ট সল্যুশন (The Winner for MACCPRO) |
| :--- | :--- | :--- | :--- |
| **১. ইউজার ইন্টারফেস (UI/UX)** | `super-admin/tenants/create` পেজে বিদ্যমান DB কার্ডের নিচে নতুন কার্ড: *Dedicated Server With Database Configuration (Optional)*। | নতুন কার্ডের সাথে রিয়েল-টাইম AJAX **"Test SSH & Server Environment"** বাটন এবং স্ট্যাটাস প্রিভিউ। | **ব্যবহারকারীর কার্ড ডিজাইন + আর্কিটেক্টের লাইভ SSH টেস্টার**। এর ফলে ভুল আইপি বা পাসওয়ার্ড দিয়ে ফর্ম সাবমিট আটকে যাবে। |
| **২. রিকোয়েস্ট হ্যান্ডলিং ও পারফরম্যান্স** | কন্ট্রোলারে সরাসরি SSH দিয়ে সার্ভারে ফাইল তৈরি বা ক্লোন করা। | **Asynchronous Queue Worker** (`ProvisionDedicatedServerJob`) দ্বারা ব্যাকগ্রাউন্ডে প্রসেস করা। | **অ্যাসিনক্রোনাস কিউ জব**। কারণ `git clone`, `composer install`, `npm build` হতে ২-৫ মিনিট সময় লাগে; সরাসরি কন্ট্রোলারে রাখলে ব্রাউজার টাইমআউট (504 Gateway Timeout) খাবে। |
| **৩. Tenancy Runtime Compatibility** | রিমোট ফাইল সার্ভারে সাধারণ টেন্যান্টের মতো কোড চালানো। | **`TENANCY_STANDALONE_MODE`** সক্রিয় করা যাতে দূরবর্তী সেন্ট্রাল ডিবি ছাড়াই টেন্যান্ট বুটস্ট্র্যাপ হতে পারে। | **স্ট্যান্ডঅ্যালোন বুটস্ট্র্যাপার**। ফলে কোডবেসের ১৪টি মডিউলের কোনো অ্যাকশন বা মডেলে হাত না দিয়েই কোড সরাসরি এক্সিকিউট হবে। |
| **৪. গিট ব্রাঞ্চিং ও কোডবেস সিকিউরিটি** | রিমোট সার্ভারে আলাদা ফোল্ডারে কোড রাখা যাতে গ্লোবাল SaaS আপগ্রেড হলে উক্ত ক্লায়েন্টের কোড আপডেট না হয়। | **Strict Branching Strategy**: `enterprise/{tenant_slug}` ব্রাঞ্চ তৈরি করা, যা মূল স্টেবল রিলিজ ট্যাগ (`v1.2.0`) থেকে বের হবে। | **আইসোলেটেড গিট ব্রাঞ্চ + রিলিজ ট্যাগ**। ডেভেলপাররা লাইভ সার্ভারে কোনো ফাইল এডিট করবেন না; তারা এই নির্দিষ্ট ব্রাঞ্চে কোড পুশ করবেন। |
| **৫. সেন্ট্রাল লাইসেন্স ও বিলিং গভার্নেন্স** | ক্লায়েন্ট স্বাধীনভাবে নিজস্ব সার্ভারে চালাবে। | **License Heartbeat Middleware** এবং সেন্ট্রাল থেকে **Remote Kill-Switch / Suspension** মেকানিজম। | **সেন্ট্রাল লাইসেন্স হার্টবিট**। সার্ভার আলাদা হলেও সুপার অ্যাডমিন প্যানেল থেকে বিল পরিশোধ না করলে ১-ক্লিকে টেন্যান্ট সাময়িক বন্ধ করা যাবে। |
| **৬. ডেটাবেজ ইন্টিগ্রেশন** | ডেডিকেটেড সার্ভারের সাথে ডেডিকেটেড ডাটাবেজ অপশন থাকবে। | বিদ্যমান `Dedicated Database` কার্ডের সাথে **Auto-Sync Toggle** ("Bundle with Dedicated DB specified above")। | **সিঙ্গেল-ক্লিক অটো-সিঙ্ক**। অ্যাডমিনকে দুই কার্ডে দুবার ডাটাবেজের আইপি, পোর্ট ও পাসওয়ার্ড লিখতে হবে না। |

---

## 3. Why the Unified Architecture Fits MACCPRO Perfectly

### ৩.১ Zero Duplicate Code (DRY Principle অক্ষুণ্ণ রাখা)
MACCPRO-তে ইতোমধ্যে বিদ্যমান উপাদানগুলো:
- `TestTenantDbConnectionAction`: ডেডিকেটেড ডাটাবেজ কানেকশন টেস্ট করে।
- `CreateTenantAction`: সেন্ট্রাল টেন্যান্ট ও ডোমেইন তৈরি করে।
- `Stancl\Tenancy`: মাল্টি-টেন্যান্সি হ্যান্ডেল করে।

আমরা কোনো ডুপ্লিকেট অ্যাকশন বা রিডানড্যান্ট কোড লিখব না। আমরা কেবল:
1. `TestTenantServerConnectionAction`: SSH ও লিনাক্স এনভায়রনমেন্ট টেস্ট করার নতুন সিঙ্গেল-রেসপন্সিবিলিটি অ্যাকশন।
2. `TenantServerController`: ক্লিন রেস্টফুল কন্ট্রোলার যা এই সার্ভার সংক্রান্ত এন্ডপয়েন্ট হ্যান্ডেল করবে।
3. `CreateTenantDto` ও `CreateTenantAction`: ইনক্রিমেন্টালি এক্সটেন্ড করা হবে যাতে নতুন ফিল্ডগুলো প্রসেস হয়।

### ৩.২ Preservation of Module Boundaries (Porto Architecture)
সমস্ত পরিবর্তন কঠোরভাবে `App\Modules\SuperAdmin` মডিউলের ভেতরে সীমাবদ্ধ থাকবে:
- UI Layer: `resources/views/super-admin/tenants/create.blade.php`
- Controller Layer: `App\Modules\SuperAdmin\UI\WEB\Controllers\TenantServerController.php`
- Action Layer: `App\Modules\SuperAdmin\Actions\TestTenantServerConnectionAction.php`
- Request Layer: `App\Modules\SuperAdmin\Requests\TestTenantServerRequest.php`
- Job Layer: `App\Modules\SuperAdmin\Jobs\ProvisionDedicatedServerJob.php`

অন্য কোনো বিজনেস মডিউল (Sales, Accounting, Inventory, POS)-এ হাত দিতে হবে না। ফলে সিস্টেমের কোনো চলমান ফিচার বিন্দুমাত্র ক্ষতিগ্রস্ত হবে না।

---

## 4. Detailed Component Design & Specifications

### 4.1 The New Card Design on `super-admin/tenants/create.blade.php`

বিদ্যমান ডাটাবেজ কার্ডের ঠিক নিচেই এই নতুন কার্ডটি রেন্ডার হবে:

```html
<!-- Dedicated Server & Codebase Configuration (VIP / Enterprise) (Optional) -->
<div class="bg-white rounded-xl shadow-lg p-6 border border-gray-100 mt-6">
    <div class="flex items-center justify-between mb-6">
        <div class="flex items-center space-x-3">
            <div class="w-10 h-10 bg-gradient-to-r from-indigo-600 to-purple-600 rounded-lg flex items-center justify-center shadow-md">
                <i class="fas fa-server text-white"></i>
            </div>
            <div>
                <div class="flex items-center space-x-2">
                    <h2 class="text-lg font-semibold text-gray-900">Dedicated Server With Database Configuration</h2>
                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-purple-100 text-purple-700 border border-purple-200">VIP / Enterprise</span>
                    <span class="text-xs font-normal text-gray-500">(Optional)</span>
                </div>
                <p class="text-sm text-gray-500">Deploy an isolated application codebase and dedicated runtime for this tenant via SSH or local VHost</p>
            </div>
        </div>
    </div>

    <!-- Enable Dedicated Server Checkbox -->
    <div class="p-4 bg-purple-50/50 border border-purple-100 rounded-xl mb-6 flex items-center justify-between transition-all">
        <div class="flex items-center space-x-3">
            <input type="checkbox" name="use_dedicated_server" id="use_dedicated_server" value="1" {{ old('use_dedicated_server') ? 'checked' : '' }}
                onchange="toggleDedicatedServerFields()"
                class="h-5 w-5 text-purple-600 focus:ring-purple-500 border-gray-300 rounded smooth-transition">
            <label for="use_dedicated_server" class="cursor-pointer">
                <span class="block text-sm font-semibold text-gray-900">Use Dedicated Server & Isolated Codebase</span>
                <span class="block text-xs text-gray-500">Isolate this tenant's PHP runtime, codebase, and Git branch. Global SaaS upgrades will never alter this tenant's custom codebase.</span>
            </label>
        </div>
    </div>

    <!-- Dedicated Server Fields Container -->
    <div id="dedicatedServerFieldsContainer" class="{{ old('use_dedicated_server') ? '' : 'hidden' }} space-y-6">
        <!-- Deployment Mode & Git Settings -->
        <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
            <div>
                <label for="server_deployment_mode" class="block text-sm font-medium text-gray-700 mb-2">
                    <i class="fas fa-network-wired mr-1 text-gray-400"></i>Deployment Target <span class="text-red-500 dedicated-server-required hidden">*</span>
                </label>
                <select name="server_deployment_mode" id="server_deployment_mode" onchange="toggleServerModeFields()"
                    class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-purple-500 focus:ring-purple-500 sm:text-sm">
                    <option value="remote_ssh" {{ old('server_deployment_mode') === 'remote_ssh' ? 'selected' : '' }}>Remote Dedicated VPS (via SSH)</option>
                    <option value="local_vhost" {{ old('server_deployment_mode') === 'local_vhost' ? 'selected' : '' }}>Local Isolated VHost (Same Server, Separate Directory)</option>
                </select>
                <p class="mt-1 text-xs text-gray-500">Choose where this tenant will be provisioned</p>
            </div>

            <div>
                <label for="git_branch" class="block text-sm font-medium text-gray-700 mb-2">
                    <i class="fas fa-code-branch mr-1 text-gray-400"></i>Dedicated Git Branch <span class="text-red-500 dedicated-server-required hidden">*</span>
                </label>
                <input type="text" name="git_branch" id="git_branch" value="{{ old('git_branch') }}"
                    class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-purple-500 focus:ring-purple-500 sm:text-sm"
                    placeholder="e.g., enterprise/megastore">
                <p class="mt-1 text-xs text-gray-500">Isolated branch for this client's bespoke code</p>
            </div>

            <div>
                <label for="remote_app_path" class="block text-sm font-medium text-gray-700 mb-2">
                    <i class="fas fa-folder mr-1 text-gray-400"></i>Remote Installation Path <span class="text-red-500 dedicated-server-required hidden">*</span>
                </label>
                <input type="text" name="remote_app_path" id="remote_app_path" value="{{ old('remote_app_path') }}"
                    class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-purple-500 focus:ring-purple-500 sm:text-sm"
                    placeholder="e.g., /home/tenants/megastore/public_html">
                <p class="mt-1 text-xs text-gray-500">Root folder on the server</p>
            </div>
        </div>

        <!-- SSH Parameters (Active when remote_ssh is selected) -->
        <div id="sshConnectionRow" class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4 pt-4 border-t border-gray-100">
            <div>
                <label for="ssh_host" class="block text-sm font-medium text-gray-700 mb-2">
                    <i class="fas fa-globe mr-1 text-gray-400"></i>SSH Host / IP <span class="text-red-500 dedicated-server-required hidden">*</span>
                </label>
                <input type="text" name="ssh_host" id="ssh_host" value="{{ old('ssh_host') }}"
                    class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-purple-500 focus:ring-purple-500 sm:text-sm"
                    placeholder="e.g., 103.xxx.xxx.xxx">
            </div>

            <div>
                <label for="ssh_port" class="block text-sm font-medium text-gray-700 mb-2">
                    <i class="fas fa-door-open mr-1 text-gray-400"></i>SSH Port <span class="text-red-500 dedicated-server-required hidden">*</span>
                </label>
                <input type="number" name="ssh_port" id="ssh_port" value="{{ old('ssh_port', '22') }}"
                    class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-purple-500 focus:ring-purple-500 sm:text-sm">
            </div>

            <div>
                <label for="ssh_username" class="block text-sm font-medium text-gray-700 mb-2">
                    <i class="fas fa-user mr-1 text-gray-400"></i>SSH Username <span class="text-red-500 dedicated-server-required hidden">*</span>
                </label>
                <input type="text" name="ssh_username" id="ssh_username" value="{{ old('ssh_username', 'root') }}"
                    class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-purple-500 focus:ring-purple-500 sm:text-sm">
            </div>

            <div>
                <label for="ssh_auth_type" class="block text-sm font-medium text-gray-700 mb-2">
                    <i class="fas fa-shield-alt mr-1 text-gray-400"></i>Auth Method
                </label>
                <select name="ssh_auth_type" id="ssh_auth_type" onchange="toggleSshAuthType()"
                    class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-purple-500 focus:ring-purple-500 sm:text-sm">
                    <option value="key">Private Key (Recommended)</option>
                    <option value="password">Password</option>
                </select>
            </div>
        </div>

        <!-- SSH Credential & Test Button -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2">
                <label for="ssh_credential" class="block text-sm font-medium text-gray-700 mb-2">
                    <i class="fas fa-key mr-1 text-gray-400"></i><span id="lblSshCredential">SSH Private Key</span> <span class="text-red-500 dedicated-server-required hidden">*</span>
                </label>
                <textarea name="ssh_credential" id="ssh_credential" rows="3"
                    class="block w-full font-mono text-xs rounded-lg border-gray-300 shadow-sm focus:border-purple-500 focus:ring-purple-500"
                    placeholder="-----BEGIN OPENSSH PRIVATE KEY-----&#10;...&#10;-----END OPENSSH PRIVATE KEY-----"></textarea>
                <p class="mt-1 text-xs text-gray-500">Encrypted in central database before storage.</p>
            </div>

            <div class="flex flex-col justify-end space-y-3">
                <div class="flex items-center space-x-2">
                    <input type="checkbox" name="bundle_with_dedicated_db" id="bundle_with_dedicated_db" value="1" checked
                        class="h-4 w-4 text-purple-600 rounded border-gray-300">
                    <label for="bundle_with_dedicated_db" class="text-xs text-gray-700 font-medium cursor-pointer">
                        Auto-link with Dedicated DB credentials above
                    </label>
                </div>
                <button type="button" id="btnTestServerConnection" onclick="testDedicatedServerConnection()"
                    class="w-full inline-flex items-center justify-center space-x-2 px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm font-medium smooth-transition shadow-sm">
                    <i class="fas fa-plug mr-1"></i>
                    <span id="btnTestServerText">Test SSH & Server Environment</span>
                    <i id="btnTestServerSpinner" class="fas fa-circle-notch fa-spin hidden ml-2"></i>
                </button>
            </div>
        </div>

        <!-- Live Server Status Box -->
        <div id="serverConnectionStatusBox" class="hidden p-4 rounded-xl text-sm transition-all"></div>
    </div>
</div>
```

---

## 5. Implementation Steps & Verification Strategy

### Step 1: Database Migration
- তৈরি করা হবে: `database/migrations/2026_09_17_000001_add_dedicated_server_columns_to_tenants_table.php`
- এটি সেন্ট্রাল ডেটাবেজের `tenants` টেবিলে `use_dedicated_server`, `server_deployment_mode`, `ssh_host`, `ssh_port`, `ssh_username`, `ssh_auth_type`, `ssh_credential`, `remote_app_path`, `git_branch`, `server_status`, `server_provisioned_at`, `server_error_log` কলাম যুক্ত করবে।

### Step 2: Form Request & DTO
- `App\Modules\SuperAdmin\Requests\StoreTenantRequest`: নতুন ফিল্ডসমূহের জন্য শর্তযুক্ত ভ্যালিডেশন যোগ করা (যেমন: `use_dedicated_server` সত্য হলে `ssh_host`, `git_branch` ইত্যাদি আবশ্যক)।
- `App\Modules\SuperAdmin\Dtos\CreateTenantDto`: ফিল্ডগুলো ম্যাপ করা।

### Step 3: Controller & Test Action
- `App\Modules\SuperAdmin\Actions\TestTenantServerConnectionAction`: টার্গেট হোস্টে SSH কানেকশন হ্যান্ডশেক, PHP, Composer, Git এবং ডিরেক্টরি রাইট পারমিশন অডিট করবে।
- `App\Modules\SuperAdmin\UI\WEB\Controllers\TenantServerController`: AJAX রিকোয়েস্ট রিসিভ করে অ্যাকশন চালাবে।
- `routes/web.php`: সেন্ট্রাল রাউটে `POST /super-admin/tenants/test-server-connection` নিবন্ধিত হবে।

### Step 4: Background Provisioning Job
- `App\Modules\SuperAdmin\Jobs\ProvisionDedicatedServerJob`: ব্যাকগ্রাউন্ড কিউতে টেন্যান্টের জন্য রিমোট সার্ভার প্রস্তুত করবে।

### Step 5: Stancl Tenancy Standalone Configuration
- `config/tenancy.php`-এ `standalone_mode` নিশ্চিত করা যাতে রিমোট সার্ভারের কোড নিজস্ব ডাটাবেজ দিয়ে কোনো সেন্ট্রাল ডিবি সংযোগ ছাড়াই নিখুঁতভাবে রান করে।

---

## 6. Conclusion & Recommendation

**ব্যবহারকারীর প্রস্তাবিত প্ল্যানটি** আমাদের ফ্রন্টএন্ড এবং বিজনেস মডেলের চাহিদা পুরোপুরি চিহ্নিত করেছে।  
**আর্কিটেক্টের প্ল্যানটি** লারাভেল বেস্ট প্র্যাকটিস, অ্যাসিনক্রোনাস ব্যাকগ্রাউন্ড কিউ, সিকিউর এনক্রিপশন এবং মাল্টি-টেন্যান্সি কমপ্লায়েন্স দিয়ে এটিকে প্রোডাকশন-রেডি করেছে।

অতএব, **উভয় প্ল্যানের এই সমন্বিত বাস্তবায়নই (Unified Implementation) আমাদের MACCPRO প্রজেক্টের জন্য নিখুঁত এবং সর্বোত্তম।**
