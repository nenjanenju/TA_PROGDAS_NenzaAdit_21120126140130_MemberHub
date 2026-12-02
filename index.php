
<?php
require_once "config/database.php";

$total_member = $pdo->query("SELECT COUNT(*) FROM members WHERE archived_at IS NULL")->fetchColumn();
$total_transaksi = $pdo->query("SELECT COUNT(*) FROM transactions")->fetchColumn();
$total_poin = $pdo->query("SELECT COALESCE(SUM(points), 0) FROM members WHERE archived_at IS NULL")->fetchColumn();
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>MemberHub | Admin Dashboard</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Segoe UI', Arial, sans-serif;
    background: #f5f7fb;
    color: #1e293b;
}

/* NAVBAR */
.navbar {
    height: 75px;
    background: white;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 6%;
    border-bottom: 1px solid #e8edf4;
}

.brand {
    display: flex;
    align-items: center;
    gap: 12px;
    font-size: 22px;
    font-weight: 750;
    color: #172f50;
}

.logo {
    background: #2457d6;
    color: white;
    width: 40px;
    height: 40px;
    border-radius: 12px;
    display: grid;
    place-items: center;
    font-weight: bold;
}

.admin {
    background: #eef3ff;
    color: #2457d6;
    padding: 9px 16px;
    border-radius: 30px;
    font-size: 13px;
    font-weight: 600;
}

/* MAIN */
.container {
    max-width: 1200px;
    margin: 45px auto;
    padding: 0 25px;
}

.welcome {
    margin-bottom: 35px;
}

.welcome small {
    color: #64748b;
    font-size: 14px;
}

.welcome h1 {
    font-size: 30px;
    margin: 10px 0;
    color: #172f50;
}

.welcome p {
    color: #718096;
    font-size: 15px;
}

/* STATISTICS */
.section-title {
    font-size: 18px;
    margin-bottom: 18px;
}

.stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 22px;
}

.card {
    background: white;
    padding: 25px;
    border-radius: 15px;
    border: 1px solid #edf0f5;
    box-shadow: 0 5px 20px rgba(20, 40, 80, 0.04);
    transition: 0.2s;
}

.card:hover {
    transform: translateY(-4px);
    box-shadow: 0 10px 25px rgba(20, 40, 80, 0.08);
}

.card-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 22px;
}

.card-title {
    color: #64748b;
    font-size: 14px;
    font-weight: 600;
}

.card-icon {
    width: 43px;
    height: 43px;
    border-radius: 12px;
    display: grid;
    place-items: center;
    font-size: 21px;
}

.blue {
    background: #eaf0ff;
}

.green {
    background: #e5f8ef;
}

.orange {
    background: #fff3e5;
}

.number {
    font-size: 32px;
    font-weight: 750;
    color: #172f50;
}

.description {
    margin-top: 8px;
    font-size: 12px;
    color: #94a3b8;
}

/* INFORMATION */
.info {
    margin-top: 30px;
    background: #172f50;
    color: white;
    padding: 27px 30px;
    border-radius: 15px;
}

.info h3 {
    font-size: 17px;
    margin-bottom: 9px;
}

.info p {
    color: #cbd5e1;
    font-size: 14px;
    line-height: 1.7;
}

/* FOOTER */
footer {
    text-align: center;
    padding: 25px;
    color: #94a3b8;
    font-size: 12px;
}

@media (max-width: 750px) {
    .stats {
        grid-template-columns: 1fr;
    }

    .container {
        margin-top: 30px;
    }

    .welcome h1 {
        font-size: 25px;
    }
}

/* ===== MEMBERHUB PREMIUM DASHBOARD ===== */

.dashboard-overview {
    padding: 10px 0 35px;
}

.overview-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    margin: 20px 0 32px;
}

.overview-heading h2 {
    font-size: 30px;
    color: #e8efff;
    margin: 12px 0 8px;
    font-weight: 750;
}

.overview-heading p {
    color: #8fa5c7;
    margin: 0;
}

.eyebrow {
    color: #4b91ff;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 2px;
}

.live-status {
    background: rgba(36, 201, 139, 0.10);
    border: 1px solid rgba(36, 201, 139, 0.25);
    color: #35d6a0;
    border-radius: 30px;
    padding: 11px 16px;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 1px;
    white-space: nowrap;
}

.live-dot {
    display: inline-block;
    width: 7px;
    height: 7px;
    background: #35d6a0;
    border-radius: 50%;
    margin-right: 7px;
    box-shadow: 0 0 10px #35d6a0;
}

.stats {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 20px;
}

.stats .card {
    background: linear-gradient(145deg, #172b49, #102039);
    border: 1px solid #263e60;
    border-radius: 18px;
    padding: 25px;
    min-width: 0;
    box-shadow: 0 12px 30px rgba(0, 0, 0, 0.12);
    transition: 0.25s ease;
}

.stats .card:hover {
    transform: translateY(-5px);
    border-color: #347fff;
    box-shadow: 0 15px 35px rgba(36, 99, 235, 0.15);
}

.stats .card-title {
    color: #91a8ca;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 1px;
}

.stats .number {
    color: #ffffff;
    font-size: 38px;
    font-weight: 800;
    margin: 25px 0 8px;
}

.stats .description {
    color: #91a8ca;
    font-size: 13px;
}

.stats .card-icon {
    border-radius: 12px;
    padding: 12px;
    font-size: 20px;
}

.stats .card-icon.blue {
    background: rgba(56, 119, 255, 0.16);
}

.stats .card-icon.green {
    background: rgba(34, 197, 139, 0.15);
}

.stats .card-icon.orange {
    background: rgba(255, 173, 66, 0.15);
}

.card-bottom {
    border-top: 1px solid #293e5c;
    margin-top: 23px;
    padding-top: 15px;
    color: #5f80ad;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 1px;
}

.system-panel {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 25px;
    margin-top: 25px;
    padding: 30px;
    border-radius: 18px;
    background: linear-gradient(120deg, #17345c, #102039);
    border: 1px solid #294b75;
}

.system-panel h3 {
    color: white;
    font-size: 21px;
    margin: 12px 0;
}

.system-panel p {
    color: #a5b9d7;
    line-height: 1.8;
    max-width: 700px;
    margin: 0;
}

.system-version {
    text-align: right;
    min-width: 90px;
}

.system-version span,
.system-version strong {
    display: block;
}

.system-version span {
    color: #7795bd;
    font-size: 10px;
    letter-spacing: 1px;
}

.system-version strong {
    color: #55a0ff;
    font-size: 23px;
    margin-top: 8px;
}

@media (max-width: 900px) {
    .stats {
        grid-template-columns: 1fr;
    }

    .overview-heading {
        align-items: flex-start;
        flex-direction: column;
    }

    .system-panel {
        align-items: flex-start;
        flex-direction: column;
    }

    .system-version {
        text-align: left;
    }
}

/* ===== FIX FULL DARK DASHBOARD ===== */

body {
    background: #0b1424 !important;
}

main.container {
    background: #0b1424 !important;
    color: #eaf1ff;
    min-height: 100vh;
}

.welcome h1 {
    color: #ffffff !important;
}

.welcome p {
    color: #91a8ca !important;
}

.welcome small {
    color: #4b91ff !important;
}

.dashboard-overview {
    background: transparent !important;
}

.overview-heading h2 {
    color: #ffffff !important;
}

.overview-heading p {
    color: #91a8ca !important;
}

</style>
</head>

<body>

<?php include "config/navigation.php"; ?>

<main class="container">

    <section class="welcome">
        <small>OVERVIEW / DASHBOARD</small>
        <h1>Selamat Datang, Admin!</h1>
        <p>Kelola membership dan loyalty point pelanggan melalui satu tempat.</p>
    </section>

   
<section class="dashboard-overview">
    <div class="overview-heading">
        <div>
            <span class="eyebrow">MEMBERHUB / OVERVIEW</span>
            <h2>Dashboard Overview</h2>
            <p>Pantau performa membership dan aktivitas loyalty point.</p>
        </div>
        <div class="live-status">
            <span class="live-dot"></span> SYSTEM ONLINE
        </div>
    </div>

    <div class="stats">
        <div class="card">
            <div class="card-top">
                <span class="card-title">TOTAL MEMBER</span>
                <div class="card-icon blue">👥</div>
            </div>
            <div class="number"><?php echo $total_member; ?></div>
            <div class="description">Pelanggan terdaftar</div>
            <div class="card-bottom">MEMBERSHIP DATABASE</div>
        </div>

        <div class="card">
            <div class="card-top">
                <span class="card-title">TOTAL TRANSAKSI</span>
                <div class="card-icon green">↗</div>
            </div>
            <div class="number"><?php echo $total_transaksi; ?></div>
            <div class="description">Transaksi tercatat</div>
            <div class="card-bottom">TRANSACTION ACTIVITY</div>
        </div>

        <div class="card">
            <div class="card-top">
                <span class="card-title">TOTAL POIN BEREDAR</span>
                <div class="card-icon orange">★</div>
            </div>
            <div class="number"><?php echo number_format($total_poin); ?></div>
            <div class="description">Akumulasi poin seluruh member</div>
            <div class="card-bottom">LOYALTY POINTS</div>
        </div>
    </div>

    <div class="system-panel">
        <div>
            <span class="eyebrow">PLATFORM INFORMATION</span>
            <h3>MemberHub Control Center</h3>
            <p>
                Kelola data pelanggan, transaksi pembelian,
                perolehan loyalty point, dan penukaran reward
                dalam satu sistem terintegrasi.
            </p>
        </div>
        <div class="system-version">
            <span>VERSION</span>
            <strong>1.0.0</strong>
        </div>
    </div>
</section>
</main>


</main>

<footer>
    © 2026 MemberHub — Membership Management System
</footer>

</body>
</html>
