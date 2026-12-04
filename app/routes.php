<?php
declare(strict_types=1);

/**
 * Таблица маршрутов.
 * Третий/четвёртый параметры: null — публичный; [] — любой авторизованный; ['admin'] — только роли из списка.
 */
$r = new Router();

// Публичные страницы
$r->get('/', 'PageController@home');
$r->get('/tariffs', 'PageController@tariffs');
$r->get('/trainers', 'PageController@trainers');
$r->get('/contacts', 'PageController@contacts');
$r->post('/contacts', 'PageController@contactSend');
$r->get('/sitemap.xml', 'PageController@sitemap');
$r->get('/robots.txt', 'PageController@robots');

// Аутентификация
$r->get('/captcha', 'AuthController@captcha');
$r->get('/login', 'AuthController@loginForm');
$r->post('/login', 'AuthController@login');
$r->get('/register', 'AuthController@registerForm');
$r->post('/register', 'AuthController@register');
$r->post('/logout', 'AuthController@logout', []);

// Файлы (выдача только через контроллер, хранилище вне корня сайта)
$r->get('/file/photo/{id}', 'FileController@photo');
$r->get('/file/doc/{id}', 'FileController@document', []);

// Профиль — все роли
$r->get('/profile', 'ProfileController@show', []);
$r->post('/profile', 'ProfileController@update', []);
$r->post('/profile/password', 'ProfileController@password', []);
$r->post('/profile/photo', 'ProfileController@photo', []);
$r->post('/profile/photo/delete', 'ProfileController@photoDelete', []);

// Квитанция/договор (владелец или администратор)
$r->get('/receipt/{id}', 'CabinetController@receipt', []);

// Клиент
$r->get('/cabinet', 'CabinetController@dashboard', ['client']);
$r->get('/cabinet/documents', 'CabinetController@documents', ['client']);
$r->post('/cabinet/documents', 'CabinetController@upload', ['client']);
$r->post('/cabinet/documents/{id}/delete', 'CabinetController@deleteDocument', ['client']);

// Тренер (и администратор)
$staff = ['trainer', 'admin'];
$r->get('/trainer', 'TrainerController@dashboard', $staff);
$r->get('/trainer/clients', 'TrainerController@search', $staff);
$r->get('/trainer/clients/{id}', 'TrainerController@client', $staff);
$r->post('/trainer/checkin', 'TrainerController@checkin', $staff);
$r->post('/trainer/visits/{id}/comment', 'TrainerController@comment', $staff);
$r->get('/trainer/visits', 'TrainerController@visits', $staff);

// Администратор
$admin = ['admin'];
$r->get('/admin', 'AdminController@dashboard', $admin);
$r->get('/admin/memberships', 'AdminController@memberships', $admin);
$r->get('/admin/memberships/new', 'AdminController@sellForm', $admin);
$r->post('/admin/memberships', 'AdminController@sell', $admin);
$r->post('/admin/memberships/{id}/status', 'AdminController@setStatus', $admin);
$r->get('/admin/plans', 'AdminController@plans', $admin);
$r->post('/admin/plans', 'AdminController@planCreate', $admin);
$r->post('/admin/plans/{id}', 'AdminController@planUpdate', $admin);
$r->post('/admin/plans/{id}/toggle', 'AdminController@planToggle', $admin);
$r->get('/admin/users', 'AdminController@users', $admin);
$r->post('/admin/users/{id}/role', 'AdminController@setRole', $admin);
$r->post('/admin/users/{id}/active', 'AdminController@toggleActive', $admin);
$r->get('/admin/reports', 'AdminController@reports', $admin);
$r->get('/admin/reports/export', 'AdminController@export', $admin);
$r->get('/admin/messages', 'AdminController@messages', $admin);
$r->post('/admin/messages/{id}/read', 'AdminController@messageRead', $admin);
$r->post('/admin/messages/{id}/delete', 'AdminController@messageDelete', $admin);

return $r;
