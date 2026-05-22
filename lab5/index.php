<?php
/**
 * ЗАДАНИЕ 5 + ЗАДАНИЕ 7
 * - Генерация логина/пароля при первой отправке
 * - Вход по логину/паролю (сессия)
 * - Редактирование ранее отправленных данных
 * - Защита от XSS, CSRF, SQL Injection
 */

ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

session_start();

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

header('Content-Type: text/html; charset=UTF-8');

$db_host = 'localhost';
$db_user = 'u82255';
$db_pass = '7423606';
$db_name = 'u82255';

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8mb4", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Ошибка подключения к БД");
}

$validLanguages = ['Pascal', 'C', 'C++', 'JavaScript', 'PHP', 'Python', 'Java', 'Haskell', 'Clojure', 'Prolog', 'Scala', 'Go'];

function generateLogin($fio) {
    $fioClean = preg_replace('/[^a-zA-Z0-9]/', '', $fio);
    return strtolower(substr($fioClean, 0, 8)) . rand(100, 999);
}

function generatePassword($length = 10) {
    $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*';
    return substr(str_shuffle($chars), 0, $length);
}

$errors = [];
$formData = [
    'id' => null, 'fio' => '', 'phone' => '', 'email' => '', 'birthdate' => '',
    'gender' => '', 'languages' => [], 'biography' => '', 'contract' => false
];
$successMessage = '';
$generatedLogin = '';
$generatedPassword = '';
$authMessage = '';

// Обработка входа
if (isset($_POST['login_action']) && isset($_POST['login']) && isset($_POST['password'])) {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $authMessage = '<div class="message error">Ошибка CSRF</div>';
    } else {
        $login = $_POST['login'];
        $password = $_POST['password'];
        
        $stmt = $pdo->prepare("SELECT id, password_hash FROM submissions WHERE login = ?");
        $stmt->execute([$login]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user && password_verify($password, $user['password_hash'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['login'] = $login;
            $authMessage = '<div class="message success">✅ Вход выполнен!</div>';
        } else {
            $authMessage = '<div class="message error">❌ Неверный логин или пароль.</div>';
        }
    }
}

// Обработка выхода
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: lab5_index.php');
    exit();
}

// Загрузка данных авторизованного пользователя
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("
        SELECT s.*, GROUP_CONCAT(l.name SEPARATOR ',') as languages_list
        FROM submissions s
        LEFT JOIN submission_languages sl ON s.id = sl.submission_id
        LEFT JOIN languages l ON sl.language_id = l.id
        WHERE s.id = ?
        GROUP BY s.id
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $userData = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($userData) {
        $formData['id'] = $userData['id'];
        $formData['fio'] = $userData['fio'];
        $formData['phone'] = $userData['phone'];
        $formData['email'] = $userData['email'];
        $formData['birthdate'] = $userData['birthdate'];
        $formData['gender'] = $userData['gender'];
        $formData['languages'] = $userData['languages_list'] ? explode(',', $userData['languages_list']) : [];
        $formData['biography'] = $userData['biography'];
        $formData['contract'] = (bool)$userData['contract_accepted'];
    }
}

// Обработка POST-запроса (сохранение/обновление)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['login_action'])) {
    
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die('Ошибка CSRF: недействительный токен');
    }
    
    // Валидация
    $fio = trim($_POST['fio'] ?? '');
    if (empty($fio)) {
        $errors['fio'] = 'ФИО обязательно для заполнения';
    } elseif (strlen($fio) > 150) {
        $errors['fio'] = 'ФИО не должно превышать 150 символов';
    } elseif (!preg_match('/^[а-яА-Яa-zA-Z\s\-]+$/u', $fio)) {
        $errors['fio'] = 'ФИО может содержать только буквы, пробелы и дефисы';
    } else {
        $formData['fio'] = $fio;
    }
    
    $phone = trim($_POST['phone'] ?? '');
    if (empty($phone)) {
        $errors['phone'] = 'Телефон обязателен';
    } elseif (!preg_match('/^[\d\+\-\(\)\s]{10,20}$/', $phone)) {
        $errors['phone'] = 'Телефон должен содержать 10-20 цифр, знаков +, -, (, ), пробелов';
    } else {
        $formData['phone'] = $phone;
    }
    
    $email = trim($_POST['email'] ?? '');
    if (empty($email)) {
        $errors['email'] = 'Email обязателен';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Введите корректный email';
    } else {
        $formData['email'] = $email;
    }
    
    $birthdate = $_POST['birthdate'] ?? '';
    if (empty($birthdate)) {
        $errors['birthdate'] = 'Дата рождения обязательна';
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $birthdate)) {
        $errors['birthdate'] = 'Дата должна быть в формате ГГГГ-ММ-ДД';
    } else {
        $formData['birthdate'] = $birthdate;
    }
    
    $gender = $_POST['gender'] ?? '';
    if (empty($gender)) {
        $errors['gender'] = 'Выберите пол';
    } elseif (!in_array($gender, ['male', 'female'])) {
        $errors['gender'] = 'Некорректное значение пола';
    } else {
        $formData['gender'] = $gender;
    }
    
    $languages = $_POST['languages'] ?? [];
    if (empty($languages)) {
        $errors['languages'] = 'Выберите хотя бы один язык программирования';
    } else {
        $invalidLanguages = array_diff($languages, $validLanguages);
        if (!empty($invalidLanguages)) {
            $errors['languages'] = 'Выбраны недопустимые языки';
        } else {
            $formData['languages'] = $languages;
        }
    }
    
    $formData['biography'] = trim($_POST['biography'] ?? '');
    
    $contract = isset($_POST['contract']) && $_POST['contract'] == 'on';
    if (!$contract) {
        $errors['contract'] = 'Вы должны подтвердить ознакомление с контрактом';
    } else {
        $formData['contract'] = true;
    }
    
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            
            if (isset($_SESSION['user_id']) && $formData['id']) {
                // Обновление
                $stmt = $pdo->prepare("
                    UPDATE submissions 
                    SET fio = ?, phone = ?, email = ?, birthdate = ?, gender = ?, biography = ?, contract_accepted = ?
                    WHERE id = ?
                ");
                $stmt->execute([
                    $formData['fio'], $formData['phone'], $formData['email'],
                    $formData['birthdate'], $formData['gender'], $formData['biography'],
                    $formData['contract'] ? 1 : 0, $formData['id']
                ]);
                
                $pdo->prepare("DELETE FROM submission_languages WHERE submission_id = ?")->execute([$formData['id']]);
                $successMessage = '✅ Данные успешно обновлены!';
                
            } else {
                // Новая запись
                $login = generateLogin($formData['fio']);
                $password = generatePassword();
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                
                $stmt = $pdo->prepare("
                    INSERT INTO submissions (fio, phone, email, birthdate, gender, biography, contract_accepted, login, password_hash)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $formData['fio'], $formData['phone'], $formData['email'],
                    $formData['birthdate'], $formData['gender'], $formData['biography'],
                    $formData['contract'] ? 1 : 0, $login, $passwordHash
                ]);
                
                $submissionId = $pdo->lastInsertId();
                $generatedLogin = $login;
                $generatedPassword = $password;
                $successMessage = "✅ Данные успешно сохранены!<br>🔐 Логин: <strong>$login</strong><br>🔑 Пароль: <strong>$password</strong>";
            }
            
            if (!isset($formData['id'])) {
                $submissionId = $submissionId ?? null;
            } else {
                $submissionId = $formData['id'];
            }
            
            if ($submissionId) {
                $stmtLang = $pdo->prepare("
                    INSERT INTO submission_languages (submission_id, language_id)
                    VALUES (?, (SELECT id FROM languages WHERE name = ?))
                ");
                foreach ($formData['languages'] as $lang) {
                    $stmtLang->execute([$submissionId, $lang]);
                }
            }
            
            $pdo->commit();
            
            if (!isset($_SESSION['user_id'])) {
                $formData = [
                    'id' => null, 'fio' => '', 'phone' => '', 'email' => '', 'birthdate' => '',
                    'gender' => '', 'languages' => [], 'biography' => '', 'contract' => false
                ];
            }
            
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors['general'] = 'Ошибка сохранения: ' . $e->getMessage();
        }
    }
}

$languagesList = $validLanguages;
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Задание 5 — Вход и редактирование</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #1e3c72, #2a5298);
            min-height: 100vh;
            padding: 40px 20px;
        }
        .container { max-width: 800px; margin: 0 auto; }
        .card {
            background: white;
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 25px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.2);
        }
        .auth-card { background: #f8f9fa; border-left: 5px solid #2a5298; }
        h1 { color: #1e3c72; border-left: 5px solid #2a5298; padding-left: 15px; margin-bottom: 10px; }
        .sub { color: #555; margin-bottom: 25px; padding-left: 20px; font-size: 14px; }
        .form-group { margin-bottom: 20px; }
        label { font-weight: 600; display: block; margin-bottom: 6px; color: #1e2a3a; }
        .required { color: #e53e3e; }
        input, select, textarea {
            width: 100%;
            padding: 10px 12px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 14px;
        }
        .error-field { border-color: #e53e3e !important; background-color: #fff5f5 !important; }
        .error-text { color: #e53e3e; font-size: 12px; margin-top: 5px; display: block; }
        .help-text { font-size: 12px; color: #718096; margin-top: 5px; }
        .radio-group, .checkbox-group { display: flex; gap: 20px; align-items: center; flex-wrap: wrap; }
        .radio-group label, .checkbox-group label { display: flex; align-items: center; gap: 6px; font-weight: normal; cursor: pointer; }
        .languages-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; padding: 10px; border: 2px solid #e2e8f0; border-radius: 10px; }
        button { width: 100%; background: linear-gradient(95deg, #1e3c72, #2a5298); color: white; border: none; padding: 14px; font-size: 16px; font-weight: bold; border-radius: 40px; cursor: pointer; margin-top: 10px; }
        .message { padding: 12px 16px; border-radius: 12px; margin-bottom: 20px; }
        .message.success { background: #c6f6d5; color: #22543d; border-left: 5px solid #2f855a; }
        .message.error { background: #fed7d7; color: #742a2a; border-left: 5px solid #e53e3e; }
        .logout-link { text-align: right; margin-bottom: 15px; }
        .logout-link a { color: #e53e3e; text-decoration: none; }
        .auth-row { display: flex; gap: 15px; align-items: flex-end; }
        .auth-row .form-group { flex: 1; margin-bottom: 0; }
        .auth-row button { width: auto; padding: 10px 25px; margin-top: 0; }
    </style>
</head>
<body>
<div class="container">
    <div class="logout-link">
        <?php if (isset($_SESSION['user_id'])): ?>
            <a href="?logout=1">🚪 Выйти (<?= htmlspecialchars($_SESSION['login'], ENT_QUOTES, 'UTF-8') ?>)</a>
        <?php endif; ?>
    </div>

    <?php if (!isset($_SESSION['user_id'])): ?>
    <div class="card auth-card">
        <h3>🔐 Вход для редактирования данных</h3>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
            <div class="auth-row">
                <div class="form-group">
                    <label>Логин</label>
                    <input type="text" name="login" required>
                </div>
                <div class="form-group">
                    <label>Пароль</label>
                    <input type="password" name="password" required>
                </div>
                <button type="submit" name="login_action">Войти</button>
            </div>
        </form>
        <?= $authMessage ?>
    </div>
    <?php endif; ?>

    <div class="card">
        <h1>📋 Задание 5 + Задание 7</h1>
        <div class="sub">
            <?php if (isset($_SESSION['user_id'])): ?>
                ✏️ Режим редактирования
            <?php else: ?>
                📝 Заполните форму — при успешной отправке вы получите логин и пароль
            <?php endif; ?>
        </div>

        <?php if ($successMessage): ?>
            <div class="message success"><?= $successMessage ?></div>
        <?php endif; ?>

        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

            <div class="form-group">
                <label>ФИО <span class="required">*</span></label>
                <input type="text" name="fio" value="<?= htmlspecialchars($formData['fio'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                       class="<?= isset($errors['fio']) ? 'error-field' : '' ?>">
                <?php if (isset($errors['fio'])): ?>
                    <span class="error-text"><?= htmlspecialchars($errors['fio'], ENT_QUOTES, 'UTF-8') ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label>Телефон <span class="required">*</span></label>
                <input type="tel" name="phone" value="<?= htmlspecialchars($formData['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                       class="<?= isset($errors['phone']) ? 'error-field' : '' ?>">
                <?php if (isset($errors['phone'])): ?>
                    <span class="error-text"><?= htmlspecialchars($errors['phone'], ENT_QUOTES, 'UTF-8') ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label>Email <span class="required">*</span></label>
                <input type="email" name="email" value="<?= htmlspecialchars($formData['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                       class="<?= isset($errors['email']) ? 'error-field' : '' ?>">
                <?php if (isset($errors['email'])): ?>
                    <span class="error-text"><?= htmlspecialchars($errors['email'], ENT_QUOTES, 'UTF-8') ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label>Дата рождения <span class="required">*</span></label>
                <input type="date" name="birthdate" value="<?= htmlspecialchars($formData['birthdate'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                       class="<?= isset($errors['birthdate']) ? 'error-field' : '' ?>">
                <?php if (isset($errors['birthdate'])): ?>
                    <span class="error-text"><?= htmlspecialchars($errors['birthdate'], ENT_QUOTES, 'UTF-8') ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label>Пол <span class="required">*</span></label>
                <div class="radio-group">
                    <label><input type="radio" name="gender" value="male" <?= ($formData['gender'] ?? '') == 'male' ? 'checked' : '' ?>> Мужской</label>
                    <label><input type="radio" name="gender" value="female" <?= ($formData['gender'] ?? '') == 'female' ? 'checked' : '' ?>> Женский</label>
                </div>
                <?php if (isset($errors['gender'])): ?>
                    <span class="error-text"><?= htmlspecialchars($errors['gender'], ENT_QUOTES, 'UTF-8') ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label>Любимые языки программирования <span class="required">*</span></label>
                <div class="languages-grid">
                    <?php foreach ($languagesList as $lang): ?>
                        <label>
                            <input type="checkbox" name="languages[]" value="<?= htmlspecialchars($lang, ENT_QUOTES, 'UTF-8') ?>"
                                <?= in_array($lang, $formData['languages'] ?? []) ? 'checked' : '' ?>>
                            <?= htmlspecialchars($lang, ENT_QUOTES, 'UTF-8') ?>
                        </label>
                    <?php endforeach; ?>
                </div>
                <?php if (isset($errors['languages'])): ?>
                    <span class="error-text"><?= htmlspecialchars($errors['languages'], ENT_QUOTES, 'UTF-8') ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label>Биография</label>
                <textarea name="biography" rows="5"><?= htmlspecialchars($formData['biography'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
            </div>

            <div class="form-group">
                <label class="checkbox-group">
                    <input type="checkbox" name="contract" <?= ($formData['contract'] ?? false) ? 'checked' : '' ?>>
                    Я ознакомлен(а) с контрактом <span class="required">*</span>
                </label>
                <?php if (isset($errors['contract'])): ?>
                    <span class="error-text"><?= htmlspecialchars($errors['contract'], ENT_QUOTES, 'UTF-8') ?></span>
                <?php endif; ?>
            </div>

            <button type="submit"><?= isset($_SESSION['user_id']) ? '✏️ Обновить данные' : '💾 Сохранить' ?></button>
        </form>
    </div>
</div>
</body>
</html>