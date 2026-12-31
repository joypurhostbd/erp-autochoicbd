<style>
    .panel-doc-layout {
        display: grid;
        grid-template-columns: 1fr;
        gap: 1.5rem;
        align-items: start;
    }
    @media (min-width: 1024px) {
        .panel-doc-layout {
            grid-template-columns: 16rem minmax(0, 1fr);
        }
    }
    .panel-doc-nav {
        position: sticky;
        top: 5rem;
        max-height: calc(100vh - 6rem);
        overflow-y: auto;
        scrollbar-width: thin;
        scrollbar-color: #cbd5e1 transparent;
    }
    .panel-doc-nav a {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.5rem 0.75rem;
        border-radius: 0.5rem;
        font-size: 0.875rem;
        line-height: 1.35;
        color: #475569;
        border-left: 3px solid transparent;
        transition: background 0.15s ease, color 0.15s ease, border-color 0.15s ease;
    }
    .panel-doc-nav a:hover { background: #fff7ed; color: #c2410c; }
    .panel-doc-nav a.is-active {
        background: #ffedd5;
        color: #c2410c;
        border-left-color: #f97316;
        font-weight: 600;
    }
    .panel-doc-nav-mobile,
    .panel-doc-guide-nav {
        display: flex;
        gap: 0.5rem;
        overflow-x: auto;
        padding-bottom: 0.25rem;
        margin-bottom: 1rem;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: thin;
    }
    @media (min-width: 1024px) {
        .panel-doc-nav-mobile { display: none; }
    }
    .panel-doc-nav-mobile a,
    .panel-doc-guide-nav a {
        flex-shrink: 0;
        display: inline-flex;
        align-items: center;
        gap: 0.375rem;
        padding: 0.375rem 0.75rem;
        border-radius: 9999px;
        font-size: 0.75rem;
        font-weight: 600;
        color: #475569;
        background: #fff;
        border: 1px solid #e2e8f0;
        white-space: nowrap;
        text-decoration: none;
        transition: background 0.15s ease, color 0.15s ease, border-color 0.15s ease;
    }
    .panel-doc-nav-mobile a:hover,
    .panel-doc-guide-nav a:hover {
        background: #fff7ed;
        color: #c2410c;
        border-color: #fdba74;
    }
    .panel-doc-nav-mobile a.is-active,
    .panel-doc-guide-nav a.is-active {
        background: #ffedd5;
        border-color: #fdba74;
        color: #c2410c;
    }
    @media (min-width: 1024px) {
        .panel-doc-nav-desktop { display: block; }
    }
    @media (max-width: 1023px) {
        .panel-doc-nav-desktop { display: none; }
    }
    .panel-doc-content {
        min-width: 0;
        overflow-wrap: break-word;
    }
    .panel-doc-content > *:first-child {
        margin-top: 0;
    }
    .panel-doc-content h2 {
        scroll-margin-top: 6rem;
        font-size: 1.5rem;
        font-weight: 700;
        color: #0f172a;
        margin-top: 2.5rem;
        margin-bottom: 1rem;
        padding-bottom: 0.5rem;
        border-bottom: 1px solid #e2e8f0;
    }
    .panel-doc-content h2:first-of-type {
        margin-top: 0;
    }
    .panel-doc-content h3 {
        font-size: 1.125rem;
        font-weight: 600;
        color: #1e293b;
        margin-top: 1.5rem;
        margin-bottom: 0.75rem;
    }
    .panel-doc-content p {
        margin-top: 0.75rem;
        color: #475569;
        line-height: 1.7;
    }
    .panel-doc-content ul,
    .panel-doc-content ol {
        margin-top: 0.75rem;
        padding-left: 1.35rem;
    }
    .panel-doc-content ul { list-style: disc; }
    .panel-doc-content ol:not(.doc-steps) { list-style: decimal; }
    .panel-doc-content li {
        margin-top: 0.35rem;
        color: #475569;
        line-height: 1.7;
    }
    .panel-doc-content table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.875rem;
        margin: 1rem 0 1.5rem;
        display: block;
        overflow-x: auto;
    }
    .panel-doc-content th,
    .panel-doc-content td {
        border: 1px solid #e2e8f0;
        padding: 0.625rem 0.75rem;
        text-align: left;
        vertical-align: top;
    }
    .panel-doc-content th {
        background: #f8fafc;
        font-weight: 600;
        color: #334155;
    }
    .panel-doc-content code:not(pre code) {
        background: #f1f5f9;
        padding: 0.125rem 0.375rem;
        border-radius: 0.25rem;
        font-size: 0.8125rem;
        color: #be185d;
        border: 1px solid #e2e8f0;
    }
    .panel-doc-content pre {
        margin-top: 1rem;
        overflow-x: auto;
        border-radius: 0.75rem;
        background: #0f172a;
        padding: 1rem;
    }
    .panel-doc-content pre code {
        background: transparent;
        padding: 0;
        border: none;
        color: #e2e8f0;
        font-size: 0.8125rem;
        line-height: 1.65;
    }
    .panel-doc-content .doc-callout {
        border-radius: 0.75rem;
        border: 1px solid #e2e8f0;
        padding: 1rem 1.25rem;
        margin: 1.25rem 0;
        background: #fff;
    }
    .panel-doc-content .doc-callout-tip { border-color: #fed7aa; background: #fff7ed; }
    .panel-doc-content .doc-callout-info { border-color: #bfdbfe; background: #eff6ff; }
    .panel-doc-content .doc-callout-warning { border-color: #fcd34d; background: #fffbeb; }
    .panel-doc-content .doc-callout-danger { border-color: #fca5a5; background: #fef2f2; }
    .panel-doc-content .doc-callout-title {
        font-weight: 600;
        color: #0f172a;
        margin-bottom: 0.5rem;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }
    .panel-doc-content .doc-callout p:last-child { margin-bottom: 0; }
    .panel-doc-content ol.doc-steps {
        list-style: none;
        padding-left: 0;
        counter-reset: panel-doc-step;
    }
    .panel-doc-content ol.doc-steps > li {
        counter-increment: panel-doc-step;
        position: relative;
        padding-left: 2.5rem;
        margin-top: 1rem;
        padding-bottom: 0.75rem;
        border-bottom: 1px dashed #e2e8f0;
    }
    .panel-doc-content ol.doc-steps > li:last-child {
        border-bottom: none;
        padding-bottom: 0;
    }
    .panel-doc-content ol.doc-steps > li::before {
        content: counter(panel-doc-step);
        position: absolute;
        left: 0;
        top: 0.1rem;
        width: 1.625rem;
        height: 1.625rem;
        border-radius: 9999px;
        background: #ffedd5;
        color: #c2410c;
        font-size: 0.75rem;
        font-weight: 700;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .panel-doc-content dl {
        margin-top: 1rem;
    }
    .panel-doc-content dl dt {
        font-weight: 600;
        color: #334155;
        margin-top: 0.75rem;
    }
    .panel-doc-content dl dd {
        margin-left: 0;
        color: #475569;
        margin-bottom: 0.5rem;
        padding-left: 0.75rem;
        border-left: 2px solid #e2e8f0;
    }
    .panel-doc-content strong { color: #0f172a; font-weight: 600; }
    .panel-doc-meta-chip {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.5rem 0.875rem;
        border-radius: 0.625rem;
        border: 1px solid #e2e8f0;
        background: #fff;
        font-size: 0.875rem;
        color: #475569;
    }
    .panel-doc-meta-chip strong { color: #0f172a; }
</style>
