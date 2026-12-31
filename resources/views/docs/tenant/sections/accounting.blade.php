<h2 id="accounting">Accounting (general ledger)</h2>
<p>Requires <strong>Accounting</strong> module and <code>accounting.view</code> / <code>accounting.post</code> permissions. For expenses and income without full GL, see <a href="#accounts">Expenses &amp; income</a>.</p>

<h3>Chart of accounts</h3>
<ul>
    <li><strong>Account groups</strong> — <code>/account-groups</code> — Assets, Liabilities, Equity, Income, Expenses hierarchy.</li>
    <li><strong>Ledger accounts</strong> — <code>/ledger-accounts</code> — individual GL accounts with codes.</li>
    <li><strong>Sub-ledgers</strong> — <code>/sub-ledgers</code> — linked to customers, suppliers, employees for AR/AP detail.</li>
</ul>

<h3>Vouchers — <code>/vouchers</code></h3>
<p>Double-entry journal entries. Types: <strong>payment</strong>, <strong>receipt</strong>, <strong>journal</strong>, <strong>contra</strong>.</p>
<ol class="doc-steps">
    <li>Create voucher in <strong>draft</strong> — debit and credit lines must balance.</li>
    <li>Review totals and linked accounts.</li>
    <li><strong>Post</strong> (<code>accounting.post</code>) — writes to ledger; irreversible without reversal voucher.</li>
    <li><strong>Cancel</strong> — discard draft vouchers.</li>
</ol>

<h3>Accounting reports — <code>/accounting/reports/*</code></h3>
<table>
    <thead><tr><th>Report</th><th>Path</th><th>Purpose</th></tr></thead>
    <tbody>
        <tr><td>Ledger statement</td><td><code>/accounting/reports/ledger-statement</code></td><td>Account activity for date range</td></tr>
        <tr><td>Trial balance</td><td><code>/accounting/reports/trial-balance</code></td><td>Verify debits = credits</td></tr>
        <tr><td>Income statement</td><td><code>/accounting/reports/income-statement</code></td><td>Profit &amp; loss (P&amp;L)</td></tr>
        <tr><td>Balance sheet</td><td><code>/accounting/reports/balance-sheet</code></td><td>Assets, liabilities, equity snapshot</td></tr>
        <tr><td>Cash flow</td><td><code>/accounting/reports/cash-flow</code></td><td>Cash movement analysis</td></tr>
        <tr><td>Outstanding</td><td><code>/accounting/reports/outstanding</code></td><td>Receivables and payables</td></tr>
    </tbody>
</table>

<h3>Accounting years — <code>/accounting/years</code></h3>
<p>Create fiscal years, set the current year, and lock closed years to prevent backdated postings.</p>

<h3>External sync</h3>
<p>QuickBooks / Xero OAuth at <code>/settings/accounting-sync</code> — sync chart of accounts and transactions (see <a href="#integrations">Integrations</a>).</p>
