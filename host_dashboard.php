<?php
include 'data_manager.php';
checkAuth('host');

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];
$success_message = '';
$error_message = '';

$users = getUsers();
$current_user = $users[$user_id]; 

// --- معالجة النماذج (PHP Code الأصلي) ---
if (isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    $phone = htmlspecialchars($_POST['phone'] ?? '');
    if (!empty($phone) && !preg_match('/^[0-9+() -]+$/', $phone)) {
        $error_message = "❌ يرجى إدخال رقم هاتف صحيح.";
    } else {
        $current_user['phone'] = $phone;
        $users[$user_id] = $current_user;
        saveUsers($users);
        $success_message = "✅ تم تحديث رقم الهاتف والمعلومات الشخصية بنجاح.";
    }
}

if (isset($_POST['action']) && $_POST['action'] === 'delete_opportunity') {
    $opportunity_id = htmlspecialchars($_POST['opportunity_id'] ?? '');
    $opportunities = getOpportunities();
    $requests = getRequests();
    $opportunity_deleted = false;
    foreach ($opportunities as $key => $opp) {
        if ($opp['id'] === $opportunity_id && $opp['host_id'] === $user_id) {
            if (isset($opp['image_path']) && file_exists($opp['image_path'])) unlink($opp['image_path']);
            unset($opportunities[$key]);
            $opportunity_deleted = true;
            break;
        }
    }
    if ($opportunity_deleted) {
        saveOpportunities(array_values($opportunities));
        $requests_to_keep = array_filter($requests, fn($r) => $r['opportunity_id'] !== $opportunity_id);
        saveRequests($requests_to_keep);
        $success_message = "🗑️ تم حذف الفرصة وجميع الطلبات المرتبطة بها بنجاح.";
    } else {
        $error_message = "❌ فشل حذف الفرصة أو أنك لا تملك صلاحية حذفها.";
    }
}

if (isset($_POST['action']) && $_POST['action'] === 'add_opportunity') {
    $title = htmlspecialchars($_POST['title'] ?? '');
    $country = htmlspecialchars($_POST['country'] ?? '');
    $duration = (int)($_POST['duration'] ?? 0);
    $image_path = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        $file_tmp = $_FILES['image']['tmp_name'];
        $file_name = uniqid('opp_') . '_' . basename($_FILES['image']['name']);
        $destination = $upload_dir . $file_name;
        if (move_uploaded_file($file_tmp, $destination)) $image_path = $destination;
        else $error_message = "❌ فشل تحميل الصورة، يرجى المحاولة مرة أخرى.";
    }
    if ($title && $duration > 0 && empty($error_message)) {
        $opportunities = getOpportunities();
        $opportunities[] = [
            'id' => uniqid(),
            'host_id' => $user_id,
            'title' => $title,
            'country' => $country,
            'duration' => $duration,
            'image_path' => $image_path
        ];
        saveOpportunities($opportunities);
        $success_message = "✅ تم نشر الفرصة بنجاح: " . $title;
    }
}

if (isset($_POST['action']) && in_array($_POST['action'], ['accept', 'reject'])) {
    $request_id = htmlspecialchars($_POST['request_id'] ?? '');
    $new_status = ($_POST['action'] === 'accept' ? 'مقبول' : 'مرفوض');
    $requests = getRequests();
    if (isset($requests[$request_id]) && $requests[$request_id]['host_id'] === $user_id) {
        $requests[$request_id]['status'] = $new_status;
        saveRequests($requests);
        $success_message = "✅ تم تحديث حالة الطلب إلى " . $new_status;
    }
}

// --- تحضير البيانات ---
$all_opportunities = getOpportunities();
$opportunity_map = [];
foreach ($all_opportunities as $opp) $opportunity_map[$opp['id']] = $opp;
$host_opportunities = array_filter($all_opportunities, fn($o) => $o['host_id'] === $user_id);
$all_requests = getRequests();
$host_requests = array_filter($all_requests, fn($r) => $r['host_id'] === $user_id);

// --- حساب الإحصائيات للوحة القيادة ---
$pending_requests_count = 0;
$confirmed_travelers_count = 0;
foreach ($host_requests as $req) {
    if ($req['status'] === 'قيد الانتظار') {
        $pending_requests_count++;
    } elseif ($req['status'] === 'مقبول') {
        $confirmed_travelers_count++;
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>لوحة المضيف - CulturaWay</title>
<link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet"="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
    :root {
        --bg-cream: #fcf6ee;
        --text-dark-brown: #3b2e25;
        --accent-brown: #a06b45;
        --light-brown: #e8dcc6;
        --card-bg: #ffffff;
        --shadow: 0 2px 8px rgba(0,0,0,0.06);
    }

    body {
        margin: 0;
        font-family: "Tajawal", sans-serif;
        background-color: var(--bg-cream);
        color: var(--text-dark-brown);
        line-height: 1.6;
    }

    /* HEADER */
    header {
        padding: 25px 6%;
        display: flex;
        justify-content: space-between;
        align-items: center;
        background: var(--bg-cream);
    }

    header .logo {
        font-weight: 800;
        font-size: 26px;
    }

    nav a {
        text-decoration: none;
        color: var(--text-dark-brown);
        margin-left: 30px;
        font-weight: 500;
        font-size: 15px;
    }

    nav a:hover {
        color: var(--accent-brown);
    }

    /* HERO */
    .container {
        width: 88%;
        max-width: 1200px;
        margin: auto;
    }

    .hero-title {
        font-size: 42px;
        font-weight: 800;
        margin-bottom: 8px;
    }

    .hero-subtitle {
        font-size: 17px;
        color: #634a3c;
        margin-bottom: 40px;
    }

    /* STATS */
    .stats-grid {
        display: flex;
        gap: 20px;
    }

    .stat-card {
        background: var(--card-bg);
        padding: 20px 30px;
        border-radius: 18px;
        box-shadow: var(--shadow);
        display: flex;
        align-items: center;
        width: 270px;
    }

    .stat-icon {
        width: 55px;
        height: 55px;
        background: var(--light-brown);
        border-radius: 50%;
        display: flex;
        justify-content: center;
        align-items: center;
        font-size: 23px;
        margin-left: 18px;
    }

    .stat-content h3 {
        margin: 0;
        font-size: 19px;
        font-weight: 700;
    }

    .stat-content p {
        margin: 0;
        font-size: 14px;
        color: var(--accent-brown);
    }

    /* SECTION TITLES */
    .section-heading {
        font-size: 30px;
        font-weight: 700;
        margin: 45px 0 20px;
    }

    /* CARDS */
    .cards-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: 20px;
    }

    .styled-card {
        background: #fff;
        border-radius: 15px;
        padding: 18px;
        box-shadow: var(--shadow);
        transition: 0.2s;
    }

    .styled-card:hover {
        box-shadow: 0 4px 10px rgba(0,0,0,0.12);
    }

    /* REQUEST APPLICANT CARD */
    .applicant-header {
        display: flex;
        align-items: center;
        margin-bottom: 10px;
    }

    .applicant-img {
        width: 62px;
        height: 62px;
        border-radius: 50%;
        object-fit: cover;
        margin-left: 12px;
        border: 2px solid var(--light-brown);
    }

    .applicant-info h3 {
        margin: 0;
        font-size: 18px;
    }

    .applicant-info p {
        margin: 2px 0 0;
        font-size: 13px;
        color: #6a5e58;
    }

    .card-actions button {
        padding: 10px;
        font-size: 13px;
    }

    .cta-button {
        background: var(--accent-brown);
        color: #fff;
        border-radius: 10px;
        font-size: 15px;
        font-weight: 700;
        padding: 13px;
        border: none;
        cursor: pointer;
        width: 100%;
        transition: 0.3s;
    }

    .cta-button.reject {
        background: transparent;
        border: 2px solid #ccc;
        color: #555;
    }

    .cta-button:hover {
        background: #8b5836;
    }

    /* OPPORTUNITY CARDS */
    .opp-img {
        width: 100%;
        height: 150px;
        border-radius: 12px;
        object-fit: cover;
        margin-bottom: 10px;
    }

    /* SMALL MESSAGE STYLES */
    .message {
        padding: 12px;
        font-size: 14px;
        border-radius: 10px;
        font-weight: bold;
}
</style>

</head>
<body>

<header>
    <h1 class="logo">CulturaWay</h1>
    <nav>
        <a href="#">لوحة التحكم</a>
        <a href="#">المتطوعون</a>
        <a href="#">الرسائل</a>
        <a href="#">الحساب</a>
        <a href="logout.php" style="color: var(--accent-brown);">تسجيل الخروج</a>
    </nav>
</header>

<div class="container">
    <?php if($success_message): ?><div class="message success-message"><?= $success_message ?></div><?php endif; ?>
    <?php if($error_message): ?><div class="message error-message"><?= $error_message ?></div><?php endif; ?>

    <div>
        <h1 class="hero-title">لوحة تحكم المضيف</h1>
        <p class="hero-subtitle">مرحباً بعودتك، <?= $user_name ?>. قم بإدارة طلبات التطوع وفرصك المدرجة.</p>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-file-import"></i>
            </div>
            <div class="stat-content">
                <h3>طلبات معلقة</h3>
                <p><?= $pending_requests_count ?> طلبات جديدة</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-user-check"></i>
            </div>
            <div class="stat-content">
                <h3>المتطوعون لدي</h3>
                <p><?= $confirmed_travelers_count ?> مسافرين مؤكدين</p>
            </div>
        </div>
    </div>

    <h2 class="section-heading">طلبات التطوع المعلقة</h2>
    <div class="cards-grid">
        <?php 
        $has_pending = false;
        foreach($host_requests as $id=>$req):
            if($req['status'] !== 'قيد الانتظار') continue;
            $has_pending = true;
            $traveler = $users[$req['traveler_id']]??['name'=>'مسافر غير معروف','nationality'=>'غير محدد','bio'=>'لا يوجد'];
            $opp_details = $opportunity_map[$req['opportunity_id']]??['title'=>$req['opportunity_title']];
            // استخدام صورة افتراضية للمسافر (يمكنك إضافة حقل صورة للمستخدمين لاحقاً)
            $traveler_img = 'placeholder_user.jpg'; // تأكد من وجود صورة بهذا الاسم
        ?>
            <div class="styled-card">
                <div class="applicant-header">
                    <img src="<?= $traveler_img ?>" alt="<?= $traveler['name'] ?>" class="applicant-img">
                    <div class="applicant-info">
                        <h3><?= $traveler['name'] ?></h3>
                        <p><?= htmlspecialchars($traveler['nationality']) ?></p>
                    </div>
                </div>
                <div class="card-details">
                    <h4>الفرصة المقدم عليها:</h4>
                    <p><strong><?= $opp_details['title'] ?></strong></p>
                    <p style="font-size: 14px; color: #666; margin-top: 10px;">
                        "<?= mb_strimwidth(htmlspecialchars($traveler['bio']), 0, 60, "...") ?>"
                    </p>
                </div>
                <div class="card-actions">
                    <form method="POST" style="flex:1;">
                        <input type="hidden" name="action" value="accept">
                        <input type="hidden" name="request_id" value="<?= $id ?>">
                        <button type="submit" class="cta-button" style="width:100%">قبول الطلب</button>
                    </form>
                    <form method="POST" style="flex:1;">
                        <input type="hidden" name="action" value="reject">
                        <input type="hidden" name="request_id" value="<?= $id ?>">
                        <button type="submit" class="cta-button reject" style="width:100%">رفض</button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
        <?php if(!$has_pending): ?>
            <p style="grid-column: 1/-1; text-align: center; color: #777;">لا توجد طلبات معلقة حالياً.</p>
        <?php endif; ?>
    </div>

    <hr style="border: none; border-top: 1px solid #e0d0b8; margin: 50px 0;">

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 30px;">
        
        <div class="content-box">
            <h2><i class="fas fa-user-edit"></i> تحديث بياناتك</h2>
            <form method="POST">
                <input type="hidden" name="action" value="update_profile">
                <label>رقم الهاتف:</label>
                <input type="text" name="phone" placeholder="+966501234567" value="<?= htmlspecialchars($current_user['phone'] ?? '') ?>" required>
                <button type="submit" class="cta-button">حفظ التغييرات</button>
            </form>
        </div>

        <div class="content-box">
            <h2><i class="fas fa-plus-circle"></i> إضافة فرصة جديدة</h2>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="add_opportunity">
                <label>عنوان الفرصة:</label><input type="text" name="title" required>
                <div style="display: flex; gap: 15px;">
                    <div style="flex:1;"><label>البلد:</label><input type="text" name="country" required></div>
                    <div style="flex:1;"><label>المدة (أسابيع):</label><input type="number" name="duration" min="1" required></div>
                </div>
                <label>صورة المكان:</label><input type="file" name="image" accept="image/*" required style="padding: 10px; background: white;">
                <button type="submit" class="cta-button">نشر الفرصة</button>
            </form>
        </div>
    </div>

    <h2 class="section-heading" style="margin-top: 40px;">فرصك المنشورة (<?= count($host_opportunities) ?>)</h2>
    <div class="cards-grid">
        <?php foreach($host_opportunities as $opp): 
            $image_src = !empty($opp['image_path'])?$opp['image_path']:'placeholder.jpg'; ?>
            <div class="styled-card">
                <img src="<?= $image_src ?>" alt="<?= $opp['title'] ?>" class="opp-img">
                <div class="card-details">
                    <h3 style="margin-top: 0;"><?= $opp['title'] ?></h3>
                    <p style="margin: 5px 0;"><i class="fas fa-map-marker-alt" style="color:var(--accent-brown)"></i> <?= $opp['country'] ?></p>
                    <p style="margin: 5px 0;"><i class="fas fa-clock" style="color:var(--accent-brown)"></i> <?= $opp['duration'] ?> أسابيع</p>
                </div>
                <form method="POST" onsubmit="return confirm('هل أنت متأكد من حذف الفرصة؟ سيتم حذف جميع الطلبات المرتبطة بها.');" style="margin-top: auto;">
                    <input type="hidden" name="action" value="delete_opportunity">
                    <input type="hidden" name="opportunity_id" value="<?= $opp['id'] ?>">
                    <button type="submit" class="cta-button reject" style="width:100%; color: #dc3545; border-color: #dc3545;">حذف الفرصة</button>
                </form>
            </div>
        <?php endforeach; ?>
    </div>
    
    <h2 class="section-heading" style="margin-top: 50px; font-size: 24px;">سجل الطلبات السابقة</h2>
     <div class="cards-grid">
        <?php 
        foreach($host_requests as $id=>$req):
            if($req['status'] === 'قيد الانتظار') continue;
             $traveler = $users[$req['traveler_id']]??['name'=>'مسافر غير معروف'];
             $opp_details = $opportunity_map[$req['opportunity_id']]??['title'=>$req['opportunity_title']];
             $status_color = ($req['status']==='مقبول' ? '#28a745' : '#dc3545');
        ?>
         <div class="styled-card" style="background: #fffcf5;">
             <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                 <h3 style="margin:0; font-size: 18px;"><?= $traveler['name'] ?></h3>
                 <span style="background:<?= $status_color ?>20; color:<?= $status_color ?>; padding: 5px 10px; border-radius: 10px; font-weight: bold; font-size: 14px;"><?= $req['status'] ?></span>
             </div>
             <p style="margin: 5px 0; font-size: 14px;">على فرصة: <strong><?= $opp_details['title'] ?></strong></p>
         </div>
        <?php endforeach; ?>
     </div>

</div>

</body>
</html>