<h2 id="cash-banks">Cash register &amp; banks</h2>
<h3>Cash register — <code>/cash-register</code></h3>
<p>Users with <code>cash-register.open</code> must open a session before most panel routes (middleware redirects to open form).</p>

<h3>Open session</h3>
<table>
    <thead><tr><th>Field</th><th>Explanation</th></tr></thead>
    <tbody>
        <tr><td><strong>Warehouse</strong></td><td>Which outlet this session belongs to</td></tr>
        <tr><td><strong>Opening cash</strong></td><td>Physical cash count in drawer at start</td></tr>
        <tr><td><strong>Notes</strong></td><td>Optional shift notes</td></tr>
    </tbody>
</table>

<h3>Close session</h3>
<table>
    <thead><tr><th>Field</th><th>Explanation</th></tr></thead>
    <tbody>
        <tr><td><strong>Actual cash</strong></td><td>Physical count at close</td></tr>
        <tr><td><strong>Expected cash</strong></td><td>System calculated (opening + cash sales − cash payouts)</td></tr>
        <tr><td><strong>Difference</strong></td><td>Over/short report</td></tr>
    </tbody>
</table>

<p><strong>Session cutoff:</strong> Setting <code>cash_session_default_closing_time</code> (default 12:00) — sessions opened after cutoff stay valid until next day's cutoff. Stale sessions force redirect to close.</p>

<h3>Banks — <code>/banks</code></h3>
<p>Manage bank/mobile wallet accounts used in POS and order payments. May not appear in sidebar — use direct URL.</p>
<table>
    <thead><tr><th>Operation</th><th>Purpose</th></tr></thead>
    <tbody>
        <tr><td><strong>CRUD banks</strong></td><td>Name, code, branch, account holder, account number, opening balance</td></tr>
        <tr><td><strong>Fund transfer</strong></td><td>Move money between two bank accounts</td></tr>
        <tr><td><strong>Cash deposit</strong></td><td>Deposit physical cash into a bank account</td></tr>
        <tr><td><strong>Cash withdrawal</strong></td><td>Withdraw from bank to physical cash</td></tr>
        <tr><td><strong>Add cash</strong></td><td>Increase physical store cash (not from sales)</td></tr>
        <tr><td><strong>Remove cash</strong></td><td>Decrease physical store cash (expense, bank deposit, etc.)</td></tr>
    </tbody>
</table>
<p>Active banks appear as payment rows in POS. Available balance is shown when paying suppliers or POs — insufficient balance blocks payment.</p>
