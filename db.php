<?php
ob_start();
session_start();

mysqli_report(MYSQLI_REPORT_OFF);

$conn = @new mysqli("localhost", "root", "", "ewu_lostfound_db");

if ($conn->connect_error) {
    error_log("DB Connection failed: " . $conn->connect_error);
    die("Database connection failed. Please make sure MySQL is running in XAMPP and try again.");
}
$conn->set_charset("utf8mb4");

function renderStyles() {
?>
<style>
:root {
    --bg: #f1f5f9;
    --surface: #ffffff;
    --text: #1e293b;
    --muted: #64748b;
    --border: #e2e8f0;
    --primary: #2563eb;
    --primary-dark: #1d4ed8;
    --success: #16a34a;
    --success-dark: #15803d;
    --danger: #dc2626;
    --danger-dark: #b91c1c;
    --navy: #0f172a;
    --radius: 10px;
    --shadow: 0 1px 3px rgba(15,23,42,0.08), 0 4px 12px rgba(15,23,42,0.04);
    color-scheme: light;
}
* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
    font-family: 'Segoe UI', system-ui, -apple-system, Roboto, Arial, sans-serif;
}
body {
    background: linear-gradient(180deg, #e2e8f0 0%, var(--bg) 220px);
    background-attachment: fixed;
    color: var(--text);
    padding-bottom: 48px;
    line-height: 1.5;
}
a { color: var(--primary); }

.navbar {
    background: linear-gradient(90deg, #0f172a, #1e293b);
    color: #ffffff;
    padding: 14px 28px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
    position: sticky;
    top: 0;
    z-index: 50;
    box-shadow: 0 2px 10px rgba(0,0,0,0.25);
}
.navbar h2 { font-size: 18px; font-weight: 600; letter-spacing: 0.2px; }
.nav-links { display: flex; flex-wrap: wrap; gap: 8px; }
.nav-links a {
    color: #e2e8f0;
    text-decoration: none;
    padding: 8px 14px;
    border-radius: 999px;
    background: rgba(255,255,255,0.08);
    font-size: 13.5px;
    transition: background 0.2s, transform 0.15s;
}
.nav-links a:hover { background: rgba(255,255,255,0.18); transform: translateY(-1px); }
.nav-links a.active { background: var(--primary); color: #fff; font-weight: 600; }
.nav-links a.logout { background: var(--danger); color: #fff; }
.nav-links a.logout:hover { background: var(--danger-dark); }

.container { max-width: 1220px; margin: 26px auto; padding: 0 16px; }
.box {
    background: var(--surface);
    padding: 24px;
    border-radius: var(--radius);
    box-shadow: var(--shadow);
    border: 1px solid var(--border);
    margin-bottom: 24px;
    overflow-x: auto;
}
.box h3 {
    margin-bottom: 18px;
    color: var(--navy);
    border-bottom: 2px solid var(--border);
    padding-bottom: 12px;
    font-size: 17px;
    font-weight: 600;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
    gap: 16px;
}
label {
    display: block;
    font-weight: 600;
    margin-bottom: 6px;
    font-size: 13.5px;
    color: #334155;
}
input, select, textarea {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    font-size: 14px;
    background: #fff;
    color: var(--text);
    transition: border-color 0.2s, box-shadow 0.2s;
}
input:focus, select:focus, textarea:focus {
    outline: none;
    border-color: var(--primary);
    box-shadow: 0 0 0 3px rgba(37,99,235,0.18);
}
input::placeholder, textarea::placeholder { color: #94a3b8; }
textarea { resize: vertical; }

button, .btn {
    background: var(--primary);
    color: #ffffff;
    border: none;
    padding: 9px 16px;
    border-radius: 8px;
    cursor: pointer;
    font-size: 13px;
    font-weight: 600;
    text-decoration: none;
    display: inline-block;
    line-height: 1.2;
    transition: background 0.2s, transform 0.1s, box-shadow 0.2s;
}
button:hover, .btn:hover { background: var(--primary-dark); box-shadow: 0 2px 8px rgba(37,99,235,0.3); }
button:active, .btn:active { transform: scale(0.97); }
.btn-grant { background: var(--success); }
.btn-grant:hover { background: var(--success-dark); box-shadow: 0 2px 8px rgba(22,163,74,0.3); }
.btn-danger { background: var(--danger); }
.btn-danger:hover { background: var(--danger-dark); box-shadow: 0 2px 8px rgba(220,38,38,0.3); }

table { width: 100%; border-collapse: collapse; margin-top: 8px; }
th, td {
    padding: 12px 12px;
    border-bottom: 1px solid var(--border);
    text-align: left;
    font-size: 13.5px;
    vertical-align: top;
}
th {
    background: #f8fafc;
    color: #475569;
    font-weight: 700;
    font-size: 12.5px;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    border-bottom: 2px solid var(--border);
}
table tr:hover td { background: #f8fafc; }

.alert {
    padding: 13px 16px;
    background: #dcfce7;
    color: #166534;
    border: 1px solid #bbf7d0;
    border-left: 5px solid var(--success);
    border-radius: 8px;
    margin-bottom: 18px;
    font-weight: 600;
}
.alert-err {
    background: #fee2e2;
    color: #991b1b;
    border: 1px solid #fecaca;
    border-left: 5px solid var(--danger);
}

.badge {
    display: inline-block;
    padding: 4px 11px;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 700;
}
.badge-Pending   { background: #fef3c7; color: #92400e; }
.badge-In_Office { background: #dbeafe; color: #1e40af; }
.badge-Granted   { background: #dcfce7; color: #166534; }

.desc-found {
    background: #fef9c3;
    border-left: 4px solid #eab308;
    padding: 9px 11px;
    border-radius: 6px;
    font-size: 13px;
}
.desc-lost {
    background: #e0f2fe;
    border-left: 4px solid #0284c7;
    padding: 9px 11px;
    border-radius: 6px;
    font-size: 13px;
    margin-top: 6px;
}
.match-card {
    background: #f8fafc;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    padding: 12px;
    margin-bottom: 10px;
    transition: box-shadow 0.2s;
}
.match-card:hover { box-shadow: 0 2px 10px rgba(15,23,42,0.1); }
.action-row {
    display: flex;
    gap: 8px;
    align-items: center;
    flex-wrap: wrap;
    margin-top: 10px;
}

@media (max-width: 700px) {
    .navbar { padding: 12px 14px; }
    .box { padding: 16px; }
    th, td { padding: 9px 8px; font-size: 12.5px; }
}
</style>
<?php
}
?>