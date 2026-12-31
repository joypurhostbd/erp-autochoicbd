<h2 id="commissions">Commissions</h2>
<p>Sales commission tracking for employees. Requires Marketing module and <code>employees.manage</code> or sales permissions.</p>

<h3>Commission settings — <code>/marketing/commission-settings</code></h3>
<ul>
    <li><strong>Default rate</strong> — percentage of net sale attributed to assigned employee.</li>
    <li><strong>Per-product overrides</strong> — higher/lower rates for specific products.</li>
    <li><strong>Assignment</strong> — link customers to employees; sales to assigned customers generate commission.</li>
</ul>

<h3>Commission ledger — <code>/commissions</code></h3>
<table>
    <thead><tr><th>Action</th><th>Description</th></tr></thead>
    <tbody>
        <tr><td><strong>View earned</strong></td><td>List pending and paid commission entries by employee</td></tr>
        <tr><td><strong>Mark paid</strong></td><td>Single or bulk payout — records payment date</td></tr>
        <tr><td><strong>Filter</strong></td><td>By employee, date range, status (pending/paid)</td></tr>
        <tr><td><strong>Export</strong></td><td>Payroll handoff reports</td></tr>
    </tbody>
</table>

<h3>How commissions are calculated</h3>
<ol class="doc-steps">
    <li>Customer is assigned to an employee (or sale tagged with salesperson).</li>
    <li>On completed sale, commission = net line total × rate (product override or default).</li>
    <li>Entry appears in commission ledger as <strong>pending</strong>.</li>
    <li>Manager marks <strong>paid</strong> when payroll is processed.</li>
</ol>
