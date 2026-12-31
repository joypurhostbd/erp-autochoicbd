<h2 id="accounts">Expenses &amp; income</h2>
<p>Requires <strong>Accounts</strong> parent module (expenses, income, capital sub-modules).</p>

<h3>Expenses — <code>/expenses</code></h3>
<table>
    <thead><tr><th>Field</th><th>Purpose</th></tr></thead>
    <tbody>
        <tr><td><strong>Date</strong></td><td>When expense occurred</td></tr>
        <tr><td><strong>Category</strong></td><td>From <code>/expense-categories</code></td></tr>
        <tr><td><strong>Amount</strong></td><td>Expense value</td></tr>
        <tr><td><strong>Payment method</strong></td><td>Cash, bank, etc.</td></tr>
        <tr><td><strong>Reference / notes</strong></td><td>Invoice #, description</td></tr>
        <tr><td><strong>Attachment</strong></td><td>Receipt image or PDF</td></tr>
    </tbody>
</table>

<h3>Expense categories — <code>/expense-categories</code></h3>
<p>Organize expenses (rent, utilities, salaries, supplies). Used in expense reports and optional accounting sync.</p>

<h3>Income — <code>/income</code></h3>
<p>Revenue and profit dashboard populated from <strong>completed sales orders</strong>.</p>
<ul>
    <li>Shows gross revenue, cost of goods, and net profit by period.</li>
    <li><strong>Manager PIN required</strong> to view monetary amounts (sensitive data).</li>
    <li>Export available after PIN verification.</li>
    <li>Uses post-discount totals — line and order discounts reduce reported revenue correctly.</li>
</ul>

<h3>Capital amounts — <code>/capital-amounts</code></h3>
<p>Track owner investments and capital injections separate from daily revenue. Used for balance sheet equity section when accounting module is active.</p>

<h3>Due transactions — <code>/due-transactions</code></h3>
<p>Consolidated view of customer receivables and supplier payables across sales and purchase orders. Collect customer dues or pay suppliers from linked order screens.</p>
