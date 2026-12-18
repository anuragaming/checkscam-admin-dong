<?php
/**
 * Router chính của web (front controller)
 *
 *   /                              -> chuyển hướng https://checkscam.com
 *   /profile/nhatanh-dev/          -> trang hồ sơ
 *   /profile/nhatanh-dev/<TOKEN>/  -> chuyển về trang hồ sơ (token 20 ký tự)
 *   /go/nhatanh-dev/, /redirect/nhatanh-dev/ -> chuyển về trang hồ sơ
 *   URL dính tham số Zalo/browser (?url=...&zarsrc=31&utm_source=...) vẫn điều hướng đúng
 */

define('CHECKS_CAM_ROUTER', true);

$PROFILE_PATH  = '/profile/nhatanh-dev/';
$PROFILE_TOKEN = 'Qm4Xp9Rt2Vw7Zn5Bc8Kd';   // secret key 20 ký tự (chữ + số)
$HOME_URL      = 'https://checkscam.com/';

$host = strtolower($_SERVER['HTTP_HOST'] ?? '');
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if (!is_string($path) || $path === '') {
    $path = '/';
}

// Một số trình duyệt / app (Zalo, Facebook...) bọc link rồi nhét URL gốc vào
// tham số ?url=... (kèm zarsrc, utm_source...). Lấy lại đích thật.
// Chỉ chấp nhận URL cùng domain để tránh open-redirect.
foreach (['url', 'u', 'target', 'redirect', 'to'] as $key) {
    if (!isset($_GET[$key]) || !is_string($_GET[$key])) {
        continue;
    }
    $wrapped = parse_url($_GET[$key]);
    if ($wrapped && isset($wrapped['host']) && strtolower($wrapped['host']) === $host) {
        $path = $wrapped['path'] ?? '/';
        break;
    }
}

// Nếu deploy trong thư mục con (vd /checkscam/), bỏ phần prefix đó
$base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
if ($base === '.') {
    $base = '';
}
if ($base !== '' && strpos($path, $base) === 0) {
    $path = substr($path, strlen($base));
}
if ($path === '' || $path[0] !== '/') {
    $path = '/' . $path;
}

$token       = preg_quote($PROFILE_TOKEN, '#');
$isToken     = preg_match('#^/profile/nhatanh-dev/' . $token . '(/index\.html?)?/?$#i', $path);
$isProfile   = preg_match('#^/profile/nhatanh-dev(/index\.html?)?/?$#i', $path);
$isShortLink = preg_match('#^/(go|redirect)/nhatanh-dev/?$#i', $path);

if ($isToken || $isShortLink) {
    header('Location: ' . $base . $PROFILE_PATH, true, 302);
    exit;
}

if ($isProfile) {
    http_response_code(200); // cả khi chạy qua ErrorDocument 404
    require __DIR__ . '/profile.php';
    exit;
}

// Mọi URL khác (trang chính, link lạ...) -> checkscam.com
header('Location: ' . $HOME_URL, true, 302);
exit;
