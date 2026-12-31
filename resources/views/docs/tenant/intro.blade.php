@if($fullCatalog ?? false)
<div class="doc-callout doc-callout-info not-prose">
    <p class="doc-callout-title"><i class="fa-solid fa-book-open"></i> Super Admin — full tenant catalog</p>
    <p class="text-sm text-slate-600 mb-0">This guide documents <strong>every tenant module</strong> in the platform. Tenant users see only sections their plan and role allow at <code>/documentation</code> on their store domain.</p>
</div>
@else
<div class="doc-callout doc-callout-tip not-prose">
    <p class="doc-callout-title"><i class="fa-solid fa-lightbulb"></i> First-time setup order</p>
    <p class="text-sm text-slate-600 mb-0">1) Settings → store profile &amp; timezone · 2) Warehouses · 3) Categories &amp; products · 4) Customers/suppliers · 5) Open cash register · 6) POS or sales orders. Default Manager PIN is <strong>1234</strong> — change it immediately under Settings → Manager PIN.</p>
</div>
@endif
