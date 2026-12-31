<h2 id="emi">EMI &amp; installments</h2>
<p><strong>URL:</strong> <code>/emi</code> — requires <code>sales-orders.view</code>.</p>

<h3>Overview</h3>
<p>EMI (Equated Monthly Installment) lets customers pay for sales over time. EMI plans define duration, interest rate, and down-payment rules. EMI sales are created from POS or sales orders with payment type <strong>EMI</strong>.</p>

<h3>EMI plans</h3>
<table>
    <thead><tr><th>Setting</th><th>Purpose</th></tr></thead>
    <tbody>
        <tr><td><strong>Plan name</strong></td><td>Display label (e.g. 6 months 0%)</td></tr>
        <tr><td><strong>Duration (months)</strong></td><td>Number of installments</td></tr>
        <tr><td><strong>Interest rate</strong></td><td>Annual or flat rate applied to principal</td></tr>
        <tr><td><strong>Minimum down payment</strong></td><td>Required upfront percentage or amount</td></tr>
        <tr><td><strong>Bank / financier</strong></td><td>Linked bank account for installment receipts</td></tr>
    </tbody>
</table>

<h3>Workflow</h3>
<ol class="doc-steps">
    <li>Create EMI plan under <code>/emi</code> (or settings if centralized).</li>
    <li>At POS or sales order, select payment type <strong>EMI</strong>, choose plan, enter down payment.</li>
    <li>System generates installment schedule with due dates.</li>
    <li>Collect installments at <code>/emi</code> — mark paid, partial pay, or overdue handling.</li>
    <li>View portfolio: active, overdue, and completed EMI contracts.</li>
</ol>

<h3>Reports</h3>
<p>EMI reports show outstanding installments, overdue amounts, interest earned, and profit on financed sales.</p>
