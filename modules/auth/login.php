<?php
session_start();
require_once '../../config/config.php';
require_once '../../config/database.php';
require_once '../../includes/functions.php';

// Jika sudah login, redirect ke dashboard
if (isset($_SESSION['user_id'])) {
    redirect('dashboard');
    exit;
}

// Generate CSRF token jika belum ada
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = '';

// Ambil data setting madrasah untuk logo dan nama
$query = "SELECT * FROM setting_madrasah LIMIT 1";
$result = mysqli_query($conn, $query);
$settings = mysqli_fetch_assoc($result);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Validasi CSRF Token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = 'Invalid request. Please try again.';
    } else {
        $username = mysqli_real_escape_string($conn, trim($_POST['username']));
        $password = $_POST['password'];
        
        if (empty($username) || empty($password)) {
            $error = 'Username dan password harus diisi!';
        } else {
            // Cek user
            $query = "SELECT * FROM users WHERE username = '$username' AND status = 'aktif'";
            $result = mysqli_query($conn, $query);
            
            if (mysqli_num_rows($result) > 0) {
                $user = mysqli_fetch_assoc($result);
                
                // Cek apakah akun terkunci karena terlalu banyak percobaan login gagal
                if (!empty($user['locked_until']) && strtotime($user['locked_until']) > time()) {
                    $remaining_minutes = ceil((strtotime($user['locked_until']) - time()) / 60);
                    $error = "Akun terkunci karena terlalu banyak percobaan login gagal. Silakan coba lagi dalam {$remaining_minutes} menit.";
                } else {
                    // Reset locked_until jika sudah lewat waktu
                    if (!empty($user['locked_until']) && strtotime($user['locked_until']) <= time()) {
                        mysqli_query($conn, "UPDATE users SET login_attempts = 0, locked_until = NULL WHERE user_id = {$user['user_id']}");
                        $user['login_attempts'] = 0;
                    }
                    
                    // Verifikasi password
                    if (password_verify($password, $user['password'])) {
                        // Reset login attempts
                        mysqli_query($conn, "UPDATE users SET login_attempts = 0, locked_until = NULL, last_login = NOW() WHERE user_id = {$user['user_id']}");
                        
                        // Set session
                        $_SESSION['user_id'] = $user['user_id'];
                        $_SESSION['username'] = $user['username'];
                        $_SESSION['nama'] = $user['nama_lengkap'];
                        $_SESSION['role'] = $user['role'];
                        $_SESSION['login_success'] = true;
                        
                        // Regenerate session ID untuk keamanan
                        session_regenerate_id(true);
                        
                        redirect('dashboard');
                        exit;
                    } else {
                        // Password salah, tambah login attempts
                        $new_attempts = ($user['login_attempts'] ?? 0) + 1;
                        $max_attempts = 5;
                        $lock_minutes = 5;
                        
                        if ($new_attempts >= $max_attempts) {
                            $locked_until = date('Y-m-d H:i:s', strtotime("+{$lock_minutes} minutes"));
                            mysqli_query($conn, "UPDATE users SET login_attempts = $new_attempts, locked_until = '$locked_until' WHERE user_id = {$user['user_id']}");
                            $error = "Terlalu banyak percobaan login gagal. Akun terkunci selama {$lock_minutes} menit.";
                        } else {
                            mysqli_query($conn, "UPDATE users SET login_attempts = $new_attempts WHERE user_id = {$user['user_id']}");
                            $remaining_attempts = $max_attempts - $new_attempts;
                            $error = "Username atau password salah! Sisa percobaan: {$remaining_attempts}";
                        }
                    }
                }
            } else {
                $error = 'Username tidak ditemukan atau tidak aktif!';
            }
        }
    }
    
    // Generate CSRF token baru setelah submit
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Login - SiNora</title>

  <!-- Tailwind CSS -->
  <script src="https://cdn.tailwindcss.com"></script>
  
  <!-- Tailwind Config -->
  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            primary: {
              50: '#eef2ff',
              100: '#e0e7ff',
              200: '#c7d2fe',
              300: '#a5b4fc',
              400: '#818cf8',
              500: '#6366f1',
              600: '#4f46e5',
              700: '#4338ca',
              800: '#3730a3',
              900: '#312e81',
            }
          },
          animation: {
            'gradient': 'gradient 15s ease infinite',
            'float': 'float 6s ease-in-out infinite',
            'blob': 'blob 7s infinite',
            'glow': 'glow 2s ease-in-out infinite alternate',
            'shimmer': 'shimmer 2s linear infinite',
          },
          keyframes: {
            gradient: {
              '0%, 100%': { backgroundPosition: '0% 50%' },
              '50%': { backgroundPosition: '100% 50%' },
            },
            float: {
              '0%, 100%': { transform: 'translateY(0px)' },
              '50%': { transform: 'translateY(-20px)' },
            },
            blob: {
              '0%, 100%': { transform: 'translate(0px, 0px) scale(1)' },
              '33%': { transform: 'translate(30px, -50px) scale(1.1)' },
              '66%': { transform: 'translate(-20px, 20px) scale(0.9)' },
            },
            glow: {
              'from': { boxShadow: '0 0 20px rgba(99, 102, 241, 0.5)' },
              'to': { boxShadow: '0 0 30px rgba(99, 102, 241, 0.8), 0 0 40px rgba(99, 102, 241, 0.4)' },
            },
            shimmer: {
              '0%': { backgroundPosition: '-1000px 0' },
              '100%': { backgroundPosition: '1000px 0' },
            }
          }
        }
      }
    }
  </script>

  <!-- SweetAlert2 -->
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

  <!-- Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com"/>
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin/>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet"/>
  
  <!-- Lucide Icons -->
  <script src="https://unpkg.com/lucide@latest"></script>

  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }
    
    body {
      font-family: 'Plus Jakarta Sans', sans-serif;
      -webkit-font-smoothing: antialiased;
      -moz-osx-font-smoothing: grayscale;
    }

    /* Animated Gradient Background */
    .animated-gradient {
      background: linear-gradient(-45deg, #667eea 0%, #764ba2 25%, #f093fb 50%, #4facfe 75%, #00f2fe 100%);
      background-size: 400% 400%;
      animation: gradient 15s ease infinite;
    }

    /* Glass Morphism Card */
    .glass-card {
      background: rgba(255, 255, 255, 0.95);
      backdrop-filter: blur(30px) saturate(180%);
      -webkit-backdrop-filter: blur(30px) saturate(180%);
      border: 1px solid rgba(255, 255, 255, 0.3);
      box-shadow: 
        0 8px 32px 0 rgba(31, 38, 135, 0.15),
        0 20px 60px 0 rgba(99, 102, 241, 0.1),
        inset 0 0 0 1px rgba(255, 255, 255, 0.5);
    }

    /* Input Modern Style */
    .input-group {
      position: relative;
    }

    .input-modern {
      width: 100%;
      padding: 1rem 1rem 1rem 3.5rem;
      border: 2px solid #e2e8f0;
      border-radius: 1rem;
      font-size: 0.95rem;
      font-weight: 500;
      background: white;
      transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
      outline: none;
    }

    .input-modern:focus {
      border-color: #6366f1;
      background: #fefefe;
      box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.1);
      transform: translateY(-2px);
    }

    .input-modern:hover:not(:focus) {
      border-color: #cbd5e1;
    }

    .input-icon {
      position: absolute;
      left: 1.2rem;
      top: 50%;
      transform: translateY(-50%);
      color: #94a3b8;
      transition: all 0.3s;
      pointer-events: none;
    }

    .input-modern:focus ~ .input-icon {
      color: #6366f1;
      transform: translateY(-50%) scale(1.1);
    }

    /* Button with Gradient & Glow Effect */
    .btn-gradient {
      position: relative;
      width: 100%;
      padding: 1.1rem;
      border: none;
      border-radius: 1rem;
      font-size: 1rem;
      font-weight: 700;
      color: white;
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      box-shadow: 
        0 10px 30px rgba(102, 126, 234, 0.4),
        0 4px 12px rgba(118, 75, 162, 0.3);
      cursor: pointer;
      overflow: hidden;
      transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .btn-gradient::before {
      content: '';
      position: absolute;
      top: 0;
      left: -100%;
      width: 100%;
      height: 100%;
      background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
      transition: left 0.5s;
    }

    .btn-gradient:hover {
      transform: translateY(-3px);
      box-shadow: 
        0 15px 40px rgba(102, 126, 234, 0.5),
        0 8px 20px rgba(118, 75, 162, 0.4);
    }

    .btn-gradient:hover::before {
      left: 100%;
    }

    .btn-gradient:active {
      transform: translateY(-1px);
    }

    .btn-gradient:disabled {
      opacity: 0.7;
      cursor: not-allowed;
      transform: none;
    }

    /* Toggle Password Visibility */
    .toggle-password {
      position: absolute;
      right: 1rem;
      top: 50%;
      transform: translateY(-50%);
      padding: 0.5rem;
      border-radius: 0.5rem;
      color: #64748b;
      cursor: pointer;
      transition: all 0.2s;
      background: transparent;
      border: none;
    }

    .toggle-password:hover {
      background: #f1f5f9;
      color: #6366f1;
    }

    /* Caps Lock Warning */
    .caps-warning {
      display: none;
      margin-top: 0.5rem;
      padding: 0.75rem 1rem;
      background: linear-gradient(135deg, #fef2f2 0%, #fee2e2 100%);
      border-left: 4px solid #ef4444;
      border-radius: 0.75rem;
      font-size: 0.875rem;
      color: #dc2626;
      animation: slideDown 0.3s ease;
    }

    @keyframes slideDown {
      from {
        opacity: 0;
        transform: translateY(-10px);
      }
      to {
        opacity: 1;
        transform: translateY(0);
      }
    }

    /* Logo Badge with Glow */
    .logo-badge {
      width: 96px;
      height: 96px;
      border-radius: 2rem;
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      display: flex;
      align-items: center;
      justify-content: center;
      box-shadow: 
        0 20px 50px rgba(102, 126, 234, 0.4),
        0 10px 25px rgba(118, 75, 162, 0.3);
      animation: float 6s ease-in-out infinite;
    }

    /* Floating Blobs */
    .blob {
      position: absolute;
      border-radius: 40% 60% 70% 30% / 40% 50% 60% 50%;
      opacity: 0.6;
      filter: blur(60px);
      animation: blob 7s infinite;
    }

    .blob-1 {
      top: -10%;
      left: -10%;
      width: 400px;
      height: 400px;
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      animation-delay: 0s;
    }

    .blob-2 {
      bottom: -10%;
      right: -10%;
      width: 500px;
      height: 500px;
      background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
      animation-delay: -3s;
    }

    .blob-3 {
      top: 50%;
      left: 50%;
      width: 350px;
      height: 350px;
      background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
      animation-delay: -5s;
      transform: translate(-50%, -50%);
    }

    /* Checkbox Custom */
    .checkbox-custom {
      appearance: none;
      width: 1.25rem;
      height: 1.25rem;
      border: 2px solid #cbd5e1;
      border-radius: 0.375rem;
      cursor: pointer;
      transition: all 0.2s;
      position: relative;
    }

    .checkbox-custom:checked {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      border-color: #667eea;
    }

    .checkbox-custom:checked::after {
      content: '✓';
      position: absolute;
      top: 50%;
      left: 50%;
      transform: translate(-50%, -50%);
      color: white;
      font-size: 0.875rem;
      font-weight: bold;
    }

    /* Shimmer Loading Effect */
    .shimmer {
      background: linear-gradient(90deg, 
        rgba(255, 255, 255, 0) 0%, 
        rgba(255, 255, 255, 0.3) 50%, 
        rgba(255, 255, 255, 0) 100%
      );
      background-size: 1000px 100%;
      animation: shimmer 2s linear infinite;
    }

    /* Fade In Animation */
    .fade-in {
      animation: fadeIn 0.6s ease-out;
    }

    @keyframes fadeIn {
      from {
        opacity: 0;
        transform: translateY(20px);
      }
      to {
        opacity: 1;
        transform: translateY(0);
      }
    }

    /* Security Badge */
    .security-badge {
      display: inline-flex;
      align-items: center;
      gap: 0.5rem;
      padding: 0.5rem 1rem;
      background: linear-gradient(135deg, #e0e7ff 0%, #e0f2fe 100%);
      border-radius: 2rem;
      font-size: 0.75rem;
      font-weight: 600;
      color: #4338ca;
      border: 1px solid rgba(99, 102, 241, 0.2);
    }

    /* Responsive */
    @media (max-width: 640px) {
      .glass-card {
        margin: 1rem;
      }
      
      .blob {
        filter: blur(40px);
      }
    }
  </style>
</head>

<body class="min-h-screen animated-gradient overflow-hidden">
  
  <!-- Floating Blobs Background -->
  <div class="blob blob-1"></div>
  <div class="blob blob-2"></div>
  <div class="blob blob-3"></div>

  <!-- Main Container -->
  <div class="relative z-10 min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-md fade-in">
      
      <!-- Login Card -->
      <div class="glass-card rounded-3xl p-8 md:p-10">
        
        <!-- Header Section -->
        <div class="text-center mb-8">
          <!-- Logo -->
          <div class="flex justify-center mb-6">
            <?php if ($settings && !empty($settings['logo'])): ?>
              <div class="logo-badge">
                <img src="<?php echo url('uploads/' . $settings['logo']); ?>" 
                     alt="Logo" 
                     class="w-16 h-16 object-contain"
                     loading="eager">
              </div>
            <?php else: ?>
              <div class="logo-badge">
                <i data-lucide="shield-check" class="w-12 h-12 text-white"></i>
              </div>
            <?php endif; ?>
          </div>
          
          <!-- Title -->
          <h1 class="text-3xl font-bold bg-gradient-to-r from-primary-600 to-purple-600 bg-clip-text text-transparent mb-2">
            Selamat Datang
          </h1>
          <p class="text-gray-700 font-semibold text-lg">
            <?php echo $settings ? htmlspecialchars($settings['nama_madrasah'] ?? 'SiNora') : 'SiNora'; ?>
          </p>
          <p class="text-gray-500 text-sm mt-1">Sistem Informasi Notulen Rapat</p>
        </div>

        <!-- Login Form -->
        <form method="POST" id="loginForm" class="space-y-5" autocomplete="on">
          <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
          
          <!-- Username Input -->
          <div>
            <label for="username" class="block text-sm font-bold text-gray-700 mb-2">
              Username
            </label>
            <div class="input-group">
              <input 
                type="text" 
                id="username" 
                name="username" 
                class="input-modern" 
                placeholder="Masukkan username Anda"
                autocomplete="username"
                required
                autofocus
              />
              <span class="input-icon">
                <i data-lucide="user" class="w-5 h-5"></i>
              </span>
            </div>
          </div>

          <!-- Password Input -->
          <div>
            <label for="password" class="block text-sm font-bold text-gray-700 mb-2">
              Password
            </label>
            <div class="input-group">
              <input 
                type="password" 
                id="password" 
                name="password" 
                class="input-modern pr-12" 
                placeholder="Masukkan password Anda"
                autocomplete="current-password"
                required
              />
              <span class="input-icon">
                <i data-lucide="lock" class="w-5 h-5"></i>
              </span>
              <button type="button" class="toggle-password" onclick="togglePassword()" tabindex="-1">
                <i data-lucide="eye" id="eyeOpen" class="w-5 h-5"></i>
                <i data-lucide="eye-off" id="eyeClosed" class="w-5 h-5 hidden"></i>
              </button>
            </div>
            
            <!-- Caps Lock Warning -->
            <div id="capsWarning" class="caps-warning">
              <i data-lucide="alert-triangle" class="w-4 h-4 inline mr-2"></i>
              <span class="font-semibold">Caps Lock aktif!</span> Pastikan penulisan password benar.
            </div>
          </div>

          <!-- Remember Me -->
          <div class="flex items-center justify-between">
            <label class="flex items-center gap-2 cursor-pointer group">
              <input type="checkbox" class="checkbox-custom">
              <span class="text-sm font-medium text-gray-600 group-hover:text-gray-800 transition-colors">
                Ingat saya
              </span>
            </label>
          </div>

          <!-- Submit Button -->
          <button type="submit" class="btn-gradient" id="submitBtn">
            <span class="flex items-center justify-center gap-2">
              <i data-lucide="log-in" class="w-5 h-5"></i>
              <span>Masuk ke Dashboard</span>
            </span>
          </button>
        </form>

        <!-- Security Info -->
        <div class="mt-8 pt-6 border-t border-gray-200">
          <div class="flex justify-center">
            <div class="security-badge">
              <i data-lucide="shield" class="w-4 h-4"></i>
              <span>Dilindungi SSL & Enkripsi</span>
            </div>
          </div>
        </div>

        <!-- Footer -->
        <div class="text-center mt-6">
          <p class="text-xs text-gray-500">
            &copy; <?php echo date('Y'); ?> SiNora. Semua hak dilindungi.
          </p>
        </div>
      </div>

      <!-- Help Text -->
      <div class="text-center mt-6">
        <p class="text-sm text-white/90 font-medium drop-shadow-lg">
          Butuh bantuan? Hubungi <span class="font-bold">Administrator</span>
        </p>
      </div>
    </div>
  </div>

  <script>
    // Initialize Lucide Icons
    if (typeof lucide !== 'undefined') {
      lucide.createIcons();
    }

    // Show Error Alert
    <?php if ($error): ?>
    Swal.fire({
      icon: 'error',
      title: 'Login Gagal!',
      text: '<?php echo addslashes($error); ?>',
      confirmButtonText: 'Coba Lagi',
      confirmButtonColor: '#667eea',
      backdrop: `rgba(102, 126, 234, 0.2)`,
      customClass: {
        popup: 'rounded-3xl',
        confirmButton: 'rounded-xl px-8 font-bold'
      }
    });
    <?php endif; ?>

    // Toggle Password Visibility
    function togglePassword() {
      const password = document.getElementById('password');
      const eyeOpen = document.getElementById('eyeOpen');
      const eyeClosed = document.getElementById('eyeClosed');
      
      if (password.type === 'password') {
        password.type = 'text';
        eyeOpen.classList.add('hidden');
        eyeClosed.classList.remove('hidden');
      } else {
        password.type = 'password';
        eyeOpen.classList.remove('hidden');
        eyeClosed.classList.add('hidden');
      }
      
      lucide.createIcons();
    }

    // Caps Lock Detection
    const passwordInput = document.getElementById('password');
    const capsWarning = document.getElementById('capsWarning');

    ['keydown', 'keyup'].forEach(eventType => {
      passwordInput.addEventListener(eventType, (e) => {
        const isCapsLock = e.getModifierState && e.getModifierState('CapsLock');
        capsWarning.style.display = isCapsLock ? 'block' : 'none';
        if (isCapsLock && typeof lucide !== 'undefined') {
          lucide.createIcons();
        }
      });
    });

    // Form Submit with Loading State
    const loginForm = document.getElementById('loginForm');
    const submitBtn = document.getElementById('submitBtn');
    let isSubmitting = false;

    loginForm.addEventListener('submit', function(e) {
      if (isSubmitting) {
        e.preventDefault();
        return;
      }

      isSubmitting = true;
      submitBtn.disabled = true;
      submitBtn.innerHTML = `
        <span class="flex items-center justify-center gap-2 shimmer">
          <i data-lucide="loader-2" class="w-5 h-5 animate-spin"></i>
          <span>Memproses...</span>
        </span>
      `;
      
      if (typeof lucide !== 'undefined') {
        lucide.createIcons();
      }
    });

    // Auto Focus Username
    window.addEventListener('load', () => {
      document.getElementById('username').focus();
    });

    // Input Animation on Focus
    const inputs = document.querySelectorAll('.input-modern');
    inputs.forEach(input => {
      input.addEventListener('focus', function() {
        this.parentElement.style.transition = 'transform 0.3s ease';
        this.parentElement.style.transform = 'scale(1.02)';
      });
      
      input.addEventListener('blur', function() {
        this.parentElement.style.transform = 'scale(1)';
      });
    });

    // Prevent Copy-Paste on Password (Optional)
    /*
    passwordInput.addEventListener('paste', (e) => {
      e.preventDefault();
      Swal.fire({
        icon: 'info',
        title: 'Paste Dinonaktifkan',
        text: 'Untuk keamanan, paste tidak diperbolehkan pada field password',
        timer: 2000,
        showConfirmButton: false
      });
    });
    */

    // Check for URL Parameters
    const urlParams = new URLSearchParams(window.location.search);
    
    if (urlParams.get('timeout') === '1') {
      Swal.fire({
        icon: 'warning',
        title: 'Sesi Berakhir',
        text: 'Sesi Anda telah berakhir. Silakan login kembali.',
        confirmButtonColor: '#667eea'
      });
      window.history.replaceState({}, document.title, window.location.pathname);
    }
    
    if (urlParams.get('logout') === 'success') {
      Swal.fire({
        icon: 'success',
        title: 'Logout Berhasil',
        text: 'Anda telah keluar dari sistem.',
        timer: 2000,
        showConfirmButton: false
      });
      window.history.replaceState({}, document.title, window.location.pathname);
    }

    // Network Status Monitor
    window.addEventListener('offline', () => {
      Swal.fire({
        icon: 'error',
        title: 'Tidak Ada Koneksi',
        text: 'Koneksi internet terputus. Silakan periksa koneksi Anda.',
        confirmButtonColor: '#667eea',
        allowOutsideClick: false
      });
    });

    window.addEventListener('online', () => {
      Swal.fire({
        icon: 'success',
        title: 'Koneksi Kembali',
        text: 'Koneksi internet telah pulih.',
        timer: 2000,
        showConfirmButton: false
      });
    });

    // Console Welcome Message
    console.log('%c🚀 SiNora Login v2.0', 'color: #667eea; font-size: 20px; font-weight: bold;');
    console.log('%cPowered by Modern UI Design', 'color: #764ba2; font-size: 12px;');
  </script>
</body>
</html>