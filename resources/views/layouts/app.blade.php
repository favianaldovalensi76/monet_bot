
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'MonnetBot Admin Dashboard')</title>
    
    <meta name="csrf-token" content="{{ csrf_token() }}">
    
    {{-- LINK FONT & FONT AWESOME DARI CDN --}}
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    
    {{-- LINK ASET LOKAL DENGAN VITE (INI PENTING!) --}}
    @vite([
        'resources/css/app.css', // CSS bawaan Laravel Breeze/Tailwind Anda jika masih dipakai
        'resources/js/app.js',   // JS bawaan Laravel Breeze/Tailwind Anda jika masih dipakai
        'resources/ui_assets/css/style.css', // <--- PASTIJKAN PATH CSS UTAMA UI ANDA
        'resources/ui_assets/js/main.js',   // <--- PASTIJKAN PATH JS UTAMA UI ANDA
        // Tambahkan file CSS/JS utama lainnya dari resources/ui_assets jika ada
    ])


    <style>
        /* Modern & Telkom-inspired Colors */
        :root {
            /* Color Palette */
            --sidebar-bg: #2D3250; /* Deep Slate Blue */
            --sidebar-text: #F0F0F0; /* Off-White */
            --telkom-red: #E4002B; /* Telkom's Signature Red */
            --telkom-red-dark: #C00025; /* Darker Telkom Red */
            --content-bg: #F4F6F9; /* Light Grey Blue */
            --card-bg: #FFFFFF;
            --primary-blue: #4299E1; /* Kept for general blue actions */
            --success-green: #48BB78;
            --danger-red: #F56565; /* General error red, slightly different from Telkom red */
            --warning-orange: #ED8936;
            --text-dark: #333333;
            --text-light: #666666;
            --border-color: #E2E8F0;
            --hover-bg: rgba(255, 255, 255, 0.08); /* Lighter hover effect for sidebar items */
            --active-bg: rgba(255, 255, 255, 0.15); /* Slightly brighter active background */

            /* Spacing & Sizing */
            --spacing-unit: 20px;
            --sidebar-width-expanded: 250px;
            --sidebar-width-collapsed: 80px;

            /* Border Radius */
            --border-radius-sm: 5px;
            --border-radius-md: 8px;
            --border-radius-lg: 50%; /* For circular elements */

            /* Shadows */
            --shadow-sm: 0 2px 5px rgba(0,0,0,0.1);
            --shadow-md: 0 6px 15px rgba(0,0,0,0.08);
            --shadow-lg: 0 10px 25px rgba(0,0,0,0.15);
        }

        body {
            font-family: 'Poppins', sans-serif;
            margin: 0;
            padding: 0;
            background-color: var(--content-bg);
            display: flex;
            min-height: 100vh;
            overflow-x: hidden; /* THIS IS KEY: Prevent horizontal scroll for the whole body */
        }

        /* Sidebar Styling - Collapsed by default, expands on hover */
        .sidebar {
            width: var(--sidebar-width-collapsed); /* Start collapsed */
            background-color: var(--sidebar-bg);
            color: var(--sidebar-text);
            padding: var(--spacing-unit) 0;
            display: flex;
            flex-direction: column;
            box-shadow: var(--shadow-lg);
            position: sticky; /* Keep sidebar fixed even if content scrolls */
            top: 0;
            height: 100vh;
            overflow-y: auto;
            transition: width 0.3s ease-in-out; /* Animation for width */
            z-index: 100; /* Pastikan sidebar di atas konten lain */
            flex-shrink: 0; /* Prevent sidebar from shrinking when content grows */
        }

        /* Sidebar hover effect - Expands on hover */
        .sidebar:hover {
            width: var(--sidebar-width-expanded); /* Expand on hover */
        }

        /* Logo and Icon behavior based on sidebar hover */
        .sidebar-logo-container {
            padding-bottom: 30px;
            text-align: center;
        }

        .sidebar-logo {
            font-size: 28px;
            font-weight: 700;
            color: #FFF;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            transition: opacity 0.3s ease, height 0.3s ease, padding 0.3s ease;
            display: block; /* Important for height transition */
            opacity: 0; /* Hidden by default */
            height: 0; /* No height when hidden */
            padding: 0; /* No padding when hidden */
        }

        .sidebar-logo-icon {
            display: block;
            text-align: center;
            font-size: 30px; /* Size for collapsed icon */
            color: #FFF;
            padding: 0 0 20px 0; /* Padding when icon is visible */
            opacity: 1; /* Always visible initially */
            transition: opacity 0.3s ease, height 0.3s ease, padding 0.3s ease;
        }

        /* Show full logo text and hide icon when sidebar is hovered */
        .sidebar:hover .sidebar-logo {
            opacity: 1;
            height: auto; /* Allow height */
            padding-bottom: 30px;
        }
        .sidebar:hover .sidebar-logo-icon {
            opacity: 0;
            height: 0; /* Collapse height */
            padding: 0;
        }

        .sidebar-menu {
            flex-grow: 1;
            padding: 0 10px;
        }

        .sidebar-menu ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .sidebar-menu li {
            margin-bottom: 8px;
            border-radius: var(--border-radius-sm);
            overflow: hidden; 
        }

        .sidebar-menu li a {
            display: flex;
            align-items: center;
            padding: 12px var(--spacing-unit);
            color: var(--sidebar-text);
            text-decoration: none;
            font-weight: 500;
            transition: background-color 0.3s ease, color 0.3s ease;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .sidebar-menu li a i {
            font-size: 20px;
            width: 24px; /* Fixed width for consistent icon alignment */
            text-align: center;
            margin-right: 0; /* Default: no margin for collapsed state */
            transition: margin-right 0.3s ease, font-size 0.3s ease;
        }

        /* Text behavior: Initially hidden/collapsed, becomes visible on sidebar hover */
        .sidebar-menu li a span {
            opacity: 0;
            width: 0;
            overflow: hidden;
            pointer-events: none;
            transition: opacity 0.3s ease, width 0.3s ease;
        }

        /* When sidebar is hovered, show full text and adjust icon margin */
        .sidebar:hover .sidebar-menu li a span {
            opacity: 1;
            width: auto; /* Let text take natural width */
            pointer-events: auto;
        }

        .sidebar:hover .sidebar-menu li a i {
            margin-right: var(--spacing-unit); /* Add margin back when expanded */
            font-size: 20px; /* Revert to normal icon size */
        }

        /* Hover for menu items */
        .sidebar-menu li a:hover {
            background-color: var(--hover-bg);
            color: var(--telkom-red);
        }
        .sidebar-menu li a:hover i {
            color: var(--telkom-red);
        }

        /* Active menu item */
        .sidebar-menu li.active a {
            background-color: var(--active-bg);
            color: var(--telkom-red);
            position: relative;
        }
        .sidebar-menu li.active a i {
            color: var(--telkom-red);
        }

        /* Active bar indicator (for expanded state) */
        .sidebar-menu li.active a::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 5px;
            background-color: var(--telkom-red);
            border-radius: 0 var(--border-radius-sm) var(--border-radius-sm) 0;
            display: block; /* Always visible for expanded active state */
        }
        /* Adjust padding for active item to make space for the bar */
        .sidebar-menu li.active a {
            padding-left: calc(var(--spacing-unit) + 5px);
        }

        /* Adjust active state when sidebar is collapsed (no space for bar, use inset shadow) */
        .sidebar:not(:hover) .sidebar-menu li.active a {
            padding-left: var(--spacing-unit); /* Revert padding for collapsed state */
            box-shadow: inset 5px 0 0 var(--telkom-red); /* Inset shadow for collapsed active state */
            border-radius: var(--border-radius-sm);
        }
        .sidebar:not(:hover) .sidebar-menu li.active a::before {
            display: none; /* Hide the left bar when collapsed */
        }


        .sidebar-menu .logout {
            margin-top: var(--spacing-unit);
            padding-top: var(--spacing-unit);
            border-top: 1px solid rgba(255,255,255,0.1);
        }

        /* Main Content Styling */
        .main-content {
            flex-grow: 1;
            padding: calc(var(--spacing-unit) * 1.5); /* 30px */
            background-color: var(--content-bg);
            position: relative; 
            z-index: 1; /* Lebih rendah dari sidebar */
            overflow-x: auto; /* Tambahan agar konten bisa di-scroll horizontal jika tabel lebar */
        }

        /* Header Styling */
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: calc(var(--spacing-unit) * 1.5);
            padding-bottom: var(--spacing-unit);
            border-bottom: 1px solid var(--border-color);
        }

        .header-left h1 {
            margin: 0;
            font-size: 28px;
            color: var(--text-dark);
            font-weight: 600;
        }

        .header-left p {
            margin: 5px 0 0;
            font-size: 14px;
            color: var(--text-light);
        }

        .header-right {
            display: flex;
            align-items: center;
        }

        .user-info {
            display: flex;
            align-items: center;
            margin-left: var(--spacing-unit);
            cursor: pointer;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: var(--border-radius-lg);
            background-color: var(--primary-blue);
            color: #FFF;
            display: flex;
            justify-content: center;
            align-items: center;
            font-weight: 600;
            font-size: 18px;
            margin-right: 10px;
        }

        .user-info span {
            font-weight: 500;
            color: var(--text-dark);
        }

        /* Card Styling */
        .card {
            background-color: var(--card-bg);
            border-radius: var(--border-radius-md);
            padding: var(--spacing-unit);
            box-shadow: var(--shadow-md);
            margin-bottom: var(--spacing-unit);
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .card-title {
            font-size: 18px;
            font-weight: 600;
            color: var(--text-dark);
        }

        /* Buttons */
        .btn {
            padding: 10px 15px;
            border-radius: var(--border-radius-sm);
            border: none;
            cursor: pointer;
            font-weight: 500;
            transition: background-color 0.2s ease-in-out, color 0.2s ease-in-out;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .btn-primary {
            background-color: var(--telkom-red);
            color: #FFF;
        }

        .btn-primary:hover {
            background-color: var(--telkom-red-dark);
        }

        .btn-secondary {
            background-color: transparent;
            color: var(--telkom-red);
            border: 1px solid var(--telkom-red);
        }

        .btn-secondary:hover {
            background-color: rgba(228, 0, 43, 0.1);
        }

        .btn-danger {
            background-color: var(--danger-red);
            color: #FFF;
        }

        .btn-danger:hover {
            background-color: #C53030;
        }

        .btn-outline {
            background-color: transparent;
            border: 1px solid var(--border-color);
            color: var(--text-light);
        }
        .btn-outline:hover {
            background-color: var(--border-color);
        }
        .btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }


        /* Forms */
        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
            color: var(--text-dark);
        }

        .form-control {
            width: 100%;
            padding: 10px;
            border: 1px solid var(--border-color);
            border-radius: var(--border-radius-sm);
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
            font-size: 14px;
        }

        textarea.form-control {
            resize: vertical;
            min-height: 100px;
        }

        .dropdown-select {
            padding: 8px 12px;
            border: 1px solid var(--border-color);
            border-radius: var(--border-radius-sm);
            background-color: var(--card-bg);
            font-family: 'Poppins', sans-serif;
            font-size: 14px;
            color: var(--text-dark);
        }

        /* Table Styling */
        .table-responsive {
            width: 100%;
            overflow-x: auto !important; /* THIS IS KEY FOR HORIZONTAL SCROLL */
            -webkit-overflow-scrolling: touch;
            display: block;
        }

        .data-table {
            width: 100%; /* Ensure it tries to take full width */
            min-width: 900px; /* Allow table to grow beyond container if content is wide */
            border-collapse: collapse;
            margin-top: var(--spacing-unit);
            font-size: 14px;
        }

        .data-table th, .data-table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid var(--border-color);
            vertical-align: top; /* Ensure content aligns nicely */
            white-space: nowrap; /* Prevent wrapping for wide tables */
        }

        .data-table th {
            background-color: var(--telkom-red); /* Changed to Telkom Red */
            color: #FFF; /* Changed text to white */
            font-weight: 600;
            white-space: nowrap; /* Prevent wrapping */
            text-transform: uppercase; /* Uppercase text as in the image */
            font-size: 12px; /* Smaller font size for many columns */
            vertical-align: middle; /* Align text to middle for multi-row headers */
            border-right: 1px solid rgba(255,255,255,0.2); /* Slight separator */
            box-sizing: border-box; /* Include padding and border in the element's total width and height */
        }
        /* Remove right border for the last th */
        .data-table th:last-child {
            border-right: none;
        }
        /* Special styling for blank cells in the first header row */
        .data-table thead tr:first-child th {
            border-bottom: none; /* Remove bottom border for combined cells in the first row */
        }
        .data-table thead tr:not(:first-child) th { /* Apply to 2nd and 3rd row headers */
            border-top: 1px solid rgba(255,255,255,0.2); /* Add top border for sub-headers */
        }

        .data-table tbody tr:hover {
            background-color: #E2E8F0; /* Lighter hover effect */
        }

        .data-table tbody tr:nth-child(even) {
            background-color: #F7FAFC; /* Stripe effect */
        }

        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
            text-transform: capitalize;
        }
        .status-badge.online { background-color: var(--success-green); color: #FFF; }
        .status-badge.loss { background-color: var(--danger-red); color: #FFF; }
        .status-badge.offline { background-color: var(--warning-orange); color: #FFF; }
        .status-badge.reported { background-color: var(--primary-blue); color: #FFF; }
        .status-badge.unreported { background-color: var(--text-light); color: #FFF; }

        .pagination {
            display: flex;
            justify-content: flex-end;
            align-items: center;
            padding: 15px 0;
            border-top: 1px solid var(--border-color);
            margin-top: var(--spacing-unit);
            font-size: 14px;
            color: var(--text-light);
        }

        .pagination span {
            margin-right: 15px;
        }

        .pagination button {
            background-color: var(--card-bg);
            border: 1px solid var(--border-color);
            padding: 8px 12px;
            border-radius: var(--border-radius-sm);
            cursor: pointer;
            transition: background-color 0.2s;
        }

        .pagination button:hover:not(:disabled) {
            background-color: #E2E8F0;
        }

        .pagination button:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        /* Utility classes */
        .flex { display: flex; }
        .flex-col { flex-direction: column; }
        .justify-between { justify-content: space-between; }
        .items-center { align-items: center; }
        .gap-3 { gap: 12px; } /* Added utility for gap */
        .grid { display: grid; }
        .grid-3-cols { grid-template-columns: repeat(3, 1fr); gap: var(--spacing-unit); }
        .grid-2-cols { grid-template-columns: repeat(2, 1fr); gap: var(--spacing-unit); }
        .text-center { text-align: center; }
        .mb-10 { margin-bottom: 10px; }
        .mb-20 { margin-bottom: var(--spacing-unit); }
        .mt-20 { margin-top: var(--spacing-unit); }
        .p-20 { padding: var(--spacing-unit); }
        .w-full { width: 100%; }
        .text-red { color: var(--danger-red); }
        .text-green { color: var(--success-green); }
        .text-orange { color: var(--warning-orange); }
        .text-dark { color: var(--text-dark); }
        .font-bold { font-weight: 700; }
        .text-2xl { font-size: 24px; }
        .text-3xl { font-size: 30px; }
        .text-4xl { font-size: 36px; }

        /* Added for spacing between text and button in Alasan TL column */
        .alasan-cell-content {
            display: flex;
            align-items: center;
            gap: 5px; /* Adjust as needed */
        }

        /* Drag and Drop Area - MODERNIZED STYLES */
        .drop-area {
            border: 2px dashed var(--border-color);
            border-radius: var(--border-radius-md);
            padding: 30px; /* Initial padding */
            text-align: center;
            color: var(--text-light);
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative; 
            display: flex; /* Use flexbox for centering content */
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-height: 180px; /* Memberikan tinggi minimum agar area lebih besar */
            background-color: var(--card-bg); /* Match card background */
            box-shadow: inset 0 0 10px rgba(0,0,0,0.02); /* Subtle inner shadow */
        }
        .drop-area:hover, .drop-area.drag-over {
            border-color: var(--primary-blue);
            background-color: rgba(66, 153, 225, 0.05);
            color: var(--primary-blue);
            box-shadow: inset 0 0 15px rgba(0,0,0,0.05), 0 0 10px rgba(66, 153, 225, 0.1); /* Slight blue glow on hover */
        }
        .drop-area i {
            font-size: 60px; /* Ukuran ikon lebih besar */
            margin-bottom: 15px; /* Jarak bawah ikon */
            color: var(--text-light); /* Warna ikon default */
            transition: color 0.3s ease;
        }
        .drop-area:hover i, .drop-area.drag-over i {
            color: var(--primary-blue); /* Warna ikon berubah saat hover/drag-over */
        }
        .drop-area p {
            margin: 0;
            font-weight: 500;
            line-height: 1.5;
        }
        /* Menyesuaikan span di dalam p untuk warna aksen */
        .drop-area p span {
            font-weight: 600;
            color: var(--primary-blue);
            text-decoration: underline; /* Menambahkan underline agar terlihat clickable */
        }

        .file-input {
            display: none; /* Tetap sembunyikan input file asli */
        }
        .text-file-info {
            font-size: 15px; /* Sedikit lebih besar dari sebelumnya */
            color: var(--text-dark);
            margin-top: 15px; /* Jarak dari teks di atasnya */
            font-weight: 600; /* Lebih tebal agar menonjol */
            display: flex; /* Menggunakan flexbox untuk ikon file */
            align-items: center;
            gap: 8px; /* Jarak antara ikon dan nama file */
            padding: 8px 15px;
            background-color: #f0f4f7; /* Background badge untuk nama file */
            border-radius: var(--border-radius-sm);
            max-width: 90%; /* Pastikan tidak terlalu lebar */
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .text-file-info i {
            font-size: 18px; /* Ukuran ikon file */
            color: var(--primary-blue);
            margin-bottom: 0; /* Override default margin-bottom */
        }
        /* Tambahan untuk menghilangkan 'Choose File' default */
        input[type="file"]::file-selector-button {
            display: none;
        }
        input[type="file"]::-webkit-file-upload-button {
            display: none;
        }
        input[type="file"]::-moz-file-upload-button {
            display: none;
        }
        /* Dropdown style for batch report button */
        .dropdown-container {
            position: relative;
            display: inline-block;
        }

        .dropdown-content {
            display: none;
            position: absolute;
            background-color: var(--card-bg);
            min-width: 200px;
            box-shadow: var(--shadow-sm);
            z-index: 1;
            border-radius: var(--border-radius-sm);
            right: 0; /* Align to the right of the button */
            top: calc(100% + 5px); /* Position below the button with a small gap */
            overflow: hidden; /* Ensure rounded corners */
        }

        .dropdown-content a {
            color: var(--text-dark);
            padding: 12px 16px;
            text-decoration: none;
            display: block;
            font-size: 14px;
            transition: background-color 0.2s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .dropdown-content a:hover {
            background-color: var(--content-bg);
        }

        .dropdown-container.show .dropdown-content {
            display: block;
        }
        /* Modal Styles */
        .modal {
            display: none; /* Hidden by default */
            position: fixed; /* Stay in place */
            z-index: 1000; /* Sit on top */
            left: 0;
            top: 0;
            width: 100%; /* Full width */
            height: 100%; /* Full height */
            overflow: auto; /* Enable scroll if needed */
            background-color: rgba(0,0,0,0.4); /* Black w/ opacity */
            align-items: center; /* Center vertically */
            justify-content: center; /* Center horizontally */
            padding: 20px; /* Add some padding around the modal */
            box-sizing: border-box;
        }

        .modal-content {
            background-color: #fefefe;
            padding: 30px;
            border-radius: var(--border-radius-md);
            box-shadow: var(--shadow-lg);
            width: 90%; /* Responsive width */
            max-width: 600px; /* Max width for larger screens */
            position: relative;
            box-sizing: border-box;
            transform: translateY(-20px); /* Initial subtle lift */
            opacity: 0;
            animation: fadeInModal 0.3s forwards;
        }

        @keyframes fadeInModal {
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .modal-close-btn {
            color: var(--text-light);
            font-size: 28px;
            font-weight: bold;
            position: absolute;
            top: 15px;
            right: 20px;
            cursor: pointer;
            transition: color 0.2s ease;
        }

        .modal-close-btn:hover,
        .modal-close-btn:focus {
            color: var(--text-dark);
        }

        .modal-title {
            margin-top: 0;
            margin-bottom: 20px;
            font-size: 24px;
            color: var(--text-dark);
            font-weight: 600;
            border-bottom: 1px solid var(--border-color);
            padding-bottom: 15px;
        }

        .modal-body {
            margin-bottom: 20px;
            max-height: 70vh; /* Limit height to allow scrolling for long content */
            overflow-y: auto;
        }

        .modal-footer {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            padding-top: 15px;
            border-top: 1px solid var(--border-color);
        }

        /* --- Responsive Design (Media Queries) --- */
        /* For screens smaller than 992px (e.g., tablets in portrait, phones) */
        @media (max-width: 992px) {
            body {
                flex-direction: column; /* Stack sidebar and content vertically */
            }

            .sidebar {
                position: relative; /* Remove sticky behavior */
                width: 100%; /* Full width */
                height: auto; /* Auto height based on content */
                box-shadow: var(--shadow-md); /* Lighter shadow */
                padding: 10px 0; /* Reduced padding */
                overflow-y: visible; /* Allow content to overflow if needed, but not on sidebar itself */
            }

            /* Disable hover effect for width change on smaller screens */
            .sidebar:hover {
                width: 100%; /* No change on hover */
            }

            .sidebar-logo-container {
                padding-bottom: 10px;
            }

            .sidebar-logo {
                font-size: 24px; /* Slightly smaller logo */
                text-align: left;
                padding-left: 20px; /* Align with menu items */
                padding-bottom: 0;
                opacity: 1; /* Always visible */
                height: auto; /* Always auto height */
            }
            .sidebar-logo-icon {
                display: none; /* Hide icon version, full logo is always visible */
            }

            .sidebar-menu {
                padding: 0;
            }
            .sidebar-menu ul {
                display: flex;
                flex-wrap: wrap; /* Allow items to wrap into multiple rows */
                justify-content: center; /* Center items if they don't fill width */
                padding: 0 10px; /* Horizontal padding for wrapping items */
            }
            .sidebar-menu li {
                margin: 5px; /* Small margin between items when wrapped */
                flex: 1 1 150px; /* Allow items to grow/shrink, with a base of 150px */
                max-width: 180px; /* Limit max width for each item */
            }

            .sidebar-menu li a {
                flex-direction: column; /* Stack icon and text vertically */
                padding: 10px; /* Adjust padding */
                font-size: 12px; /* Smaller font size for mobile */
                text-align: center;
                height: auto; /* Allow height to adjust */
            }
            .sidebar-menu li a i {
                margin-right: 0; /* No margin-right when stacked */
                margin-bottom: 5px; /* Space between icon and text */
                font-size: 20px; /* Keep icon size reasonable */
            }
            .sidebar-menu li a span {
                opacity: 1; /* Always visible */
                width: auto; /* Always auto width */
                transition: none; /* No opacity/width transition on mobile */
            }
            .sidebar:not(:hover) .sidebar-menu li a span {
                opacity: 1;
                width: auto;
            }
            .sidebar:not(:hover) .sidebar-menu li a i {
                margin-right: 0;
                font-size: 20px;
            }


            /* Active bar on mobile - maybe a bottom border */
            .sidebar-menu li.active a {
                padding-left: 10px; /* Revert padding for stacked */
                border-left: none; /* Remove left border */
                border-bottom: 3px solid var(--telkom-red); /* Use bottom border for active */
                border-radius: var(--border-radius-sm);
            }
            .sidebar-menu li.active a::before {
                display: none; /* Hide the left bar */
            }
            /* Remove inset shadow on active item when not hovered (which is always on mobile) */
            .sidebar:not(:hover) .sidebar-menu li.active a {
                box-shadow: none;
            }


            .sidebar-menu .logout {
                margin-top: 10px;
                padding-top: 10px;
                text-align: center; /* Center logout button */
            }
            .sidebar-menu .logout a {
                flex-direction: row; /* Keep logout horizontal for more space */
                justify-content: center;
                font-size: 14px;
                padding: 10px 20px;
            }
            .sidebar-menu .logout a i {
                margin-right: 10px; /* Add margin back for horizontal logout */
                margin-bottom: 0;
                font-size: 18px;
            }

            .main-content {
                padding: var(--spacing-unit); /* Reduced padding for main content */
            }

            .header {
                flex-direction: column; /* Stack header elements */
                align-items: flex-start;
                margin-bottom: var(--spacing-unit);
            }
            .header-left {
                width: 100%;
                margin-bottom: 10px;
            }
            .header-right {
                width: 100%;
                justify-content: flex-end; /* Push user info to right */
            }
            .data-table th, .data-table td {
                padding: 8px 10px; /* Smaller padding for columns on mobile */
                font-size: 12px; /* Smaller font size for table content */
            }
        }
    </style>
    @stack('styles') {{-- Untuk CSS tambahan per halaman --}}
</head>
<body>
    <div class="sidebar" id="sidebar">
        <div class="sidebar-logo-container">
            <div class="sidebar-logo">MonnetBot</div>
            <div class="sidebar-logo-icon"><i class="fas fa-robot"></i></div>
        </div>

        <div class="sidebar-menu">
            <ul>
                <li class="{{ request()->routeIs('dashboard') ? 'active' : '' }}"><a href="{{ route('dashboard') }}"><i class="fas fa-home"></i> <span>Dashboard</span></a></li>
                <li class="{{ request()->routeIs('monet.index') ? 'active' : '' }}"><a href="{{ route('monet.index') }}"><i class="fas fa-database"></i> <span>Data Monnet</span></a></li>
                <li class="{{ request()->routeIs('laporan_los.index') ? 'active' : '' }}"><a href="{{ route('laporan_los.index') }}"><i class="fas fa-chart-line"></i> <span>Laporan LOS</span></a></li>
                <li><a href="{{ route('pengaturan_bot') }}"><i class="fas fa-cog"></i> <span>Pengaturan Bot</span></a></li>
                <li><a href="{{ route('log_aktivitas') }}"><i class="fas fa-clipboard-list"></i> <span>Log Aktivitas</span></a></li>
                <li class="logout">
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <a href="#" onclick="this.closest('form').submit(); return false;"><i class="fas fa-power-off"></i> <span>Logout</span></a>
                    </form>
                </li>
            </ul>
        </div>
    </div>

    <div class="main-content">
        <div class="header">
            <div class="header-left">
                <h1 id="page-title">@yield('page_title', 'MonnetBot Admin Dashboard')</h1>
                <p id="page-datetime"></p>
            </div>
            <div class="header-right">
                <div class="user-info">
                    <div class="user-avatar">{{ Auth::user()->name[0] ?? 'A' }}</div>
                    <span>Halo, {{ Auth::user()->name ?? 'Admin' }}!</span>
                </div>
            </div>
        </div>

        <div id="page-content">
            @yield('content')
        </div>
    </div>

    {{-- Modal HTML Anda dari UI Dashboard --}}
    <div id="myModal" class="modal">
        <div class="modal-content">
            <span class="modal-close-btn">&times;</span>
            <h2 class="modal-title" id="modalTitle"></h2>
            <div class="modal-body" id="modalBody">
            </div>
            <div class="modal-footer" id="modalFooter">
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            // --- SCROLL OTOMATIS UNTUK TABEL DATA MONET ---
            function autoScrollTableResponsive() {
                // Cari semua table-responsive di halaman
                document.querySelectorAll('.table-responsive').forEach(function(wrapper) {
                    wrapper.scrollLeft = 0; // Pastikan scroll ke paling kiri (atau bisa diubah ke wrapper.scrollLeft = wrapper.scrollWidth untuk ke kanan)
                });
            }
            // Jalankan saat halaman dimuat
            autoScrollTableResponsive();
            // Jika ada event custom (misal tabel di-render ulang via JS/AJAX), bisa panggil window.autoScrollTableResponsive()
            window.autoScrollTableResponsive = autoScrollTableResponsive;

            // --- VARIABEL GLOBAL UNTUK INSTANCE ---
            window.lossTrendChartInstance = null;
            let uploadedFile = null;

            // --- FUNGSI-FUNGSI UTAMA ---

            const updateDateTime = () => {
                const dtElement = document.getElementById('page-datetime');
                if (dtElement) {
                    const now = new Date();
                    const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric', hour: '2-digit', minute: '2-digit', hour12: false };
                    dtElement.innerText = now.toLocaleDateString('id-ID', options) + ', ' + now.toLocaleTimeString('id-ID') + ' WIB';
                }
            };

            window.initializeCharts = (region = 'all') => {
                console.log('initializeCharts called with region:', region);

                // Ganti canvas dengan elemen baru setiap kali inisialisasi chart
                let chartCanvas = document.getElementById('lossTrendChart');
                if (!chartCanvas) {
                    console.warn('Chart canvas not found');
                    return;
                }

                console.log('Chart canvas found, proceeding with initialization');

                // Destroy existing chart instance
                if (window.lossTrendChartInstance) {
                    try {
                        window.lossTrendChartInstance.destroy();
                        console.log('Previous chart instance destroyed');
                    } catch (e) {
                        console.warn('Error destroying chart:', e);
                    }
                    window.lossTrendChartInstance = null;
                }

                // Buat canvas baru dan replace yang lama untuk menghindari konflik
                const parent = chartCanvas.parentNode;
                const newCanvas = chartCanvas.cloneNode(false);
                parent.replaceChild(newCanvas, chartCanvas);
                chartCanvas = newCanvas;
                const ctx = chartCanvas.getContext('2d');

                // Get time period from select element or default to 7_hari
                const timePeriodSelect = document.getElementById('timePeriodSelect');
                const timePeriod = timePeriodSelect ? timePeriodSelect.value : '7_hari';

                const fetchUrl = `{{ route('api.dashboard.chart_data') }}?region=${encodeURIComponent(region)}&time_period=${encodeURIComponent(timePeriod)}`;
                console.log('Fetching chart data from:', fetchUrl);

                fetch(fetchUrl, {
                    method: 'GET',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    credentials: 'same-origin'
                })
                    .then(response => {
                        console.log('Fetch response status:', response.status);
                        if (!response.ok) {
                            // Try to get error message from JSON response
                            return response.json().then(errorData => {
                                console.error('API Error Response:', errorData);
                                throw new Error(errorData.message || `HTTP ${response.status}: ${response.statusText}`) 
                            }).catch(() => {
                                // If JSON parsing fails, throw generic error
                                throw new Error(`Gagal: HTTP ${response.status} - ${response.statusText}`);
                            });
                        }
                        return response.json();
                    })
                    .then(data => {
                        console.log('Chart data received:', data);
                        
                        // Validate data structure with improved checks
                        if (!data || !data.labels || !data.loss || !data.online || !data.offline) {
                            throw new Error('Data chart tidak valid atau kosong. Labels: ' + !!data.labels + ', Loss: ' + !!data.loss + ', Online: ' + !!data.online + ', Offline: ' + !!data.offline);
                        }
                        
                        // Additional debug info
                        if (data.debug_info) {
                            console.log('Chart debug info:', data.debug_info);
                            console.log('Total data processed:', data.total_processed);
                        }
                        
                        window.lossTrendChartInstance = new Chart(ctx, {
                            type: 'line',
                            data: {
                                labels: data.labels,
                                datasets: [{
                                    label: 'Jaringan Loss (LOS)',
                                    data: data.loss,
                                    borderColor: 'rgb(228, 0, 43)',
                                    backgroundColor: 'rgba(228, 0, 43, 0.2)',
                                    fill: true,
                                    tension: 0.3,
                                    pointBackgroundColor: 'rgb(228, 0, 43)',
                                    pointBorderColor: '#ffffff',
                                    pointBorderWidth: 2
                                }, {
                                    label: 'Jaringan Online',
                                    data: data.online,
                                    borderColor: 'rgb(72, 187, 120)',
                                    backgroundColor: 'rgba(72, 187, 120, 0.2)',
                                    fill: true,
                                    tension: 0.3,
                                    pointBackgroundColor: 'rgb(72, 187, 120)',
                                    pointBorderColor: '#ffffff',
                                    pointBorderWidth: 2
                                }, {
                                    label: 'Jaringan Offline',
                                    data: data.offline,
                                    borderColor: 'rgb(237, 137, 54)',
                                    backgroundColor: 'rgba(237, 137, 54, 0.2)',
                                    fill: true,
                                    tension: 0.3,
                                    pointBackgroundColor: 'rgb(237, 137, 54)',
                                    pointBorderColor: '#ffffff',
                                    pointBorderWidth: 2
                                }]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                plugins: {
                                    legend: {
                                        display: true,
                                        position: 'top',
                                        labels: {
                                            usePointStyle: true,
                                            padding: 20
                                        }
                                    },
                                    tooltip: {
                                        mode: 'index',
                                        intersect: false,
                                        callbacks: {
                                            afterBody: function(tooltipItems) {
                                                let sum = 0;
                                                tooltipItems.forEach(function(tooltipItem) {
                                                    sum += tooltipItem.parsed.y;
                                                });
                                                return 'Total: ' + sum + ' data';
                                            }
                                        }
                                    }
                                },
                                scales: { 
                                    y: { 
                                        beginAtZero: true,
                                        ticks: {
                                            stepSize: 1
                                        },
                                        title: {
                                            display: true,
                                            text: 'Jumlah Data'
                                        }
                                    },
                                    x: {
                                        grid: {
                                            display: true
                                        },
                                        title: {
                                            display: true,
                                            text: 'Tanggal'
                                        }
                                    }
                                },
                                interaction: {
                                    mode: 'nearest',
                                    axis: 'x',
                                    intersect: false
                                }
                            }
                        });
                        
                        // Log chart creation success
                        console.log('Chart created successfully with data points:', data.labels.length);
                    })
                    .catch(error => {
                        // Pastikan chart instance tidak double-create jika fetch gagal
                        if (window.lossTrendChartInstance) {
                            try { 
                                window.lossTrendChartInstance.destroy(); 
                            } catch (e) {
                                console.warn('Error destroying chart instance after fetch error:', e);
                            }
                            window.lossTrendChartInstance = null;
                        }
                        
                        console.error('Gagal memuat data chart:', error);
                        
                        // Show user-friendly error message only once
                        if (!window.chartErrorShown) {
                            window.chartErrorShown = true;
                            const errorMessage = error.message || 'Terjadi kesalahan saat memuat data chart';
                            
                            // Create error display in chart container instead of alert
                            const chartContainer = chartCanvas.parentNode;
                            if (chartContainer) {
                                chartContainer.innerHTML = `
                                    <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; height: 300px; color: #666;">
                                        <i class="fas fa-exclamation-triangle" style="font-size: 48px; margin-bottom: 16px; color: #f56565;"></i>
                                        <h3 style="margin-bottom: 8px;">Gagal Memuat Data Chart</h3>
                                        <p style="text-align: center; margin-bottom: 16px;">${errorMessage}</p>
                                        <button onclick="window.initializeCharts('all')" class="btn btn-outline btn-sm">
                                            <i class="fas fa-sync-alt"></i> Coba Lagi
                                        </button>
                                    </div>
                                `;
                            }
                            
                            // Reset error flag after 5 seconds
                            setTimeout(() => {
                                window.chartErrorShown = false;
                            }, 5000);
                        }
                    });
            };

            window.openModal = (type, data = null) => {
                const modal = document.getElementById('myModal');
                const modalTitle = document.getElementById('modalTitle');
                const modalBody = document.getElementById('modalBody');
                const modalFooter = document.getElementById('modalFooter');
                modalBody.innerHTML = '';
                modalFooter.innerHTML = '';

                if (type === 'alasan') {
                    modalTitle.innerText = 'Input Alasan Gangguan Jaringan';
                    modalBody.innerHTML = `
                        <p class="mb-10 text-dark"><strong>ND INET:</strong> ${data.ndInet}</p>
                        <p class="mb-10 text-dark"><strong>Wilayah:</strong> ${data.wilayah}</p>
                        <p class="mb-20 text-dark"><strong>Status Jaringan:</strong> <span class="status-badge ${data.statusMonnet.toLowerCase()}">${data.statusMonnet}</span></p>
                        <div class="form-group">
                            <label for="alasanTextarea">Alasan Gangguan TL:</label>
                            <textarea id="alasanTextarea" class="form-control" placeholder="Contoh: Kabel putus akibat pekerjaan proyek...">${data.currentReason === '(Belum ada)' ? '' : data.currentReason}</textarea>
                        </div>
                    `;
                    modalFooter.innerHTML = `
                        <button class="btn btn-secondary" onclick="document.getElementById('myModal').style.display='none'">Batal</button>
                        <button class="btn btn-primary" id="saveAlasanBtn">Simpan Alasan</button>
                    `;
                    document.getElementById('saveAlasanBtn').addEventListener('click', () => {
                        const newAlasan = document.getElementById('alasanTextarea').value.trim();
                        window.updateAlasanTL(data.id, newAlasan, data.rowIndex);
                        modal.style.display = 'none';
                    });
                }
                // ... (Tambahkan blok 'else if' lain untuk tipe modal yang berbeda jika ada)
                modal.style.display = 'flex';
            };

            window.updateAlasanTL = (reportId, newReason, rowIndex) => {
                fetch(`/api/laporan-los/${reportId}/update-alasan`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ keterangan_los: newReason })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Alasan berhasil diperbarui!');
                        window.location.reload(); // Atau update baris tabel secara dinamis
                    } else {
                        alert('Gagal memperbarui alasan: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error updating reason:', error);
                    alert('Terjadi kesalahan: ' + error.message);
                });
            };
            
            // --- INISIALISASI DAN EVENT LISTENERS ---
            // Jika ingin scroll otomatis ke kanan setiap kali tabel di-render ulang, bisa panggil window.autoScrollTableResponsive() setelah render.
            updateDateTime();
            setInterval(updateDateTime, 60000);

            const modal = document.getElementById('myModal');
            if (modal) {
                const modalCloseBtn = modal.querySelector('.modal-close-btn');
                if (modalCloseBtn) modalCloseBtn.onclick = () => { modal.style.display = 'none'; };
                window.onclick = (event) => { if (event.target == modal) modal.style.display = 'none'; };
            }

            // Only initialize charts if lossTrendChart canvas exists (dashboard page)
            if (document.getElementById('lossTrendChart')) {
                // Chart will be initialized by the specific page script
                const regionSelect = document.getElementById('regionSelect');
                if (regionSelect) {
                    regionSelect.addEventListener('change', (event) => {
                        if (typeof window.initializeCharts === 'function') {
                            window.initializeCharts(event.target.value);
                        }
                    });
                }
            }
        });
    </script>
    @stack('scripts')
</body>
</html>