<?php
// traveler_dashboard_v2.php
include 'data_manager.php';
checkAuth('traveler');

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];
$success_message = '';
$error_message = '';

$users = getUsers();
$current_user = $users[$user_id] ?? [
    'bio' => '',
    'address' => '',
    'nationality' => '',
    'skills' => '',
];

if (isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    $current_user['bio'] = htmlspecialchars($_POST['bio'] ?? '');
    $current_user['address'] = htmlspecialchars($_POST['address'] ?? '');
    $current_user['nationality'] = htmlspecialchars($_POST['nationality'] ?? '');
    $current_user['skills'] = htmlspecialchars($_POST['skills'] ?? '');
    $users[$user_id] = $current_user;
    saveUsers($users);
    $success_message = "✅ تم تحديث ملفك الشخصي بنجاح.";
}

if (isset($_POST['action']) && $_POST['action'] === 'request_opportunity') {
    $opportunity_id = htmlspecialchars($_POST['opportunity_id'] ?? '');
    $opportunity_title = htmlspecialchars($_POST['opportunity_title'] ?? '');
    $host_id = htmlspecialchars($_POST['host_id'] ?? '');
    if ($opportunity_id && $host_id) {
        $requests = getRequests();
        $new_request_id = uniqid('req_');
        $requests[$new_request_id] = [
            'id' => $new_request_id,
            'traveler_id' => $user_id,
            'host_id' => $host_id,
            'opportunity_id' => $opportunity_id,
            'opportunity_title' => $opportunity_title,
            'status' => 'قيد الانتظار'
        ];
        saveRequests($requests);
        $success_message = "✅ تم إرسال طلبك للفرصة: " . $opportunity_title;
    } else {
        $error_message = "❌ بيانات غير كاملة لإرسال الطلب.";
    }
}

if (isset($_POST['action']) && $_POST['action'] === 'cancel_request') {
    $request_id = htmlspecialchars($_POST['request_id'] ?? '');
    $requests = getRequests();
    if (isset($requests[$request_id]) && $requests[$request_id]['traveler_id'] === $user_id) {
        $opportunity_title = $requests[$request_id]['opportunity_title'];
        unset($requests[$request_id]);
        saveRequests($requests);
        $success_message = "🗑 تم إلغاء طلبك بنجاح للفرصة: " . $opportunity_title;
    } else {
        $error_message = "❌ فشل إلغاء الطلب أو أنك لا تملك صلاحية إلغائه.";
    }
}

$all_requests = getRequests();
$traveler_requests = array_filter($all_requests, fn($r) => $r['traveler_id'] === $user_id);
$requests_status = [];
$requests_data_map = [];
foreach ($traveler_requests as $id => $req) {
    $requests_status[$req['opportunity_id']] = $req['status'];
    $requests_data_map[$req['opportunity_id']] = array_merge(['request_id' => $id], $req);
}

$all_opportunities = getOpportunities();
$opportunities = array_reverse($all_opportunities);
$opportunity_map = [];
foreach ($all_opportunities as $opp) $opportunity_map[$opp['id']] = $opp;

$search_query = htmlspecialchars($_GET['search'] ?? '');
if (!empty($search_query)) {
    $opportunities = array_filter($opportunities, fn($opp) =>
        mb_stripos($opp['title'], $search_query) !== false || mb_stripos($opp['country'], $search_query) !== false
    );
}

// Some aggregate data for top stats (dummy-safe calculations)
$trips_count = $current_user['trips'] ?? 2; // fallback
$countries_count = $current_user['countries_visited'] ?? 6;
$requests_count = count($traveler_requests);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<title>لوحة المسافر</title>
<link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;700;900&display=swap" rel="stylesheet">
<meta name="viewport" content="width=device-width,initial-scale=1">
<style>
:root{
    --bg:#f6eadf;
    --panel:#fff5ee;
    --card:#fff;
    --muted:#7b6f62;
    --accent:#b87333;
    --dark:#3b2f2a;
}
*{box-sizing:border-box}
body{
    margin:0;
    font-family:'Tajawal', sans-serif;
    background: var(--bg);
    color:var(--dark);
    -webkit-font-smoothing:antialiased;
    -moz-osx-font-smoothing:grayscale;
}
header{
    background: linear-gradient(0deg, rgba(0,0,0,0.06), rgba(255,255,255,0.02));
    padding:30px 5%;
    display:flex;
    align-items:center;
    justify-content:space-between;
    position:sticky;
    top:0;
    z-index:20;
}
.header-left h1{
    margin:0;
    font-size:40px;
    font-weight:900;
    letter-spacing:1px;
}
.header-right nav a{
    margin-left:18px;
    text-decoration:none;
    color:var(--dark);
    font-weight:700;
    padding:8px 14px;
    border-radius:10px;
    background: rgba(255,255,255,0.6);
}
.container{
    width:92%;
    margin:26px auto 80px auto;
    display:grid;
    grid-template-columns: 1fr 360px;
    gap:30px;
    align-items:start;
}

/* Left main column */
.left-column{
    display:block;
}

/* top stats panel matches image layout */
.top-panel{
    background:var(--panel);
    padding:22px;
    border-radius:14px;
    display:flex;
    gap:16px;
    align-items:center;
    box-shadow: 0 12px 30px rgba(43,32,24,0.06);
    margin-bottom:26px;
}
.stat{
    background: var(--card);
    padding:18px 20px;
    border-radius:12px;
    flex:1;
    display:flex;
    gap:14px;
    align-items:center;
    min-height:80px;
}
.stat .icon{
    width:64px;
    height:64px;
    background:linear-gradient(180deg, rgba(184,115,51,0.08), rgba(184,115,51,0.02));
    border-radius:12px;
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:28px;
    color:var(--accent);
}
.stat h3{ margin:0; font-size:28px; }
.stat p{ margin:0; color:var(--muted); font-size:14px; }

/* Favorite Hosts section */
.favorite-section{
    margin-top:8px;
}
.favorite-section h2{
    margin:12px 0 18px 0;
    font-size:40px;
    font-weight:900;
}
.host-grid{
    display:grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap:18px;
    align-items:start;
}
.host-card{
    background:var(--card);
    border-radius:12px;
    padding:16px;
    text-align:center;
    box-shadow:0 10px 25px rgba(43,32,24,0.06);
}
.host-image{
    width:150px;
    height:150px;
    border-radius:50%;
    object-fit:cover;
    margin:0 auto 14px auto;
    display:block;
    border:8px solid rgba(0,0,0,0.02);
}
.host-card h3{ margin:0; font-size:20px; font-weight:800; }
.host-card p{ margin:6px 0 0 0; color:var(--muted); }

/* Right column - big circular profile & button */
.right-column{
    display:flex;
    flex-direction:column;
    align-items:center;
    gap:20px;
}
.hero-circle{
    width:300px;
    height:300px;
    border-radius:50%;
    overflow:hidden;
    background:var(--card);
    display:flex;
    align-items:center;
    justify-content:center;
    box-shadow:0 12px 30px rgba(43,32,24,0.06);
}
.hero-circle img{
    width:100%;
    height:100%;
    object-fit:cover;
}
.find-btn{
    background:var(--accent);
    color:#fff;
    padding:16px 36px;
    border-radius:14px;
    border:none;
    font-size:20px;
    font-weight:900;
    cursor:pointer;
    box-shadow:0 8px 20px rgba(184,115,51,0.18);
}
.find-btn:hover{ transform:translateY(-3px); }

/* Glass boxes for the rest (profile, requests, opportunities) */
.glass-box{
    background:linear-gradient(180deg, rgba(255,255,255,0.85), rgba(255,255,255,0.95));
    padding:18px;
    border-radius:14px;
    box-shadow:0 8px 24px rgba(43,32,24,0.04);
    margin-top:22px;
}
.profile-form input, .profile-form textarea, .profile-form label { width:100%; display:block; margin-bottom:10px; padding:10px; border-radius:10px; border:1px solid rgba(0,0,0,0.06); background:transparent; }
.cta-button { background:var(--accent); color:#fff; padding:10px 18px; border-radius:10px; border:none; cursor:pointer; font-weight:800; }
.success-message { background: #baffb3; color:#000; padding:10px; border-radius:10px; margin-bottom:12px; }
.error-message { background: #ffb3b3; color:#000; padding:10px; border-radius:10px; margin-bottom:12px; }

/* opportunity grid */
.opportunity-grid{ display:grid; grid-template-columns: repeat(auto-fit,minmax(240px,1fr)); gap:16px; margin-top:12px; }
.opportunity-card{ background:var(--card); border-radius:12px; padding:12px; box-shadow:0 8px 24px rgba(43,32,24,0.04); }
.opportunity-card img{ width:100%; height:140px; object-fit:cover; border-radius:10px; display:block; margin-bottom:10px; }
.request-card img{ width:100%; height:120px; object-fit:cover; border-radius:10px; display:block; margin-bottom:10px; }

/* responsive */
@media (max-width:980px){
    .container{ grid-template-columns: 1fr; }
    .right-column{ order: -1; flex-direction:row; justify-content:space-between; width:100%; }
    .hero-circle{ width:140px;height:140px; }
}
</style>
</head>
<body>

<header>
    <div class="header-left">
        <h1>Traveler Dashboard</h1>
        <div style="color:var(--muted); margin-top:6px; font-weight:700; font-size:15px;">مرحباً، <?= htmlspecialchars($user_name) ?> (مسافر)</div>
    </div>
    <div class="header-right">
        <nav>
            <a href="traveler_dashboard_v2.php">Trips</a>
            <a href="messages.php">Messages</a>
            <a href="favorites.php">Favorite Hosts</a>
            <a href="logout.php">تسجيل الخروج</a>
        </nav>
    </div>
</header>

<div class="container">

    <div class="left-column">

        <?php if($success_message):?><div class="success-message"><?= $success_message ?></div><?php endif; ?>
        <?php if($error_message):?><div class="error-message"><?= $error_message ?></div><?php endif; ?>

        <!-- Top panel (matches image) -->
        <div class="top-panel">
            <div class="stat">
                <div class="icon">🧳</div>
                <div>
                    <h3><?= htmlspecialchars($trips_count) ?></h3>
                    <p>Trips</p>
                </div>
            </div>

            <div class="stat">
                <div class="icon">🌍</div>
                <div>
                    <h3><?= htmlspecialchars($countries_count) ?></h3>
                    <p>Countries visited</p>
                </div>
            </div>

            <div class="stat">
                <div class="icon">✔</div>
                <div>
                    <h3><?= htmlspecialchars($requests_count) ?></h3>
                    <p>Requests</p>
                </div>
            </div>
        </div>

        <!-- Favorite Hosts -->
        <section class="favorite-section">
            <h2>Favorite Hosts</h2>

            <div style="display:flex; gap:22px; align-items:flex-start; flex-wrap:wrap;">
                <div style="flex:1; min-width:0;">
                    <div class="host-grid">
                        <!-- placeholders: replace src with your images -->
                        <div class="host-card">
                            <img class="host-image" src="placeholder_host1.jpg" alt="Keiko">
                            <h3>Keiko</h3>
                            <p>Kyoto, Japan</p>
                        </div>

                        <div class="host-card">
                            <img class="host-image" src="placeholder_host2.jpg" alt="David & Maria">
                            <h3>David & Maria</h3>
                            <p>Granada, Spain</p>
                        </div>
                    </div>
                </div>

                <!-- Right area moved to right-column for big hero -->
            </div>
        </section>

        <!-- Rest of the original functionality: profile form, requests, opportunities -->
        <div class="glass-box">
            <h3 style="margin:0 0 12px 0;">1. تحديث ملفك الشخصي</h3>
            <form class="profile-form" method="POST">
                <input type="hidden" name="action" value="update_profile">
                <label>نبذة عنك:</label>
                <textarea name="bio" rows="4" placeholder="اكتب نبذة عنك..."><?= htmlspecialchars($current_user['bio'] ?? '') ?></textarea>
                <label>العنوان الحالي:</label>
                <input type="text" name="address" value="<?= htmlspecialchars($current_user['address'] ?? '') ?>">
                <label>الجنسية:</label>
                <input type="text" name="nationality" value="<?= htmlspecialchars($current_user['nationality'] ?? '') ?>">
                <label>مهاراتك:</label>
                <input type="text" name="skills" placeholder="مثال: التصوير، التدريس..." value="<?= htmlspecialchars($current_user['skills'] ?? '') ?>">
                <button type="submit" class="cta-button">حفظ التحديثات</button>
            </form>
        </div>

        <div class="glass-box">
            <h3 style="margin:0 0 12px 0;">2. فرصك المطلوبة (<?= count($traveler_requests) ?>)</h3>
            <?php if(empty($traveler_requests)): ?><p>لم تقم بتقديم أي طلبات بعد.</p><?php endif; ?>
            <div class="opportunity-grid" style="margin-top:12px;">
                <?php foreach ($requests_data_map as $opp_id => $req):
                    $opp = $opportunity_map[$opp_id] ?? null;
                    if(!$opp) continue;
                    $host_details = $users[$req['host_id']] ?? [];
                    $host_phone = ($req['status']==='مقبول') ? ($host_details['phone'] ?? 'غير متوفر') : '';
                    $image_src = !empty($opp['image_path']) ? $opp['image_path'] : 'placeholder_opportunity.jpg';
                    $status_color = ($req['status']==='قيد الانتظار') ? 'blue' : (($req['status']==='مقبول') ? 'green' : 'red');
                ?>
                <div class="opportunity-card request-card">
                    <img src="<?= $image_src ?>" alt="<?= htmlspecialchars($opp['title']) ?>">
                    <h3 style="margin:6px 0;"><?= htmlspecialchars($opp['title']) ?></h3>
                    <p style="margin:6px 0;"><strong>البلد:</strong> <?= htmlspecialchars($opp['country']) ?> | <strong>المدة:</strong> <?= htmlspecialchars($opp['duration']) ?> أسابيع</p>
                    <p style="margin:6px 0;"><strong>حالة الطلب:</strong> <span style="color:<?= $status_color ?>; font-weight:bold"><?= htmlspecialchars($req['status']) ?></span></p>

                    <?php if($req['status']==='مقبول'): ?>
                        <p style="background:rgba(0,0,0,0.03); padding:10px; border-left:3px solid green;">✅ تم قبول طلبك! رقم هاتف المضيف: <?= htmlspecialchars($host_phone) ?></p>
                    <?php else: ?>
                        <form method="POST" onsubmit="return confirm('هل أنت متأكد من إلغاء الطلب؟');" style="margin-top:10px;">
                            <input type="hidden" name="action" value="cancel_request">
                            <input type="hidden" name="request_id" value="<?= htmlspecialchars($req['request_id']) ?>">
                            <button type="submit" class="cta-button" style="background:#ffc107;color:#333;">إلغاء الطلب</button>
                        </form>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="glass-box">
            <h3 style="margin:0 0 12px 0;">3. تصفح الفرص المتاحة (<?= count($opportunities) ?>)</h3>
            <form method="GET" style="display:flex; gap:8px; margin-top:10px; align-items:center;">
                <input type="search" name="search" placeholder="ابحث بالعنوان أو البلد..." value="<?= $search_query ?>" style="flex:1; padding:10px; border-radius:8px; border:1px solid rgba(0,0,0,0.06);">
                <button type="submit" class="cta-button">بحث</button>
                <?php if(!empty($search_query)): ?><a href="traveler_dashboard_v2.php" style="margin-right:10px;color:var(--muted);">إلغاء البحث</a><?php endif; ?>
            </form>

            <div class="opportunity-grid">
                <?php foreach($opportunities as $opp):
                    $opp_status = $requests_status[$opp['id']] ?? 'لم يتم التقديم';
                    $button_disabled = ($opp_status!=='لم يتم التقديم');
                    $image_src = !empty($opp['image_path']) ? $opp['image_path'] : 'placeholder_opportunity.jpg';
                ?>
                <div class="opportunity-card">
                    <img src="<?= $image_src ?>" alt="<?= htmlspecialchars($opp['title']) ?>">
                    <h4 style="margin:6px 0;"><?= htmlspecialchars($opp['title']) ?></h4>
                    <p style="margin:4px 0;"><strong>البلد:</strong> <?= htmlspecialchars($opp['country']) ?></p>
                    <p style="margin:4px 0;"><strong>المدة:</strong> <?= htmlspecialchars($opp['duration']) ?> أسابيع</p>
                    <p style="margin:6px 0;"><strong>حالة طلبك:</strong> 
                        <span style="color: <?= ($opp_status==='قيد الانتظار'?'blue':($opp_status==='مقبول'?'green':($opp_status==='مرفوض'?'red':'gray'))) ?>; font-weight:bold"><?= htmlspecialchars($opp_status) ?></span>
                    </p>
                    <form method="POST" style="margin-top:8px;">
                        <input type="hidden" name="action" value="request_opportunity">
                        <input type="hidden" name="opportunity_id" value="<?= htmlspecialchars($opp['id']) ?>">
                        <input type="hidden" name="opportunity_title" value="<?= htmlspecialchars($opp['title']) ?>">
                        <input type="hidden" name="host_id" value="<?= htmlspecialchars($opp['host_id']) ?>">
                        <button type="submit" class="cta-button" style="background:var(--accent);" <?= $button_disabled?'disabled':'' ?>>
                            <?= $button_disabled?'تم التقديم':'تقديم طلب' ?>
                        </button>
                    </form>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

    </div>

    <!-- Right column -->
    <aside class="right-column">
        <div class="hero-circle">
            <img src="placeholder_hero.jpg" alt="Traveler">
        </div>
        <button class="find-btn" onclick="location.href='search_hosts.php'">Find a Host</button>
    </aside>

</div>

</body>
</html>
