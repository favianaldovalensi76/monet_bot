<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Monnet Intelligence</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet">
    <style>
        
        /* Definisi warna kustom dengan merah Telkom Indonesia */
        :root {
            --telkom-red: #EE2E24;
            /* Merah Telkom Indonesia */
            --telkom-red-dark: #D4281E;
            /* Sedikit lebih gelap untuk hover */
            --telkom-red-light: #FF5A52;
            /* Sedikit lebih terang untuk aksen */
            --text-dark: #1A202C;
            /* Hampir hitam */
            --text-muted: #6B7280;
            /* Abu-abu sedang */
            --bg-page: #F8FAFC;
            /* Latar belakang halaman umum */
            --card-bg: #FFFFFF;
            /* Latar belakang kartu/form */
            --border-color: #E2E8F0;
            /* Garis pembatas ringan */
            --shadow-light: rgba(0, 0, 0, 0.05) 0px 1px 2px 0px;
            --shadow-md: rgba(0, 0, 0, 0.1) 0px 4px 6px -1px, rgba(0, 0, 0, 0.06) 0px 2px 4px -1px;
        }

        body {
            font-family: 'Inter', sans-serif;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
            color: var(--text-dark);
            /* Background image styles */
            /* --- PERBAIKAN PENTING DI SINI --- */
            background-image: url('/photo_2025-07-16_14-05-00.jpg'); /* GUNAKAN NAMA FILE YANG BARU DAN SLASH DI DEPAN */
            /* --- AKHIR PERBAIKAN --- */
            background-size: cover; /* Ensures the image covers the entire background */
            background-position: center; /* Centers the background image */
            background-repeat: no-repeat; /* Prevents the image from repeating */
            background-attachment: fixed; /* Keeps the background fixed when scrolling */
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 1rem; /* p-4 in Tailwind is 1rem */
        }

        /* Animations */
        @keyframes fadeIn {
            from {
                opacity: 0;
            }

            to {
                opacity: 1;
            }
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }

            to {
                transform: translateY(0);
            }
        }

        .animate-fade-in-up {
            animation: fadeInUp 0.6s ease-out forwards;
        }

        /* Custom form elements */
        .form-input {
            width: 100%;
            padding: 0.75rem 1rem;
            /* py-3 px-4, sedikit lebih besar */
            border-width: 1px;
            border-color: var(--border-color);
            border-radius: 0.5rem;
            /* rounded-lg */
            color: var(--text-dark);
            background-color: #F9FAFB;
            /* Sedikit off-white */
            transition: all 0.2s ease-in-out;
        }

        .form-input::placeholder {
            color: var(--text-muted);
        }

        .form-input:focus {
            outline: none;
            box-shadow: 0 0 0 3px rgba(238, 46, 36, 0.3);
            /* ring-2 dengan opasitas dari merah Telkom */
            border-color: var(--telkom-red);
        }
        .btn-primary {
            background-color: var(--telkom-red);
            color: white;
            font-weight: 600;
            /* semibold */
            padding: 0.75rem 1.5rem;
            /* py-3 px-6, lebih besar untuk tombol utama */
            border-radius: 0.75rem;
            /* rounded-xl */
            transition: all 0.2s ease-in-out;
            box-shadow: var(--shadow-md);
            text-transform: uppercase;
            /* Agar lebih menonjol */
            letter-spacing: 0.025em;
        }

        .btn-primary:hover {
            background-color: var(--telkom-red-dark);
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
        }

        /* Shadow 3xl (lebih kuat) */
        .shadow-3xl {
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }

        /* Link di bawah form */
        .text-link {
            color: var(--telkom-red);
            font-weight: 500;
            text-decoration: none;
            transition: color 0.2s ease-in-out;
        }

        .text-link:hover {
            color: var(--telkom-red-dark);
            text-decoration: underline;
        }
    </style>
</head>

<body>
    <div class="bg-white rounded-2xl shadow-3xl p-8 md:p-10 max-w-md w-full animate-fade-in-up">
        <div class="text-center mb-8">
            <h1 class="text-4xl font-extrabold text-gray-900 tracking-tight">Monnet <span
                    style="color: var(--telkom-red);">Hub</span></h1>
            <p class="text-gray-600 mt-2 text-lg">Platform Monitoring Jaringan</p>
        </div>

        {{-- PERBAIKAN PENTING DI SINI: method="POST", action="{{ route('login') }}", dan @csrf --}}
        <form method="POST" action="{{ route('login') }}">
            @csrf {{-- Ini akan menambahkan token CSRF tersembunyi untuk keamanan Laravel --}}

            <div class="mb-5">
                <label for="email" class="form-group-label">Email</label>
                <input type="email" id="email" name="email" class="form-input @error('email') border-red-500 @enderror"
                    placeholder="Masukkan email Anda" value="{{ old('email') }}" required autofocus>
                @error('email')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>
            <div class="mb-6">
                <label for="password" class="form-group-label">Kata Sandi</label>
                <input type="password" id="password" name="password" class="form-input @error('password') border-red-500 @enderror"
                    placeholder="Masukkan kata sandi Anda" required>
                @error('password')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit" class="btn-primary w-full text-lg py-3">
                Masuk ke Dashboard
            </button>

            <div class="text-center mt-6">
                {{-- Menggunakan route helper untuk link yang benar --}}
                <a href="{{ route('password.request') }}" class="text-sm text-link">Lupa Kata Sandi Anda?</a>
                <span class="mx-3 text-gray-400">|</span>
                <a href="{{ route('register') }}"
                    class="text-sm text-gray-600 hover:text-red-700 hover:underline transition duration-200">Daftar Akun
                    Baru (Hanya Admin)</a>
            </div>
        </form>
    </div>
</body>

</html>