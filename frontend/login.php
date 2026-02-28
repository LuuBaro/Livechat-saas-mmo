<?php
require_once 'config/database.php';

// If already logged in, redirect to dashboard
if (Auth::isLoggedIn()) {
    redirect('pages/dashboard.php');
}

$error = '';
$success = '';

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    
    if (empty($email) || empty($password)) {
        $error = 'Vui lòng nhập đầy đủ email và mật khẩu';
    } else {
        if (Auth::login($email, $password)) {
            redirect('pages/dashboard.php');
        } else {
            $error = 'Email hoặc mật khẩu không đúng';
        }
    }
}
?>
<!DOCTYPE html>
<html class="light" lang="vi">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <title>Đăng nhập Hệ thống | Live Chat SaaS</title>
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@300;400;500;600;700;800&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght@100..700,0..1&display=swap" rel="stylesheet"/>
    <script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: {
                        "primary": "#137fec",
                        "background-light": "#f6f7f8",
                        "background-dark": "#101922",
                    },
                    fontFamily: {
                        "display": ["Manrope", "sans-serif"]
                    },
                    borderRadius: {
                        "DEFAULT": "0.25rem",
                        "lg": "0.5rem",
                        "xl": "0.75rem",
                        "full": "9999px"
                    },
                },
            },
        }
    </script>
    <style>
        body {
            font-family: 'Manrope', sans-serif;
        }
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
        }
    </style>
</head>
<body class="bg-background-light dark:bg-background-dark font-display min-h-screen flex flex-col">
<!-- Top Navigation / Language Selector -->
<header class="flex items-center justify-between whitespace-nowrap border-b border-solid border-[#f0f2f4] dark:border-[#2d3748] px-6 lg:px-10 py-3 bg-white dark:bg-[#1a2632] z-10">
    <div class="flex items-center gap-3 text-[#111418] dark:text-white">
        <div class="size-8 text-primary">
            <svg fill="none" viewbox="0 0 48 48" xmlns="http://www.w3.org/2000/svg">
                <g clip-path="url(#clip0_6_330)">
                    <path clip-rule="evenodd" d="M24 0.757355L47.2426 24L24 47.2426L0.757355 24L24 0.757355ZM21 35.7574V12.2426L9.24264 24L21 35.7574Z" fill="currentColor" fill-rule="evenodd"></path>
                </g>
                <defs>
                    <clippath id="clip0_6_330"><rect fill="white" height="48" width="48"></rect></clippath>
                </defs>
            </svg>
        </div>
        <h2 class="text-[#111418] dark:text-white text-lg font-bold leading-tight tracking-[-0.015em]">Live Chat SaaS</h2>
    </div>
    <div class="flex gap-2">
        <div class="relative group">
            <button class="flex min-w-[120px] cursor-pointer items-center justify-between overflow-hidden rounded-lg h-10 px-4 bg-primary text-white text-sm font-bold leading-normal tracking-[0.015em] transition-all hover:bg-primary/90">
                <span class="truncate">Tiếng Việt</span>
                <span class="material-symbols-outlined text-[20px]">expand_more</span>
            </button>
        </div>
    </div>
</header>

<main class="flex-grow flex items-center justify-center p-4 lg:p-0">
    <div class="flex w-full max-w-[1200px] bg-white dark:bg-[#1a2632] shadow-2xl rounded-2xl overflow-hidden min-h-[700px]">
        <!-- Illustration Column (Left) -->
        <div class="hidden lg:flex flex-1 bg-primary/5 dark:bg-primary/10 items-center justify-center p-12 relative overflow-hidden">
            <div class="absolute top-0 left-0 w-full h-full opacity-10 pointer-events-none">
                <svg height="100%" width="100%" xmlns="http://www.w3.org/2000/svg">
                    <defs>
                        <pattern height="40" id="grid" patternunits="userSpaceOnUse" width="40">
                            <path d="M 40 0 L 0 0 0 40" fill="none" stroke="currentColor" stroke-width="0.5"></path>
                        </pattern>
                    </defs>
                    <rect fill="url(#grid)" height="100%" width="100%"></rect>
                </svg>
            </div>
            <div class="relative z-10 flex flex-col items-center text-center max-w-md">
                <div class="mb-8 p-6 bg-white dark:bg-background-dark rounded-3xl shadow-lg border border-primary/10">
                    <img alt="Customer Support" class="w-full h-auto rounded-xl object-cover" src="https://images.unsplash.com/photo-1556742049-0cfed4f6a45d?w=500&q=80"/>
                </div>
                <h2 class="text-2xl font-extrabold text-[#111418] dark:text-white mb-4">Kết nối khách hàng tức thì</h2>
                <p class="text-[#617589] dark:text-[#a0aec0] text-base leading-relaxed">
                    Hệ thống quản lý hội thoại đa kênh, giúp doanh nghiệp nâng cao trải nghiệm người dùng và tăng tỷ lệ chuyển đổi.
                </p>
            </div>
            <div class="absolute bottom-10 left-10 w-24 h-24 bg-primary/20 rounded-full blur-2xl"></div>
            <div class="absolute top-20 right-10 w-32 h-32 bg-primary/10 rounded-full blur-3xl"></div>
        </div>

        <!-- Login Form Column (Right) -->
        <div class="flex-1 flex flex-col justify-center px-8 py-12 lg:px-20">
            <div class="w-full max-w-[400px] mx-auto">
                <!-- Headline Section -->
                <div class="mb-10 text-center lg:text-left">
                    <h1 class="text-[#111418] dark:text-white text-[32px] font-extrabold leading-tight pb-2">Chào mừng quay trở lại</h1>
                    <p class="text-[#617589] dark:text-[#a0aec0] text-base font-normal">Đăng nhập hệ thống để quản lý hội thoại khách hàng</p>
                </div>

                <!-- Error/Success Messages -->
                <?php if ($error): ?>
                <div class="mb-6 p-4 bg-red-50 border border-red-200 rounded-lg">
                    <p class="text-red-600 text-sm"><?php echo htmlspecialchars($error); ?></p>
                </div>
                <?php endif; ?>

                <?php if ($success): ?>
                <div class="mb-6 p-4 bg-green-50 border border-green-200 rounded-lg">
                    <p class="text-green-600 text-sm"><?php echo htmlspecialchars($success); ?></p>
                </div>
                <?php endif; ?>

                <!-- Login Form -->
                <form method="POST" action="" class="space-y-6">
                    <!-- Email Field -->
                    <div class="flex flex-col gap-2">
                        <label class="text-[#111418] dark:text-white text-base font-medium">Địa chỉ Email</label>
                        <div class="relative">
                            <span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-[#617589]">mail</span>
                            <input 
                                name="email"
                                type="email" 
                                required
                                value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                                class="form-input flex w-full rounded-lg text-[#111418] dark:text-white focus:outline-0 focus:ring-2 focus:ring-primary/20 border border-[#dbe0e6] dark:border-[#2d3748] bg-white dark:bg-background-dark focus:border-primary h-14 placeholder:text-[#617589] pl-12 pr-4 text-base font-normal" 
                                placeholder="name@company.com"
                            />
                        </div>
                    </div>

                    <!-- Password Field -->
                    <div class="flex flex-col gap-2">
                        <div class="flex justify-between items-center">
                            <label class="text-[#111418] dark:text-white text-base font-medium">Mật khẩu</label>
                            <a class="text-primary text-sm font-semibold hover:underline" href="#">Quên mật khẩu?</a>
                        </div>
                        <div class="flex w-full items-stretch rounded-lg">
                            <div class="relative flex-grow">
                                <span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-[#617589]">lock</span>
                                <input 
                                    name="password"
                                    type="password" 
                                    required
                                    id="password-input"
                                    class="form-input flex w-full rounded-l-lg text-[#111418] dark:text-white focus:outline-0 focus:ring-2 focus:ring-primary/20 border border-[#dbe0e6] dark:border-[#2d3748] bg-white dark:bg-background-dark focus:border-primary h-14 placeholder:text-[#617589] pl-12 pr-2 text-base font-normal" 
                                    placeholder="••••••••"
                                />
                            </div>
                            <button 
                                type="button"
                                onclick="togglePassword()"
                                class="text-[#617589] flex border border-l-0 border-[#dbe0e6] dark:border-[#2d3748] bg-white dark:bg-background-dark items-center justify-center px-4 rounded-r-lg hover:text-primary transition-colors"
                            >
                                <span class="material-symbols-outlined" id="password-icon">visibility</span>
                            </button>
                        </div>
                    </div>

                    <!-- Remember Me -->
                    <div class="flex items-center gap-2 px-1">
                        <input class="w-4 h-4 rounded border-[#dbe0e6] text-primary focus:ring-primary" id="remember" name="remember" type="checkbox"/>
                        <label class="text-sm text-[#617589] dark:text-[#a0aec0]" for="remember">Ghi nhớ đăng nhập</label>
                    </div>

                    <!-- Login Button -->
                    <button 
                        type="submit"
                        class="w-full flex cursor-pointer items-center justify-center overflow-hidden rounded-xl h-14 px-4 bg-primary text-white text-base font-bold leading-normal tracking-[0.015em] hover:bg-primary/90 transition-all shadow-lg shadow-primary/20 active:scale-[0.98]"
                    >
                        <span class="truncate">Đăng nhập</span>
                    </button>
                </form>

                <!-- Divider -->
                <div class="relative my-8">
                    <div class="absolute inset-0 flex items-center">
                        <div class="w-full border-t border-[#f0f2f4] dark:border-[#2d3748]"></div>
                    </div>
                    <div class="relative flex justify-center text-sm">
                        <span class="px-2 bg-white dark:bg-[#1a2632] text-[#617589]">Hoặc tiếp tục với</span>
                    </div>
                </div>

                <!-- Social/SSO Options -->
                <div class="grid grid-cols-2 gap-4">
                    <button class="flex items-center justify-center gap-2 h-12 rounded-lg border border-[#dbe0e6] dark:border-[#2d3748] hover:bg-gray-50 dark:hover:bg-white/5 transition-colors">
                        <img alt="Google" class="w-5 h-5" src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 48 48'%3E%3Cpath fill='%234285F4' d='M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z'/%3E%3Cpath fill='%2334A853' d='M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z'/%3E%3Cpath fill='%23FBBC05' d='M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z'/%3E%3Cpath fill='%23EA4335' d='M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z'/%3E%3C/svg%3E"/>
                        <span class="text-sm font-semibold text-[#111418] dark:text-white">Google</span>
                    </button>
                    <button class="flex items-center justify-center gap-2 h-12 rounded-lg border border-[#dbe0e6] dark:border-[#2d3748] hover:bg-gray-50 dark:hover:bg-white/5 transition-colors">
                        <span class="material-symbols-outlined text-[#1877F2]">social_leaderboard</span>
                        <span class="text-sm font-semibold text-[#111418] dark:text-white">Facebook</span>
                    </button>
                </div>

                <!-- Footer Help -->
                <p class="mt-10 text-center text-sm text-[#617589] dark:text-[#a0aec0]">
                    Bạn chưa có tài khoản? 
                    <a class="text-primary font-bold hover:underline" href="#">Yêu cầu demo</a>
                </p>

                <!-- Demo Accounts Info -->
                <div class="mt-8 p-4 bg-blue-50 dark:bg-blue-900/20 rounded-lg border border-blue-200 dark:border-blue-800">
                    <p class="text-sm font-semibold text-blue-900 dark:text-blue-200 mb-2">📝 Tài khoản demo:</p>
                    <div class="text-xs text-blue-700 dark:text-blue-300 space-y-1">
                        <p><strong>Admin:</strong> admin@livechat.com / Admin@123</p>
                        <p><strong>Owner:</strong> owner1@company.com / Owner@123</p>
                        <p><strong>Agent:</strong> agent1@genzfashion.com / Agent@123</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- Global Footer -->
<footer class="p-6 text-center">
    <div class="flex flex-wrap justify-center gap-6 text-sm text-[#617589] dark:text-[#a0aec0]">
        <a class="hover:text-primary" href="#">Điều khoản dịch vụ</a>
        <a class="hover:text-primary" href="#">Chính sách bảo mật</a>
        <a class="hover:text-primary" href="#">Hỗ trợ</a>
        <span class="hidden md:inline">|</span>
        <span>© 2024 Live Chat SaaS Corp. All rights reserved.</span>
    </div>
</footer>

<script>
function togglePassword() {
    const input = document.getElementById('password-input');
    const icon = document.getElementById('password-icon');
    
    if (input.type === 'password') {
        input.type = 'text';
        icon.textContent = 'visibility_off';
    } else {
        input.type = 'password';
        icon.textContent = 'visibility';
    }
}
</script>
</body>
</html>
