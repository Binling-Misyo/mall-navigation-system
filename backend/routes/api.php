<?php

declare(strict_types=1);

/**
 * 路由表：URL + 方法 → 控制器方法；roles 为访问所需角色（空数组=公开）
 */

use App\Controllers\AdminController;
use App\Controllers\AuthController;
use App\Controllers\CommentController;
use App\Controllers\ExportController;
use App\Controllers\MerchantConsoleController;
use App\Controllers\PublicController;
use App\Controllers\UserController;
use App\Core\Response;
use App\Core\Router;

$router = new Router();

/* ---------- 健康检查 ---------- */
$router->get('/api/health', static function (): void {
    Response::ok(['status' => 'up', 'time' => date('Y-m-d H:i:s'), 'php' => PHP_VERSION]);
});

/* ---------- 认证 ---------- */
$router->get('/api/captcha', [AuthController::class, 'captcha']);
$router->post('/api/auth/register', [AuthController::class, 'register']);
$router->post('/api/auth/login', [AuthController::class, 'login']);
$router->post('/api/auth/logout', [AuthController::class, 'logout'], ['user', 'merchant', 'admin']);
$router->get('/api/auth/me', [AuthController::class, 'me'], ['user', 'merchant', 'admin']);
$router->post('/api/auth/change-password', [AuthController::class, 'changePassword'], ['user', 'merchant', 'admin']);

/* ---------- 公开浏览 ---------- */
$router->get('/api/settings/public', [PublicController::class, 'settings']);
$router->get('/api/categories', [PublicController::class, 'categories']);
$router->get('/api/notices', [PublicController::class, 'notices']);
$router->get('/api/notices/{id}', [PublicController::class, 'noticeDetail']);
$router->get('/api/merchants', [PublicController::class, 'merchants']);
$router->get('/api/products', [PublicController::class, 'products']);
$router->get('/api/merchants/{id}/products', [PublicController::class, 'merchantProducts']);
$router->get('/api/merchants/{id}/comments', [PublicController::class, 'merchantComments']);
$router->get('/api/merchants/{id}', [PublicController::class, 'merchantDetail']);
// 导航仅登录用户可用（游客禁用，提示登录）
$router->get('/api/navigation/route', [PublicController::class, 'navigation'], ['user', 'merchant', 'admin']);

/* ---------- 用户中心 ---------- */
$allRoles = ['user', 'merchant', 'admin'];
$router->put('/api/user/profile', [UserController::class, 'updateProfile'], $allRoles);
$router->post('/api/user/avatar', [UserController::class, 'uploadAvatar'], $allRoles);
$router->get('/api/user/favorites', [UserController::class, 'favorites'], $allRoles);
$router->post('/api/user/favorites/{merchant_id}', [UserController::class, 'addFavorite'], $allRoles);
$router->delete('/api/user/favorites/{merchant_id}', [UserController::class, 'removeFavorite'], $allRoles);
$router->get('/api/user/history', [UserController::class, 'history'], $allRoles);
$router->post('/api/user/history/{merchant_id}', [UserController::class, 'addHistory'], $allRoles);
$router->delete('/api/user/history', [UserController::class, 'clearHistory'], $allRoles);
$router->get('/api/user/comments', [CommentController::class, 'myComments'], $allRoles);
$router->post('/api/user/comments', [CommentController::class, 'create'], $allRoles);
$router->delete('/api/user/comments/{id}', [CommentController::class, 'delete'], $allRoles);

/* ---------- 商家后台 ---------- */
$router->get('/api/merchant/shop', [MerchantConsoleController::class, 'shopGet'], ['merchant']);
$router->put('/api/merchant/shop', [MerchantConsoleController::class, 'shopUpdate'], ['merchant']);
$router->put('/api/merchant/shop/status', [MerchantConsoleController::class, 'shopStatus'], ['merchant']);
$router->post('/api/merchant/shop/logo', [MerchantConsoleController::class, 'logoUpload'], ['merchant']);
$router->get('/api/merchant/shop/images', [MerchantConsoleController::class, 'imagesList'], ['merchant']);
$router->post('/api/merchant/shop/images', [MerchantConsoleController::class, 'imagesUpload'], ['merchant']);
$router->delete('/api/merchant/shop/images/{id}', [MerchantConsoleController::class, 'imageDelete'], ['merchant']);
$router->get('/api/merchant/promotions', [MerchantConsoleController::class, 'promotions'], ['merchant']);
$router->post('/api/merchant/promotions', [MerchantConsoleController::class, 'promotionCreate'], ['merchant']);
$router->put('/api/merchant/promotions/{id}', [MerchantConsoleController::class, 'promotionUpdate'], ['merchant']);
$router->delete('/api/merchant/promotions/{id}', [MerchantConsoleController::class, 'promotionDelete'], ['merchant']);
$router->get('/api/merchant/products', [MerchantConsoleController::class, 'products'], ['merchant']);
$router->post('/api/merchant/products', [MerchantConsoleController::class, 'productCreate'], ['merchant']);
$router->post('/api/merchant/products/image', [MerchantConsoleController::class, 'productImage'], ['merchant']);
$router->put('/api/merchant/products/{id}', [MerchantConsoleController::class, 'productUpdate'], ['merchant']);
$router->put('/api/merchant/products/{id}/status', [MerchantConsoleController::class, 'productStatus'], ['merchant']);
$router->delete('/api/merchant/products/{id}', [MerchantConsoleController::class, 'productDelete'], ['merchant']);
$router->get('/api/merchant/comments', [CommentController::class, 'merchantList'], ['merchant']);
$router->post('/api/merchant/comments/{id}/reply', [CommentController::class, 'reply'], ['merchant']);
$router->get('/api/merchant/stats', [MerchantConsoleController::class, 'stats'], ['merchant']);

/* ---------- 管理后台 ---------- */
$router->get('/api/admin/stats', [AdminController::class, 'stats'], ['admin']);
$router->get('/api/admin/merchants', [AdminController::class, 'merchants'], ['admin']);
$router->put('/api/admin/merchants/{id}/audit', [AdminController::class, 'merchantAudit'], ['admin']);
$router->put('/api/admin/merchants/{id}', [AdminController::class, 'merchantUpdate'], ['admin']);
$router->delete('/api/admin/merchants/{id}', [AdminController::class, 'merchantDelete'], ['admin']);
$router->get('/api/admin/products', [AdminController::class, 'products'], ['admin']);
$router->put('/api/admin/products/{id}/audit', [AdminController::class, 'productAudit'], ['admin']);
$router->get('/api/admin/users', [AdminController::class, 'users'], ['admin']);
$router->put('/api/admin/users/{id}/status', [AdminController::class, 'userStatus'], ['admin']);
$router->get('/api/admin/categories', [AdminController::class, 'categories'], ['admin']);
$router->post('/api/admin/categories', [AdminController::class, 'categoryCreate'], ['admin']);
$router->put('/api/admin/categories/{id}', [AdminController::class, 'categoryUpdate'], ['admin']);
$router->delete('/api/admin/categories/{id}', [AdminController::class, 'categoryDelete'], ['admin']);
$router->get('/api/admin/comments', [AdminController::class, 'comments'], ['admin']);
$router->put('/api/admin/comments/{id}/status', [AdminController::class, 'commentStatus'], ['admin']);
$router->delete('/api/admin/comments/{id}', [AdminController::class, 'commentDelete'], ['admin']);
$router->get('/api/admin/notices', [AdminController::class, 'notices'], ['admin']);
$router->post('/api/admin/notices', [AdminController::class, 'noticeCreate'], ['admin']);
$router->put('/api/admin/notices/{id}', [AdminController::class, 'noticeUpdate'], ['admin']);
$router->delete('/api/admin/notices/{id}', [AdminController::class, 'noticeDelete'], ['admin']);
$router->get('/api/admin/settings', [AdminController::class, 'settingsGet'], ['admin']);
$router->put('/api/admin/settings', [AdminController::class, 'settingsUpdate'], ['admin']);
$router->get('/api/admin/export/merchants.csv', [ExportController::class, 'merchantsCsv'], ['admin']);
$router->get('/api/admin/export/comments.csv', [ExportController::class, 'commentsCsv'], ['admin']);

return $router;
