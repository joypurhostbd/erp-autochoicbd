@php
    $brandColor = $brandColor ?? config('app.brand_primary_color', '#f97316');
@endphp
<style>
    :root {
        --brand: {{ $brandColor }};
        --brand-soft: color-mix(in srgb, {{ $brandColor }} 12%, white);
    }
    html { scroll-behavior: smooth; }
    .doc-surface {
        font-family: 'Inter', system-ui, sans-serif;
        -webkit-font-smoothing: antialiased;
    }
    .text-brand { color: var(--brand); }
    .border-brand\/30 { border-color: color-mix(in srgb, var(--brand) 30%, transparent); }
    .shadow-soft { box-shadow: 0 4px 24px -4px rgba(15, 23, 42, 0.08); }
    #reading-progress {
        transform-origin: left;
        transform: scaleX(0);
        background: linear-gradient(90deg, var(--brand), color-mix(in srgb, var(--brand) 70%, #6366f1));
    }
    .doc-panel-embedded {
        background: linear-gradient(180deg, #f8fafc 0%, #f1f5f9 100%);
        min-height: calc(100vh - 4rem);
    }
    .doc-panel-embedded #reading-progress {
        position: fixed;
        top: 4rem;
        left: 0;
        right: 0;
        z-index: 35;
        height: 3px;
    }
    @media (min-width: 1024px) {
        .doc-panel-embedded #reading-progress {
            left: 16rem;
        }
    }
    .doc-panel-nav {
        position: sticky;
        top: 4rem;
        z-index: 25;
        background: rgba(255, 255, 255, 0.92);
        backdrop-filter: blur(10px);
        border-bottom: 1px solid #e2e8f0;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    }
    .doc-panel-breadcrumb {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.8125rem;
        color: #64748b;
        margin-bottom: 0.75rem;
    }
    .doc-panel-breadcrumb a {
        color: #475569;
        font-weight: 500;
        transition: color 0.15s ease;
    }
    .doc-panel-breadcrumb a:hover {
        color: var(--brand);
    }
    .doc-panel-breadcrumb .sep {
        color: #cbd5e1;
        font-size: 0.625rem;
    }
    .doc-panel-breadcrumb .current {
        color: #0f172a;
        font-weight: 600;
    }
    .doc-panel-embedded .doc-hero {
        border-bottom: none;
        margin-bottom: 0;
    }
    .doc-panel-hero-inner {
        border-radius: 1.25rem;
        border: 1px solid #e2e8f0;
        box-shadow: 0 4px 24px -4px rgba(15, 23, 42, 0.08);
        overflow: hidden;
    }
    .doc-panel-embedded .doc-sidebar-sticky {
        top: 8.5rem;
    }
    .doc-meta-card {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.625rem 1rem;
        border-radius: 0.875rem;
        border: 1px solid #e2e8f0;
        background: #fff;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        font-size: 0.875rem;
    }
    .doc-meta-card strong {
        color: #0f172a;
        font-weight: 600;
    }
    .doc-meta-card span {
        color: #64748b;
    }
    .doc-panel-footer {
        background: linear-gradient(180deg, #fff 0%, #f8fafc 100%);
    }
    .doc-panel-embedded .doc-content > *:first-child {
        margin-top: 0;
    }
    .doc-panel-embedded .doc-content h2:first-of-type {
        margin-top: 0;
    }
    .doc-panel-embedded .doc-hero .flex.flex-wrap.gap-3 > div {
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    }
    .doc-hero {
        background:
            radial-gradient(circle at 20% 20%, color-mix(in srgb, var(--brand) 18%, transparent), transparent 45%),
            radial-gradient(circle at 80% 0%, rgba(99, 102, 241, 0.12), transparent 40%),
            linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
    }
    .doc-nav-pill {
        transition: all 0.2s ease;
    }
    .doc-nav-pill:hover {
        transform: translateY(-1px);
    }
    .doc-nav-pill.is-active {
        background: var(--brand-soft);
        border-color: color-mix(in srgb, var(--brand) 35%, transparent);
        color: color-mix(in srgb, var(--brand) 75%, black);
        box-shadow: 0 4px 14px -6px color-mix(in srgb, var(--brand) 40%, transparent);
    }
    .doc-header-nav {
        -webkit-overflow-scrolling: touch;
        scrollbar-width: thin;
        scrollbar-color: #cbd5e1 transparent;
    }
    .doc-header-nav::-webkit-scrollbar {
        height: 4px;
    }
    .doc-header-nav::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 9999px;
    }
    .doc-toc-link {
        display: flex;
        align-items: center;
        gap: 0.625rem;
        padding: 0.5rem 0.75rem;
        border-radius: 0.625rem;
        color: #64748b;
        font-size: 0.875rem;
        font-weight: 500;
        line-height: 1.35;
        transition: all 0.15s ease;
        border-left: 2px solid transparent;
    }
    .doc-toc-link:hover {
        color: #0f172a;
        background: #f8fafc;
    }
    .doc-toc-link.is-active {
        color: color-mix(in srgb, var(--brand) 80%, black);
        background: var(--brand-soft);
        border-left-color: var(--brand);
        font-weight: 600;
    }
    .doc-toc-link .toc-dot {
        width: 6px;
        height: 6px;
        border-radius: 9999px;
        background: #cbd5e1;
        flex-shrink: 0;
    }
    .doc-toc-link.is-active .toc-dot {
        background: var(--brand);
    }
    .doc-content h2 {
        scroll-margin-top: 7rem;
        margin-top: 2.75rem;
        margin-bottom: 1rem;
        padding-bottom: 0.75rem;
        border-bottom: 1px solid #e2e8f0;
        font-size: 1.5rem;
        font-weight: 700;
        color: #0f172a;
        letter-spacing: -0.02em;
        display: flex;
        align-items: center;
        gap: 0.625rem;
    }
    .doc-panel-embedded .doc-content h2,
    .doc-panel-embedded .doc-content h3 {
        scroll-margin-top: 5.5rem;
    }
    .doc-content h2::before {
        content: '';
        width: 4px;
        height: 1.25rem;
        border-radius: 9999px;
        background: var(--brand);
        flex-shrink: 0;
    }
    .doc-content h3 {
        scroll-margin-top: 7rem;
        margin-top: 1.75rem;
        margin-bottom: 0.75rem;
        font-size: 1.125rem;
        font-weight: 600;
        color: #1e293b;
    }
    .doc-content p {
        margin-top: 0.875rem;
        line-height: 1.75;
        color: #475569;
    }
    .doc-content ul, .doc-content ol {
        margin-top: 0.875rem;
        padding-left: 1.35rem;
    }
    .doc-content ul { list-style: disc; }
    .doc-content ol { list-style: decimal; }
    .doc-content li {
        margin-top: 0.45rem;
        line-height: 1.65;
        color: #475569;
    }
    .doc-content li::marker { color: #94a3b8; }
    .doc-content strong { color: #0f172a; font-weight: 600; }
    .doc-content code:not(pre code) {
        font-size: 0.8125rem;
        font-weight: 500;
        padding: 0.15rem 0.45rem;
        border-radius: 0.375rem;
        background: #f1f5f9;
        color: #be185d;
        border: 1px solid #e2e8f0;
    }
    .doc-content pre {
        position: relative;
        margin-top: 1rem;
        overflow: hidden;
        border-radius: 0.875rem;
        border: 1px solid #1e293b;
        background: #0f172a;
        box-shadow: 0 10px 30px -12px rgba(15, 23, 42, 0.45);
    }
    .doc-content pre code {
        display: block;
        overflow-x: auto;
        padding: 1rem 1.125rem;
        font-size: 0.8125rem;
        line-height: 1.65;
        color: #e2e8f0;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    }
    .code-copy-btn {
        position: absolute;
        top: 0.625rem;
        right: 0.625rem;
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        padding: 0.35rem 0.65rem;
        border-radius: 0.5rem;
        font-size: 0.75rem;
        font-weight: 600;
        color: #cbd5e1;
        background: rgba(255, 255, 255, 0.08);
        border: 1px solid rgba(255, 255, 255, 0.12);
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .code-copy-btn:hover {
        color: #fff;
        background: rgba(255, 255, 255, 0.14);
    }
    .doc-content table {
        width: 100%;
        margin-top: 1rem;
        border-collapse: separate;
        border-spacing: 0;
        font-size: 0.875rem;
        border: 1px solid #e2e8f0;
        border-radius: 0.875rem;
        overflow: hidden;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    }
    .doc-content thead { background: #f8fafc; }
    .doc-content th {
        padding: 0.75rem 1rem;
        text-align: left;
        font-weight: 600;
        color: #334155;
        border-bottom: 1px solid #e2e8f0;
    }
    .doc-content td {
        padding: 0.75rem 1rem;
        color: #475569;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: top;
    }
    .doc-content tbody tr:last-child td { border-bottom: none; }
    .doc-content tbody tr:hover { background: #fafafa; }
    .doc-callout {
        margin-top: 1rem;
        padding: 1rem 1.125rem;
        border-radius: 0.875rem;
        border: 1px solid #e2e8f0;
        background: linear-gradient(135deg, #fff 0%, #f8fafc 100%);
    }
    .doc-callout-tip {
        border-color: color-mix(in srgb, var(--brand) 25%, #e2e8f0);
        background: linear-gradient(135deg, #fff 0%, var(--brand-soft) 100%);
    }
    .doc-callout-info {
        border-color: #bfdbfe;
        background: linear-gradient(135deg, #fff 0%, #eff6ff 100%);
    }
    .doc-callout-warning {
        border-color: #fcd34d;
        background: linear-gradient(135deg, #fff 0%, #fffbeb 100%);
    }
    .doc-callout-danger {
        border-color: #fca5a5;
        background: linear-gradient(135deg, #fff 0%, #fef2f2 100%);
    }
    .doc-callout p:last-child { margin-bottom: 0; }
    .doc-callout-title {
        font-size: 0.875rem;
        font-weight: 700;
        color: #0f172a;
        margin: 0 0 0.35rem;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }
    .doc-steps {
        counter-reset: docstep;
        list-style: none;
        padding-left: 0;
        margin-top: 1rem;
    }
    .doc-steps > li {
        counter-increment: docstep;
        position: relative;
        padding-left: 2.75rem;
        margin-top: 1rem;
        padding-bottom: 1rem;
        border-bottom: 1px dashed #e2e8f0;
    }
    .doc-steps > li:last-child { border-bottom: none; padding-bottom: 0; }
    .doc-steps > li::before {
        content: counter(docstep);
        position: absolute;
        left: 0;
        top: 0.1rem;
        width: 1.75rem;
        height: 1.75rem;
        border-radius: 9999px;
        background: var(--brand-soft);
        color: color-mix(in srgb, var(--brand) 80%, black);
        font-size: 0.75rem;
        font-weight: 700;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .doc-checklist { list-style: none; padding-left: 0; }
    .doc-checklist li {
        position: relative;
        padding-left: 1.5rem;
    }
    .doc-checklist li::before {
        content: '✓';
        position: absolute;
        left: 0;
        color: #16a34a;
        font-weight: 700;
    }
    .doc-content dl {
        margin-top: 1rem;
        display: grid;
        gap: 0.75rem;
    }
    .doc-content dt {
        font-weight: 600;
        color: #0f172a;
        font-size: 0.875rem;
    }
    .doc-content dd {
        margin-left: 0;
        color: #475569;
        font-size: 0.875rem;
        line-height: 1.65;
        padding-left: 0.75rem;
        border-left: 2px solid #e2e8f0;
    }
    @media (max-width: 1023px) {
        .doc-sidebar-panel {
            transform: translateX(-110%);
            transition: transform 0.25s ease;
        }
        .doc-sidebar-panel.is-open {
            transform: translateX(0);
        }
    }
</style>
