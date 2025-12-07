<?php
session_start(); // ضروري لإدارة جلسة تسجيل الدخول

// محاكاة قاعدة البيانات: فرص التبادل (JSON)
function getOpportunities() {
    $file = 'opportunities_data.json';
    return file_exists($file) ? json_decode(file_get_contents($file), true) : [];
}

function saveOpportunities($data) {
    $file = 'opportunities_data.json';
    // التأكد من الحفظ بشكل سليم الأحرف العربية
    file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

// محاكاة قاعدة بيانات المستخدمين (JSON)
function getUsers() {
    $file = 'users_data.json';
    return file_exists($file) ? json_decode(file_get_contents($file), true) : [];
}

function saveUsers($data) {
    $file = 'users_data.json';
    file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

// محاكاة قاعدة بيانات الطلبات (JSON)
function getRequests() {
    $file = 'requests_data.json';
    return file_exists($file) ? json_decode(file_get_contents($file), true) : [];
}

function saveRequests($data) {
    $file = 'requests_data.json';
    file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

// دالة التحقق من الجلسة والصلاحية
function checkAuth($role = null) {
    if (!isset($_SESSION['user_id'])) {
        // ***************************************************************
        // توجيه المستخدم غير المسجل إلى الصفحة الرئيسية الجديدة (index.php)
        // ***************************************************************
        header('Location: index.php');
        exit;
    }
    if ($role && $_SESSION['user_role'] !== $role) {
        // إذا كان المستخدم مسجلاً ولديه دور خاطئ
        header('Location: ' . ($_SESSION['user_role'] === 'host' ? 'host_dashboard.php' : 'traveler_dashboard.php'));
        exit;
    }
}
?>