<?php
include 'data_manager.php';

if (isset($_SESSION['user_id'])) {
    header('Location: ' . ($_SESSION['user_role'] === 'host' ? 'host_dashboard.php' : 'traveler_dashboard.php'));
    exit;
}

$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = htmlspecialchars($_POST['email'] ?? '');
    $password = htmlspecialchars($_POST['password'] ?? '');

    $users = getUsers();
    $user = $users[$email] ?? null;

    if ($user && $user['password'] === $password) {
        $_SESSION['user_id'] = $email;
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['user_name'] = $user['name'];

        header('Location: ' . ($user['role'] === 'host' ? 'host_dashboard.php' : 'traveler_dashboard.php'));
        exit;
    } else {
        $error = "البريد الإلكتروني أو كلمة المرور غير صحيحة.";
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<title>تسجيل الدخول</title>

<style>
    body {
        margin: 0;
        font-family: "Tajawal", sans-serif;
        background: linear-gradient(145deg, #d9a066, #f7d7b0, #c88f4a);
        height: 100vh;
        display: flex;
        justify-content: center;
        align-items: center;
        overflow: hidden;
    }

    .container {
        display: flex;
        justify-content: space-between;
        align-items: center;
        width: 90%;
        max-width: 1200px;
    }

    .left-box {
        width: 45%;
        color: #4d2e00;
    }

    .left-box h1 {
        font-size: 52px;
        margin: 0 0 10px;
    }

    .left-box p {
        font-size: 20px;
        margin-bottom: 25px;
        color: #4d2e00;
    }

    .form-box {
        background: #fffaf2;
        padding: 25px 30px;
        border-radius: 20px;
        box-shadow: 0 8px 20px rgba(0,0,0,0.15);
        width: 100%;
    }

    label {
        font-weight: bold;
        color: #5a3a0a;
        margin-bottom: 5px;
        display: block;
    }

    input {
        width: 100%;
        padding: 12px;
        border-radius: 8px;
        border: 1px solid #d8c3a5;
        margin-bottom: 15px;
        font-size: 16px;
        outline: none;
    }

    .options {
        display: flex;
        justify-content: space-between;
        font-size: 14px;
        margin-bottom: 15px;
    }

    .options a {
        text-decoration: none;
        color: #5a3a0a;
    }

    .btn-login {
        width: 100%;
        padding: 12px;
        background: #4d2e00;
        color: #fff;
        border: none;
        border-radius: 10px;
        font-size: 18px;
        cursor: pointer;
        margin-bottom: 15px;
    }

    .btn-google {
        width: 100%;
        padding: 12px;
        background: #ffffff;
        border: 1px solid #4d2e00;
        border-radius: 10px;
        font-size: 16px;
        cursor: pointer;
        margin-bottom: 15px;
    }

    .btn-google img {
        width: 18px;
        vertical-align: middle;
        margin-left: 8px;
    }

    .btn-create {
           width: 100%;
        padding: 12px;
        background: #aa6c0fff;
        color: #fff;
        border: none;
        border-radius: 10px;
        font-size: 18px;
        cursor: pointer;
        margin-bottom: 15px;
    }

    .btn-create:hover {
        background: #a97432;
    }

    .right-box {
        width: 45%;
        display: flex;
        justify-content: center;
    }

    .right-box img {
        width: 420px;
        border-radius: 10px;
    }

    .error {
        color: #ff5252;
        margin-bottom: 10px;
        font-weight: bold;
    }
</style>

</head>
<body>

<div class="container">

    <div class="left-box">
        <h1>تسجيل الدخول</h1>
        <p>مرحباً بعودتك! تابع رحلتك الثقافية.</p>

        <?php if ($error): ?>
            <p class="error"><?= $error ?></p>
        <?php endif; ?>

        <div class="form-box">
            <form action="login.php" method="POST">

                <label>البريد الإلكتروني</label>
                <input type="email" name="email" required>

                <label>كلمة المرور</label>
                <input type="password" name="password" required>

                <div class="options">
                    <label style="display:flex;align-items:center;">
                        <input type="checkbox" style="width:15px;margin-left:5px;"> تذكرني
                    </label>
                    <a href="#">نسيت كلمة المرور؟</a>
                </div>

                <button class="btn-login">تسجيل الدخول</button>

                <button type="button" class="btn-google">
                    <img src="https://www.svgrepo.com/show/475656/google-color.svg">
                    الدخول باستخدام Google
                </button>

                <a href="register.php" class="btn-create">إنشاء حساب جديد</a>

            </form>
        </div>
    </div>

    <div class="right-box">
        <img src="pngtree-programmer-computer-3d-character-cartoon-three-dimensional-cute-profession-png-image_11362833.png" alt="login image">
    </div>

</div>

</body>
</html>
