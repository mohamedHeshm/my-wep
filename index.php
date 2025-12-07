<?php
include 'data_manager.php';

if (isset($_SESSION['user_id'])) {
    header('Location: ' . ($_SESSION['user_role'] === 'host' ? 'host_dashboard.php' : 'traveler_dashboard.php'));
    exit;
}

$opportunities = getOpportunities();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <title>منصة الإقامة والتبادل الثقافي</title>

    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;700&display=swap" rel="stylesheet">

    <style>
        body {
            margin: 0;
            font-family: "Tajawal", sans-serif;
            background: #f8f2ea;
            color: #3b2e2a;
        }

        /* ------------------- HEADER ------------------- */
        header {
            background: #fff;
            padding: 20px 30px;
            border-bottom: 1px solid #ddd;
        }

        header .top {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        header h1 {
            margin: 0;
            font-size: 26px;
            color: #b76e3f;
            font-weight: 700;
        }

        nav ul {
            list-style: none;
            display: flex;
            gap: 15px;
            padding: 0;
        }

        nav a {
            text-decoration: none;
            color: #3b2e2a;
            font-weight: bold;
            padding: 8px 18px;
            border-radius: 10px;
            border: 2px solid #b76e3f;
        }

        nav a:hover {
            background: #b76e3f;
            color: #fff;
        }

        /* ------------------- HERO SECTION (like image) ------------------- */

        .hero-box {
            background: #fdf7f0;
            padding: 60px 20px;
            border-radius: 30px;
            width: 92%;
            margin: 35px auto;
            text-align: center;
        }

        .hero-box h2 {
            font-size: 40px;
            font-weight: bold;
            margin-bottom: 15px;
        }

        .hero-buttons a {
            padding: 12px 28px;
            font-size: 18px;
            border-radius: 12px;
            margin: 0 8px;
            text-decoration: none;
            font-weight: bold;
        }

        .btn-main {
            background: #b76e3f;
            color: #fff;
        }

        .btn-outline {
            border: 2px solid #b76e3f;
            color: #b76e3f;
        }

        .hero-features {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            margin-top: 45px;
        }

        .feature-card {
            background: #fff;
            padding: 25px;
            border-radius: 20px;
            text-align: center;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        .feature-card img {
            width: 55px;
            margin-bottom: 12px;
        }

        .feature-card h3 {
            margin: 10px 0;
            font-size: 20px;
        }

        .search-box {
            margin-top: 45px;
            background: #fff;
            padding: 20px;
            border-radius: 18px;
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            box-shadow: 0 5px 18px rgba(0, 0, 0, 0.15);
        }

        .search-box select,
        .search-box input {
            padding: 12px;
            flex: 1;
            border: 1px solid #ccc;
            border-radius: 10px;
            font-size: 16px;
        }

        .search-button {
            background: #b76e3f;
            color: #fff;
            padding: 12px 25px;
            border-radius: 12px;
            font-weight: bold;
            border: none;
            cursor: pointer;
        }

        /* ------------------- OPPORTUNITIES ------------------- */
        .container {
            width: 92%;
            margin: 30px auto;
        }

        .opportunity-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(270px, 1fr));
            gap: 25px;
        }

        .opportunity-card {
            background: #fff;
            border-radius: 15px;
            padding: 15px;
            box-shadow: 0 5px 12px rgba(0, 0, 0, .15);
            transition: .3s;
        }

        .opportunity-card:hover {
            transform: translateY(-5px);
        }

        .opportunity-card img {
            width: 100%;
            height: 170px;
            object-fit: cover;
            border-radius: 12px;
        }

        .opportunity-card h3 {
            margin: 10px 0;
            color: #b76e3f;
        }

        .apply-btn {
            background: #b76e3f;
            color: #fff;
            padding: 8px;
            display: block;
            text-align: center;
            border-radius: 10px;
            text-decoration: none;
            margin-top: 10px;
        }
    </style>
</head>

<body>

<header>
    <div class="top">
        <h1>منصة الإقامة والتبادل الثقافي</h1>
        <nav>
            <ul>
                <li><a href="login.php">تسجيل الدخول</a></li>
                <li><a href="register.php">إنشاء حساب</a></li>
            </ul>
        </nav>
    </div>
</header>

<!-- ===================== HERO SECTION ===================== -->

<div class="hero-box">

    <h2>اكتشف ثقافات جديدة مع مضيفين من حول العالم</h2>

    <div class="hero-buttons">
        <a href="find_host.php" class="btn-main">ابحث عن مضيف</a>
        <a href="register_host.php" class="btn-outline">كن مضيفًا</a>
    </div>

    <div class="hero-features">

        <div class="feature-card">
            <img src="https://cdn-icons-png.flaticon.com/512/3063/3063822.png">
            <h3>تجربة ثقافية</h3>
            <p>اندماج كامل مع عادات وتقاليد البلد.</p>
        </div>

        <div class="feature-card">
            <img src="https://cdn-icons-png.flaticon.com/512/1946/1946436.png">
            <h3>إقامات دافئة</h3>
            <p>إقامة مجانية مقابل المساعدة في المهام.</p>
        </div>

        <div class="feature-card">
            <img src="https://cdn-icons-png.flaticon.com/512/44/44386.png">
            <h3>مضيفون حول العالم</h3>
            <p>أكثر من 170 دولة متاحة للتجربة.</p>
        </div>

    </div>

    <div class="search-box">

        <input type="text" placeholder="إلى أين تريد الذهاب؟">

        <select>
            <option>نوع العمل</option>
        </select>

        <select>
            <option>مدة الإقامة</option>
        </select>

        <button class="search-button">بحث</button>
    </div>

</div>

<!-- ===================== OPPORTUNITIES SECTION ===================== -->

<div class="container">
    <h2>الفرص المتاحة (<?= count($opportunities) ?>)</h2>

    <?php if (empty($opportunities)): ?>
        <p>لا توجد فرص حالياً.</p>

    <?php else: ?>
        <div class="opportunity-grid">
            <?php foreach ($opportunities as $opp): ?>
                <div class="opportunity-card">
                    <?php
                    $image_src = !empty($opp['image_path']) ? $opp['image_path'] : 'placeholder.jpg';
                    ?>
                    <img src="<?= $image_src ?>" alt="<?= $opp['title'] ?>">

                    <h3><?= $opp['title'] ?></h3>
                    <p><strong>البلد: </strong><?= $opp['country'] ?></p>
                    <p><strong>المدة: </strong><?= $opp['duration'] ?> أسابيع</p>

                    <a href="login.php" class="apply-btn">انظر التفاصيل وقدّم طلبًا</a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

</body>
</html>
