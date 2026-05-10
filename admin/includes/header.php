<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    header("Location: ../login.php");
    exit;
}

include '../includes/db.php';
include_once '../includes/functions.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Adabera</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #00879e; /* Premium Teal */
            --secondary-color: #1a262b; /* Dark Slate Footer */
            --accent-color: #f7b42c; /* Gold */
            --bg-color: #f5f8fa;
            --sidebar-width: 260px;
        }
        
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        
        body { display: flex; background: var(--bg-color); color: #333; }
        
        /* ===== SIDEBAR ===== */
        .sidebar {
            width: var(--sidebar-width);
            height: 100vh;
            background: var(--secondary-color);
            color: white;
            position: fixed;
            left: 0;
            top: 0;
            display: flex;
            flex-direction: column;
            z-index: 1000;
            transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        .sidebar-header {
            padding: 30px 20px;
            font-size: 1.8rem;
            font-weight: 700;
            border-bottom: 1px solid rgba(255,255,255,0.05);
            text-align: center;
            letter-spacing: 1px;
            color: var(--accent-color);
        }
        
        .nav-links {
            flex: 1;
            padding: 20px 0;
        }
        
        .nav-link {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: #d1d5db;
            text-decoration: none;
            transition: 0.3s;
            border-left: 4px solid transparent;
        }
        
        .nav-link:hover, .nav-link.active {
            background: rgba(255,255,255,0.05);
            color: var(--accent-color);
            border-left: 4px solid var(--accent-color);
        }
        
        .nav-link i { margin-right: 15px; width: 20px; text-align: center; font-size: 1.1rem; }
        
        /* ===== MOBILE HAMBURGER ===== */
        .mobile-header {
            display: none;
            position: fixed;
            top: 0; left: 0; right: 0;
            height: 56px;
            background: var(--secondary-color);
            z-index: 999;
            align-items: center;
            padding: 0 15px;
            gap: 15px;
        }
        
        .hamburger-btn {
            background: none;
            border: none;
            color: var(--accent-color);
            font-size: 1.5rem;
            cursor: pointer;
            padding: 5px;
            line-height: 1;
        }
        
        .mobile-header .brand {
            color: var(--accent-color);
            font-weight: 700;
            font-size: 1.2rem;
            letter-spacing: 1px;
        }
        
        .sidebar-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.5);
            z-index: 999;
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        .sidebar-overlay.active {
            display: block;
            opacity: 1;
        }
        
        /* ===== MAIN CONTENT ===== */
        .main-content {
            margin-left: var(--sidebar-width);
            flex: 1;
            padding: 40px;
            min-height: 100vh;
        }
        
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #e5e7eb;
            padding-bottom: 15px;
            flex-wrap: wrap;
            gap: 10px;
        }
        .header h2 { color: var(--secondary-color); font-weight: 700; }
        
        .card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            border: 1px solid rgba(0,0,0,0.02);
            transition: all 0.3s ease;
        }
        .card:hover { box-shadow: 0 8px 30px rgba(0, 0, 0, 0.08); }

        /* ===== BUTTONS ===== */
        .btn-danger { background: #e11d48; color: white; padding: 5px 10px; border-radius: 5px; text-decoration: none; font-size: 0.9rem; transition: 0.2s; }
        .btn-danger:hover { background: #be123c; }
        .btn-warning { background: var(--accent-color); color: #fff; padding: 5px 10px; border-radius: 5px; text-decoration: none; font-size: 0.9rem; transition: 0.2s; }
        .btn-warning:hover { background: #d97706; }
        .btn-success { background: #10b981; color: white; padding: 5px 10px; border-radius: 5px; text-decoration: none; font-size: 0.9rem; transition: 0.2s; }
        .btn-success:hover { background: #059669; }
        .btn-primary { background: var(--primary-color); color: white; padding: 5px 10px; border-radius: 5px; text-decoration: none; font-size: 0.9rem; transition: 0.2s; cursor: pointer; border: none; }
        .btn-primary:hover { background: #006c7e; }
        
        /* ===== TABLES ===== */
        .table-responsive {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }
        
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { padding: 15px 12px; text-align: left; border-bottom: 1px solid #f3f4f6; }
        th { background: #f8fafc; font-weight: 600; color: #475569; text-transform: uppercase; font-size: 0.85rem; letter-spacing: 0.5px; }
        tr:hover td { background-color: #f8fafc; }

        /* ===== TABS ===== */
        .admin-tabs {
            display: flex;
            gap: 5px;
            padding: 5px;
            background: #f1f5f9;
            border-radius: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        .admin-tab {
            padding: 8px 18px;
            border-radius: 8px;
            text-decoration: none;
            color: #64748b;
            font-weight: 500;
            font-size: 0.9rem;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            gap: 8px;
            white-space: nowrap;
        }
        .admin-tab:hover { background: rgba(255,255,255,0.6); color: #334155; }
        .admin-tab.active {
            background: white;
            color: var(--primary-color);
            font-weight: 600;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        .tab-badge {
            background: var(--primary-color);
            color: white;
            font-size: 0.7rem;
            font-weight: 700;
            padding: 2px 7px;
            border-radius: 10px;
            min-width: 20px;
            text-align: center;
        }
        .admin-tab.active .tab-badge { background: var(--accent-color); color: #1a262b; }

        /* ===== STATUS BADGES ===== */
        .status-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.78rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .status-pending { background: #fef3c7; color: #92400e; }
        .status-active { background: #d1fae5; color: #065f46; }
        .status-banned { background: #fee2e2; color: #991b1b; }
        .status-declined { background: #fce7f3; color: #9d174d; }
        
        /* ===== PACKAGE BADGES ===== */
        .pkg-badge {
            padding: 3px 10px;
            border-radius: 12px;
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .pkg-silver { background: linear-gradient(135deg, #e2e8f0, #cbd5e1); color: #334155; }
        .pkg-gold { background: linear-gradient(135deg, #fef3c7, #fbbf24); color: #78350f; }
        .pkg-platinum { background: linear-gradient(135deg, #e0e7ff, #a5b4fc); color: #312e81; }
        .pkg-personal { background: #f1f5f9; color: #475569; }
        
        .account-badge {
            padding: 3px 10px;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        .account-business { background: #dbeafe; color: #1e40af; }
        .account-personal { background: #f1f5f9; color: #475569; }

        /* ===== SECTION HEADER ===== */
        .section-pkg-header {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 20px;
            background: linear-gradient(135deg, #f8fafc, #f1f5f9);
            border-radius: 8px;
            margin: 20px 0 10px;
            border-left: 4px solid var(--primary-color);
        }
        .section-pkg-header h4 { font-size: 0.95rem; color: var(--secondary-color); }
        .section-pkg-header .count { font-size: 0.8rem; color: #64748b; }
        
        /* ===== MOBILE RESPONSIVE ===== */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }
            .sidebar.open {
                transform: translateX(0);
            }
            
            .mobile-header {
                display: flex;
            }
            
            .main-content {
                margin-left: 0;
                padding: 15px;
                padding-top: 70px; /* space for mobile header */
            }
            
            .header {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
            .header h2 { font-size: 1.2rem; }
            
            .card { padding: 15px; }
            
            th, td { padding: 10px 8px; font-size: 0.85rem; }
            
            /* Action buttons: icon only on mobile */
            .actions-cell .btn-text { display: none; }
            .actions-cell a, .actions-cell button { padding: 6px 10px; }
            
            .admin-tabs {
                gap: 3px;
                padding: 3px;
            }
            .admin-tab {
                padding: 7px 12px;
                font-size: 0.82rem;
            }
            
            /* Search forms full width */
            .admin-search-form {
                flex-direction: column !important;
            }
            .admin-search-form > * {
                min-width: 100% !important;
                width: 100% !important;
            }
            
            /* Grid layouts single column */
            .admin-grid-2 { grid-template-columns: 1fr !important; }
            
            /* Flex layouts stack */
            .admin-flex-wrap { flex-direction: column !important; }
        }
        
        @media (max-width: 480px) {
            .admin-tab .tab-badge { display: none; }
            .main-content { padding: 10px; padding-top: 65px; }
            .header h2 { font-size: 1.05rem; }
        }
    </style>
</head>
<body>
    <!-- Mobile Header -->
    <div class="mobile-header" id="mobileHeader">
        <button class="hamburger-btn" id="hamburgerBtn" aria-label="Open menu">
            <i class="fas fa-bars"></i>
        </button>
        <span class="brand">ADABERA.LK</span>
    </div>
    
    <!-- Sidebar Overlay -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>
    
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            ADABERA.LK
        </div>
        <div class="nav-links">
            <a href="dashboard.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>
            <a href="users.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'users.php' ? 'active' : ''; ?>">
                <i class="fas fa-users"></i> Users
            </a>
            <a href="ads.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'ads.php' || basename($_SERVER['PHP_SELF']) == 'approve-ad.php') ? 'active' : ''; ?>">
                <i class="fas fa-ad"></i> Ads
            </a>
            <a href="manage_packages.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'manage_packages.php' ? 'active' : ''; ?>">
                <i class="fas fa-box"></i> Packages
            </a>
            <a href="manage_categories.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'manage_categories.php' ? 'active' : ''; ?>">
                <i class="fas fa-tags"></i> Categories
            </a>
            <a href="../logout.php" class="nav-link" style="margin-top: auto; border-top: 1px solid rgba(255,255,255,0.1);">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
    </div>
    <div class="main-content">

    <script>
    // Mobile sidebar toggle
    (function() {
        const hamburger = document.getElementById('hamburgerBtn');
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebarOverlay');
        
        function openSidebar() {
            sidebar.classList.add('open');
            overlay.classList.add('active');
            document.body.style.overflow = 'hidden';
        }
        function closeSidebar() {
            sidebar.classList.remove('open');
            overlay.classList.remove('active');
            document.body.style.overflow = '';
        }
        
        hamburger.addEventListener('click', openSidebar);
        overlay.addEventListener('click', closeSidebar);
        
        // Close on nav link click (mobile)
        document.querySelectorAll('.nav-link').forEach(function(link) {
            link.addEventListener('click', function() {
                if (window.innerWidth <= 768) closeSidebar();
            });
        });
    })();
    </script>
