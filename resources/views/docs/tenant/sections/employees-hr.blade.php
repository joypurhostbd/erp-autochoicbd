<h2 id="employees-hr">Employees &amp; HR</h2>
<p>Requires <strong>Employees</strong> sub-module under Master Data. Managers need <code>employees.manage</code>; staff may use shifts/attendance with lighter permissions.</p>

<h3>Employees — <code>/employees</code></h3>
<table>
    <thead><tr><th>Feature</th><th>Details</th></tr></thead>
    <tbody>
        <tr><td><strong>Staff records</strong></td><td>Name, contact, department, salary, photo, hire date</td></tr>
        <tr><td><strong>User linking</strong></td><td>Link employee to a login account for panel access</td></tr>
        <tr><td><strong>Customer assignment</strong></td><td>Assign customers to employees for commission tracking</td></tr>
        <tr><td><strong>Activity log</strong></td><td><code>/employees/{id}/activity</code> — audit trail per employee</td></tr>
    </tbody>
</table>

<h3>Shifts — <code>/shifts</code></h3>
<p>Requires <code>shifts.view</code>. Record work shifts with start/end time, warehouse, and notes. Used for operational tracking and cash register accountability.</p>
<ol class="doc-steps">
    <li>Start shift — select warehouse, optional opening notes.</li>
    <li>End shift — close with closing notes; links to cash session when applicable.</li>
    <li>Managers review shift history for staff accountability.</li>
</ol>

<h3>Attendance — <code>/attendance</code></h3>
<ul>
    <li><strong>Clock in/out</strong> — staff self-service time tracking.</li>
    <li><strong>Manager view</strong> — <code>/attendance</code> with <code>employees.manage</code> edits records.</li>
    <li><strong>Clock-only mode</strong> — users without view permission may access <code>/attendance/clock</code> only.</li>
</ul>

<h3>Users &amp; roles</h3>
<p>Staff panel access is managed at <code>/users</code> and <code>/roles</code>. Assign roles (Administrator, Manager, Cashier) to control permissions. See <a href="#access">Access &amp; roles</a> for permission reference.</p>
