
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Jika sudah login, arahkan sesuai role
if (!empty($_SESSION["id_user"])) {
    $role = $_SESSION["role"] ?? "";

    if ($role === "admin") {
        header("Location: admin/index.php");
        exit;
    } elseif ($role === "karyawan") {
        header("Location: karyawan/dashboard.php");
        exit;
    } elseif ($role === "penyewa") {
        header("Location: penyewa/dashboard.php");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - SaVi Ride</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 25px;
            background: linear-gradient(135deg, #eaf3ff, #fff0f6);
            color: #26334a;
        }

        .login-container {
            width: 100%;
            max-width: 440px;
            background: white;
            padding: 42px;
            border-radius: 22px;
            box-shadow: 0 12px 40px rgba(57, 121, 207, .12);
        }

        .logo {
            text-align: center;
            color: #3979cf;
            font-size: 28px;
            font-weight: 800;
            margin-bottom: 8px;
        }

        .logo span {
            color: #ef8eb8;
        }

        .subtitle {
            text-align: center;
            color: #68758a;
            font-size: 13px;
            margin-bottom: 30px;
        }

        h2 {
            font-size: 22px;
            margin-bottom: 7px;
        }

        .description {
            font-size: 13px;
            color: #68758a;
            margin-bottom: 25px;
        }

        .form-group {
            margin-bottom: 19px;
        }

        label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        input {
            width: 100%;
            padding: 13px 15px;
            border: 1px solid #e8edf5;
            border-radius: 10px;
            outline: none;
            font-size: 13px;
        }

        input:focus {
            border-color: #3979cf;
            box-shadow: 0 0 0 3px rgba(57, 121, 207, .1);
        }

        .btn-login {
            width: 100%;
            border: none;
            border-radius: 10px;
            padding: 14px;
            background: #3979cf;
            color: white;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            transition: .2s;
        }

        .btn-login:hover {
            background: #245da9;
        }

        .register-link {
            text-align: center;
            margin-top: 20px;
            color: #68758a;
            font-size: 13px;
        }

        .register-link a {
            color: #df6d9f;
            font-weight: 600;
            text-decoration: none;
        }

        .register-link a:hover {
            color: #245da9;
        }

        .back {
            display: block;
            text-align: center;
            margin-top: 18px;
            color: #df6d9f;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
        }

        .back:hover {
            color: #245da9;
        }

        @media(max-width: 480px) {
            .login-container {
                padding: 30px 23px;
            }
        }
    </style>
</head>

<body>
    <main class="login-container">
        <div class="logo">SaVi<span>Ride</span></div>
        <p class="subtitle">Padang Rental Bike</p>

        <h2>Selamat Datang!</h2>
        <p class="description">
            Silakan masuk ke akun SaVi Ride untuk melanjutkan.
        </p>

        <form action="actions/login.php" method="POST">
            <div class="form-group">
                <label for="email">Email</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="Masukkan email"
                    required
                >
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Masukkan password"
                    required
                >
            </div>

            <button type="submit" class="btn-login">
                Masuk Sekarang
            </button>
        </form>

        <div class="register-link">
            Belum punya akun?
            <a href="register.php">Daftar sekarang</a>
        </div>

        <a href="index.html" class="back">
            Kembali ke Beranda
        </a>
    </main>
</body>
</html>
