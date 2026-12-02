
<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    background: #f3f6fc;
    font-family: 'Segoe UI', Arial, sans-serif;
    color: #172f50;
}

/* SIDEBAR */
.sidebar {
    position: fixed;
    top: 0;
    left: 0;
    width: 245px;
    height: 100vh;
    background: #101c32;
    color: white;
    padding: 28px 18px;
    z-index: 1000;
    display: flex;
    flex-direction: column;
}

.sidebar-brand {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 0 10px 35px;
    border-bottom: 1px solid #263650;
}

.brand-icon {
    width: 42px;
    height: 42px;
    background: #2864f0;
    border-radius: 12px;
    display: grid;
    place-items: center;
    font-size: 21px;
    font-weight: 800;
}

.brand-name {
    font-size: 21px;
    font-weight: 750;
    letter-spacing: .3px;
}

.brand-sub {
    font-size: 10px;
    color: #8495b1;
    margin-top: 3px;
    letter-spacing: 1.5px;
}

.menu-label {
    font-size: 10px;
    color: #7385a3;
    font-weight: 700;
    letter-spacing: 1.5px;
    margin: 30px 12px 13px;
}

.menu-link {
    display: flex;
    align-items: center;
    gap: 13px;
    padding: 13px 14px;
    margin-bottom: 7px;
    text-decoration: none;
    color: #a8b7ce;
    border-radius: 10px;
    font-size: 14px;
    font-weight: 600;
    transition: .2s;
}

.menu-link:hover {
    background: #1c2e4d;
    color: white;
}

.menu-link.active {
    background: #2457d6;
    color: white;
    box-shadow: 0 5px 18px #2457d650;
}

.menu-icon {
    width: 23px;
    text-align: center;
    font-size: 17px;
}

.sidebar-bottom {
    margin-top: auto;
    border-top: 1px solid #263650;
    padding: 20px 10px 0;
    color: #8495b1;
    font-size: 11px;
    line-height: 1.8;
}

/* MAIN CONTENT */
.container {
    max-width: none !important;
    margin: 40px 35px 40px 280px !important;
    padding: 0 10px !important;
}

/* NAVBAR LAMA */
.navbar {
    margin-left: 245px;
    padding: 18px 35px !important;
}

/* DASHBOARD HEADER LAMA */
body > header {
    margin-left: 245px;
}

/* RESPONSIVE */
@media(max-width: 750px) {
    .sidebar {
        position: relative;
        width: 100%;
        height: auto;
        padding: 15px;
    }

    .sidebar-brand {
        padding-bottom: 15px;
    }

    .menu-label {
        margin-top: 18px;
    }

    .menu-link {
        display: inline-flex;
        padding: 10px;
        margin: 3px;
        font-size: 12px;
    }

    .sidebar-bottom {
        display: none;
    }

    .container {
        margin: 25px 15px !important;
        padding: 0 !important;
    }

    .navbar,
    body > header {
        margin-left: 0;
    }
}
</style>

<aside class="sidebar">

    <div class="sidebar-brand">
        <div class="brand-icon">M</div>

        <div>
            <div class="brand-name">MemberHub</div>
            <div class="brand-sub">LOYALTY SYSTEM</div>
        </div>
    </div>

    <div class="menu-label">MAIN MENU</div>

    <a href="index.php"
       class="menu-link <?php echo $current_page === 'index.php' ? 'active' : ''; ?>">
        <span class="menu-icon">▦</span>
        Dashboard
    </a>

    <a href="members.php"
       class="menu-link <?php echo $current_page === 'members.php' ? 'active' : ''; ?>">
        <span class="menu-icon">♙</span>
        Data Member
    </a>

    <a href="transactions.php"
       class="menu-link <?php echo $current_page === 'transactions.php' ? 'active' : ''; ?>">
        <span class="menu-icon">⇄</span>
        Transaksi
    </a>

    <a href="redeem.php"
       class="menu-link <?php echo $current_page === 'redeem.php' ? 'active' : ''; ?>">
        <span class="menu-icon">✧</span>
        Penukaran Poin
    </a>

    <div class="sidebar-bottom">
        <strong>MEMBERHUB ADMIN</strong><br>
        Membership Management System<br>
        Version 1.0
    </div>

</aside>
