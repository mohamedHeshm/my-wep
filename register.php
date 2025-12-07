<?php
include 'data_manager.php';

$success = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $name = htmlspecialchars($_POST['name'] ?? '');
    $email = htmlspecialchars($_POST['email'] ?? '');
    $password = htmlspecialchars($_POST['password'] ?? '');
    $role = htmlspecialchars($_POST['role'] ?? 'traveler');

    if (!$name || !$email || !$password) {
        $error = "برجاء ملء جميع البيانات.";
    } else {
        $users = getUsers();

        if (isset($users[$email])) {
            $error = "هذا البريد مستخدم بالفعل.";
        } else {

            // إضافة المستخدم الجديد
            $users[$email] = [
                "name" => $name,
                "password" => $password,
                "role" => $role
            ];

            saveUsers($users);

            $success = "تم إنشاء الحساب بنجاح! يمكنك تسجيل الدخول الآن.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<title>إنشاء حساب</title>

<style>
    body {
        margin: 0;
        font-family: "Tajawal", sans-serif;
        background: linear-gradient(145deg, #d9a066, #f7d7b0, #c88f4a);
        height: 100vh;
        display: flex;
        justify-content: center;
        align-items: center;
    }

    .container {
        display: flex;
        justify-content: space-between;
        align-items: center;
        width: 90%;
        max-width: 1200px;
    }

    .form-box {
        width: 45%;
        background: #fffaf2;
        padding: 25px 30px;
        border-radius: 20px;
        box-shadow: 0 8px 20px rgba(0,0,0,0.15);
    }

    h1 {
        text-align: center;
        color: #4d2e00;
        margin-bottom: 20px;
    }

    label {
        font-weight: bold;
        color: #5a3a0a;
        display: block;
        margin-bottom: 5px;
    }

    input, select {
        width: 100%;
        padding: 12px;
        border-radius: 8px;
        border: 1px solid #d8c3a5;
        margin-bottom: 15px;
        font-size: 16px;
        outline: none;
    }

    .btn-register {
        width: 100%;
        padding: 12px;
        background: #4d2e00;
        color: #fff;
        border: none;
        border-radius: 10px;
        font-size: 18px;
        cursor: pointer;
        margin-bottom: 10px;
    }

    .btn-back {
        display: block;
        width: 100%;
        text-align: center;
        padding: 12px;
        background: #c88f4a;
        color: #fff;
        border-radius: 10px;
        text-decoration: none;
        font-size: 17px;
    }

    .success {
        color: green;
        text-align: center;
        font-weight: bold;
        margin-bottom: 10px;
    }

    .error {
        color: red;
        text-align: center;
        font-weight: bold;
        margin-bottom: 10px;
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
</style>

</head>
<body>

<div class="container">

    <div class="form-box">

        <h1>إنشاء حساب جديد</h1>

        <?php if ($success): ?>
            <p class="success"><?= $success ?></p>
        <?php endif; ?>

        <?php if ($error): ?>
            <p class="error"><?= $error ?></p>
        <?php endif; ?>

        <form action="register.php" method="POST">

            <label>الاسم الكامل</label>
            <input type="text" name="name" required>

            <label>البريد الإلكتروني</label>
            <input type="email" name="email" required>

            <label>كلمة المرور</label>
            <input type="password" name="password" required>

            <label>نوع الحساب</label>
            <select name="role">
                <option value="traveler">مسافر</option>
                <option value="host">مضيف</option>
            </select>

            <button class="btn-register">إنشاء الحساب</button>

            <a href="login.php" class="btn-back">العودة لتسجيل الدخول</a>

        </form>
    </div>

    <div class="right-box">
        <img src="pngtree-teacher-teaching-young-high-tech-male-teacher-various-subjects-learning-education-png-image_11324933.png" alt="register image">
    </div>

</div>

</body>
</html>
