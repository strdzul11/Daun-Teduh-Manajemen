<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/user_functions.php';

// Debug: Tampilkan informasi session
error_log("Session status: " . print_r($_SESSION, true));

// Jika user sudah login, redirect ke dashboard
if (isLoggedIn()) {
    header("Location: ../pages/dashboard.php");
    exit;
}

if (isset($_POST['login'])) {
    $username = cleanInput($_POST['username']);
    $password = $_POST['password'];

    // Debug: Tampilkan input
    error_log("Login attempt - Username: " . $username);
    error_log("Login attempt - Password: " . $password);

    // Debug: Cek koneksi database
    if (!$conn) {
        error_log("Database connection failed: " . mysqli_connect_error());
        die("Koneksi database gagal: " . mysqli_connect_error());
    }

    $query = "SELECT * FROM users WHERE username = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if ($user = mysqli_fetch_assoc($result)) {
        error_log("User found in database - ID: " . $user['id_user'] . ", Role: " . $user['role']);
        error_log("Stored password hash: " . $user['password_hash']);

        // Debug khusus untuk staff / kasir
        if ($user['role'] === 'kasir') {
            error_log("Kasir login attempt - Username: " . $username);
            error_log("Kasir password verification - Input: " . $password);
            error_log("Kasir stored hash: " . $user['password_hash']);
        }

        if (verifyPassword($password, $user['password_hash'])) {
            error_log("Password verification successful");
            $_SESSION['login'] = true;
            $_SESSION['user_id'] = $user['id_user'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['nama_lengkap'] = $user['nama_lengkap'];

            error_log("Session created: " . print_r($_SESSION, true));

            // Redirect ke loading page
            header("Location: ../pages/loading.php");
            exit;
        } else {
            error_log("Password verification failed");
            error_log("Input password: " . $password);
            error_log("Stored hash: " . $user['password_hash']);
        }
    } else {
        error_log("User not found in database");
    }
    $error = "Username atau password salah!";
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Inventori Kafe</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Comfortaa:wght@300..700&family=IBM+Plex+Mono:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        @font-face {
            font-family: "eFootball";
            src: url("../assets/font/eFootballSans-Regular.ttf");
        }

        body {
            margin: 0;
            padding: 0;
            font-family: 'Comfortaa', sans-serif;
            background-color: #f8f9fa;
            /* Fallback background */
            background-image: url('../assets/img/bgdark.png');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .login-page-container {
            display: flex;
            width: 100%;
            max-width: 900px;
            /* Adjust max-width as needed */
            border-radius: 10px;
            /* Sharp corners for neobrutalism */
            overflow: hidden;
            /* Hide overflow from border-radius */
            box-shadow: 4px 4px 0 #121;
            min-height: 600px;
            /* Minimum height */
            border: 4px solid #121;
        }

        .illustration-section {
            flex: 1;
            /* Takes up available space */
            /* background-color: #F06292; Pink color from the image */
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
            /* Align items to the bottom */
            padding: 10px;
        }

        .illustration-section .logo {
            position: absolute;
            top: 1rem;
            left: 2rem;
        }

        .illustration-section .logo img {
            max-height: 100px;
            /* Further increased logo size */
        }

        /* Placeholder for illustration */
        .illustration-section .illustration-placeholder {
            color: #fff;
            text-align: center;
            font-size: 1.2rem;
            opacity: 0.8;
            /* You would replace this with an actual illustration image or SVG */
        }

        .illustration-section .illustration-placeholder img {
            max-width: 100%;
            scale: 1.06;
            margin-top: .5rem;
            height: auto;
            width: auto;
            display: block;
            /* Ensures proper centering */
            margin: 0 auto;
            /* Centers the image */
        }

        .login-form-section {
            flex: 1;
            background: rgba(0, 0, 0, 0.18);
            padding: 40px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            color: white;
            font-family: "eFootball", sans-serif;
        }

        .login-form-section h2 {
            font-size: 2rem;
            margin-bottom: 2rem;
            color: white;
            font-weight: 700;
            text-align: center;
        }

        .form-main-content {
            flex-grow: 1;
            /* Make this section take up available space */
            margin-top: 40px;
            /* Push content down slightly */
        }

        .form-label {
            font-weight: 700;
            /* Keep bold */
            color: white;
            /* Ensure label is white */
            font-family: "eFootball", sans-serif;
            margin-bottom: 0.5rem;
            /* Add some space below label */
        }

        /* Input field styles */
        .form-control {
            border: 3px solid black;
            padding: 10px 30px 13px;
            /* Adjusted padding for rounded corners */
            border-radius: 9999px;
            /* Fully rounded */
            transition: border-color 0.3s ease;
            color: black;
            /* Keep input text readable against light background on focus */
            font-family: 'eFootball', sans-serif;
            /* Keep readable font for input value */
            height: 45px;
            /* Give input a defined height */
        }

        .form-control:focus {
            outline: none;
            /* Remove default outline */
            box-shadow: 2px 2px 0px rgba(0, 0, 0, 1);
            background-color: white;
            /* Keep background white or transparent on focus */
            border-color: black;
            /* Keep border black on focus */
        }

        .form-control:active {
            box-shadow: 2px 2px 0px rgba(0, 0, 0, 1);
            /* Box shadow on click */
        }

        /* Password wrapper and icon */
        .password-wrapper {
            position: relative;
        }

        .password-wrapper input {
            padding-right: 40px;
            /* Make space for the icon */
        }

        /* Hide native browser password reveal eye icons (like Microsoft Edge) */
        .password-wrapper input[type="password"]::-ms-reveal,
        .password-wrapper input[type="password"]::-ms-clear {
            display: none !important;
        }

        .password-wrapper i {
            position: absolute;
            top: 50%;
            right: 30px;
            font-size: 1.2rem;
            transform: translateY(-50%);
            cursor: pointer;
            color: #333;
            z-index: 2;
            display: none; /* Hide by default */
        }
        .password-wrapper input:focus + i,
        .password-wrapper input:active + i {
            display: block; /* Show on focus or active */
        }
        .password-wrapper input.has-value + i {
            display: block; /* Show if input has value (set by JS) */
        }

        .btn-login {
            height: 48px;
            box-sizing: border-box;
            border: 4px solid black;
            padding: 0 20px;
            /* Adjusted horizontal padding, vertical is handled by height */
            background-color: rgb(224, 224, 26);
            border-radius: 6px;
            font-size: 1.2rem;
            font-weight: 600;
            /* Keep a reasonable font-weight */
            text-transform: uppercase;
            /* Keep uppercase */
            letter-spacing: 0.5px;
            /* Keep letter spacing */
            color: black;
            /* Text color */
            transition: background-color 0.1s ease, box-shadow 0.1s ease;
        }

        .btn-login:hover {
            scale: 1.02;
            background-color: rgb(224, 224, 26);
            box-shadow: 2px 2px 0px rgba(0, 0, 0, 1);
            border: 4px solid black !important;
            color: #000;
            /* No transform on hover */
        }

        .btn-login:active {
            background-color: rgb(224, 224, 26);
            box-shadow: none;
            /* Optional: remove shadow on click */
        }

        .form-check-label {
            font-size: 0.9rem;
            color: #555;
        }

        .forgot-password,
        .signup-link {
            font-size: 0.9rem;
        }

        .forgot-password a,
        .signup-link a {
            color: #007bff;
            /* Or your accent color */
            text-decoration: none;
        }

        .forgot-password a:hover,
        .signup-link a:hover {
            text-decoration: underline;
        }

        .alert {
            border-radius: 5px;
            margin-bottom: 1.5rem;
        }

        /* Responsive adjustments */
        @media (max-width: 768px) {
            .login-page-container {
                flex-direction: column;
                /* Stack columns on smaller screens */
                min-height: auto;
            }

            .illustration-section {
                padding: 60px 20px;
                height: 200px;
                /* Give it a fixed height or adjust as needed */
            }

            .illustration-section .logo {
                position: static;
                margin-bottom: 20px;
            }

            .login-form-section {
                padding: 30px 20px;
            }

            .illustration-section .illustration-placeholder {
                /* Hide placeholder text on small screens if illustration is not crucial */
                display: none;
            }
        }

        .footer-text {
            text-align: center;
            margin-top: 20px;
            /* Add some space above the footer */
            color: white;
            /* Set text color to white */
            font-size: 0.9rem;
        }

        .footer-text .fa-heart {
            color: #e31b23;
            /* Red color for heart */
            margin: 0 5px;
        }

        /* Blur effect for SweetAlert backdrop */
        .swal2-container.swal2-backdrop-show {
            background-color: rgba(0, 0, 0, 0.2);
            backdrop-filter: blur(4px);
        }
    </style>
</head>

<body>
    <div class="login-page-container">
        <div class="illustration-section">
            <div class="logo">
                <img src="../assets/img/logo/logodt.png" alt="Logo">
            </div>
            <!-- Placeholder for the illustration -->
            <div class="illustration-placeholder">
                <!-- You would put your illustration image or SVG here -->
                <img src="../assets/img/tiga.png" alt="" srcset="">
            </div>
        </div>

        <div class="login-form-section">
            <div class="form-main-content">
                <h2 class="login-title">Login Inventori Kafe</h2>

                <form method="POST" action="" id="loginForm">
                    <div class="mb-3">
                        <label for="username" class="form-label">Username</label>
                        <input type="text" class="form-control" id="username" name="username"  autocomplete="off">
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <div class="password-wrapper">
                            <input type="password" class="form-control" id="password" name="password" >
                            <i class="bi bi-eye-slash" id="togglePassword"></i>
                        </div>
                    </div>
                    <button type="submit" name="login" class="btn btn-primary btn-login w-100">Login</button>
                </form>
            </div>

            <div class="footer-text">
                Made with <i class="fa-solid fa-heart fa-beat"></i> Daun Teduh 2025
            </div>
        </div>
    </div>

    <script>
        const toggleIcon = document.getElementById("togglePassword");
        const passwordInput = document.getElementById("password");
        const loginForm = document.getElementById("loginForm");
        const usernameInput = document.getElementById("username");

        function updateEyeIconVisibility() {
            if (passwordInput.value.length > 0) {
                passwordInput.classList.add('has-value');
            } else {
                passwordInput.classList.remove('has-value');
            }
        }

        if (toggleIcon && passwordInput) {
            toggleIcon.addEventListener("click", () => {
                const type = passwordInput.type === "password" ? "text" : "password";
                passwordInput.type = type;
                toggleIcon.classList.toggle("bi-eye-slash");
                toggleIcon.classList.toggle("bi-eye");
            });
            passwordInput.addEventListener('input', updateEyeIconVisibility);
            passwordInput.addEventListener('focus', updateEyeIconVisibility);
            passwordInput.addEventListener('blur', updateEyeIconVisibility);
            // Initial check
            updateEyeIconVisibility();
        }

        // SweetAlert untuk validasi kosong
        if (loginForm) {
            loginForm.addEventListener('submit', function(e) {
                if (usernameInput.value.trim() === '' || passwordInput.value.trim() === '') {
                    e.preventDefault();
                    Swal.fire({
                        icon: 'error',
                        title: 'Lengkapi Data!',
                        text: 'Username dan password harus diisi.',
                        timer: 1800,
                        showConfirmButton: false
                    });
                }
            });
        }
    </script>

    <?php if (isset($error)): ?>
    <script>
        Swal.fire({
            icon: 'error',
            title: 'Login Gagal',
            text: '<?php echo addslashes($error); ?>',
            timer: 1800,
            showConfirmButton: false
        });
    </script>
    <?php endif; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>