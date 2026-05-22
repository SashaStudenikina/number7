<?php
/**
 * ЗАДАНИЕ 3 + ЗАДАНИЕ 7 (исправление уязвимостей)
 * - XSS: htmlspecialchars при выводе
 * - CSRF: токен в форме и проверка
 * - SQL Injection: PDO подготовленные запросы (уже есть)
 * - Information Disclosure: отключён вывод ошибок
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

$errors = [];
$formData = [
    'fio' => '', 'phone' => '', 'email' => '', 'birthdate' => '',
    'gender' => '', 'languages' => [], 'biography' => '', 'contract' => false
];
$successMessage = '';

// ========== ОБРАБОТКА POST-ЗАПРОСА ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ========== CSRF: проверка токена ==========
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die('Ошибка CSRF: недействительный токен');
    }
    
    // ФИО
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
    
    // Телефон
    $phone = trim($_POST['phone'] ?? '');
    if (empty($phone)) {
        $errors['phone'] = 'Телефон обязателен';
    } elseif (!preg_match('/^[\d\+\-\(\)\s]{10,20}$/', $phone)) {
        $errors['phone'] = 'Телефон должен содержать 10-20 цифр, знаков +, -, (, ), пробелов';
    } else {
        $formData['phone'] = $phone;
    }
    
    // Email
    $email = trim($_POST['email'] ?? '');
    if (empty($email)) {
        $errors['email'] = 'Email обязателен';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Введите корректный email';
    } else {
        $formData['email'] = $email;
    }
    
    // Дата рождения
    $birthdate = $_POST['birthdate'] ?? '';
    if (empty($birthdate)) {
        $errors['birthdate'] = 'Дата рождения обязательна';
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $birthdate)) {
        $errors['birthdate'] = 'Дата должна быть в формате ГГГГ-ММ-ДД';
    } else {
        $formData['birthdate'] = $birthdate;
    }
    
    // Пол
    $gender = $_POST['gender'] ?? '';
    if (empty($gender)) {
        $errors['gender'] = 'Выберите пол';
    } elseif (!in_array($gender, ['male', 'female'])) {
        $errors['gender'] = 'Некорректное значение пола';
    } else {
        $formData['gender'] = $gender;
    }
    
    // Языки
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
    
    // Биография
    $formData['biography'] = trim($_POST['biography'] ?? '');
    
    // Чекбокс контракта
    $contract = isset($_POST['contract']) && $_POST['contract'] == 'on';
    if (!$contract) {
        $errors['contract'] = 'Вы должны подтвердить ознакомление с контрактом';
    } else {
        $formData['contract'] = true;
    }
    
    // ========== СОХРАНЕНИЕ В БД ==========
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            
            $stmt = $pdo->prepare("
                INSERT INTO submissions (fio, phone, email, birthdate, gender, biography, contract_accepted)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $formData['fio'],
                $formData['phone'],
                $formData['email'],
                $formData['birthdate'],
                $formData['gender'],
                $formData['biography'],
                $formData['contract'] ? 1 : 0
            ]);
            
            $submissionId = $pdo->lastInsertId();
            
            $stmtLang = $pdo->prepare("
                INSERT INTO submission_languages (submission_id, language_id)
                VALUES (?, (SELECT id FROM languages WHERE name = ?))
            ");
            
            foreach ($formData['languages'] as $lang) {
                $stmtLang->execute([$submissionId, $lang]);
            }
            
            $pdo->commit();
            $successMessage = '✅ Данные успешно сохранены в базе данных!';
            
            // Очищаем форму
            $formData = [
                'fio' => '', 'phone' => '', 'email' => '', 'birthdate' => '',
                'gender' => '', 'languages' => [], 'biography' => '', 'contract' => false
            ];
            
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
    <title>Задание 3 — Сохранение в MySQL (с защитой)</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #1e3c72, #2a5298);
            min-height: 100vh;
            padding: 40px 20px;
        }
        .container {
            max-width: 750px;
            margin: 0 auto;
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.2);
        }
        h1 {
            color: #1e3c72;
            border-left: 5px solid #2a5298;
            padding-left: 15px;
            margin-bottom: 10px;
        }
        .sub {
            color: #555;
            margin-bottom: 25px;
            padding-left: 20px;
            font-size: 14px;
        }
        .form-group { margin-bottom: 20px; }
        label {
            font-weight: 600;
            display: block;
            margin-bottom: 6px;
            color: #1e2a3a;
        }
        .required { color: #e53e3e; }
        input, select, textarea {
            width: 100%;
            padding: 10px 12px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 14px;
        }
        input:focus, select:focus, textarea:focus {
            border-color: #2a5298;
            outline: none;
        }
        .error-field {
            border-color: #e53e3e !important;
            background-color: #fff5f5 !important;
        }
        .error-text {
            color: #e53e3e;
            font-size: 12px;
            margin-top: 5px;
            display: block;
        }
        .help-text {
            font-size: 12px;
            color: #718096;
            margin-top: 5px;
        }
        .radio-group, .checkbox-group {
            display: flex;
            gap: 20px;
            align-items: center;
            flex-wrap: wrap;
        }
        .radio-group label, .checkbox-group label {
            display: flex;
            align-items: center;
            gap: 6px;
            font-weight: normal;
            cursor: pointer;
        }
        .radio-group input, .checkbox-group input {
            width: auto;
        }
        .languages-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            padding: 10px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
        }
        .languages-grid label {
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: normal;
            cursor: pointer;
        }
        button {
            width: 100%;
            background: linear-gradient(95deg, #1e3c72, #2a5298);
            color: white;
            border: none;
            padding: 14px;
            font-size: 16px;
            font-weight: bold;
            border-radius: 40px;
            cursor: pointer;
            margin-top: 10px;
        }
        button:hover { transform: translateY(-2px); }
        .message {
            padding: 12px 16px;
            border-radius: 12px;
            margin-bottom: 20px;
        }
        .message.success {
            background: #c6f6d5;
            color: #22543d;
            border-left: 5px solid #2f855a;
        }
        .message.error {
            background: #fed7d7;
            color: #742a2a;
            border-left: 5px solid #e53e3e;
        }
    </style>
</head>
<body>
<div class="container">
    <h1>📋 Задание 3 + Задание 7 (безопасность)</h1>
    <div class="sub">Сохранение формы в MySQL с защитой от XSS, CSRF, SQL Injection</div>

    <?php if ($successMessage): ?>
        <div class="message success"><?= htmlspecialchars($successMessage, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <?php if (!empty($errors['general'])): ?>
        <div class="message error"><?= htmlspecialchars($errors['general'], ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <form method="POST">
        <!-- CSRF-токен -->
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

        <div class="form-group">
            <label>ФИО <span class="required">*</span></label>
            <input type="text" name="fio" value="<?= htmlspecialchars($formData['fio'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                   class="<?= isset($errors['fio']) ? 'error-field' : '' ?>">
            <?php if (isset($errors['fio'])): ?>
                <span class="error-text"><?= htmlspecialchars($errors['fio'], ENT_QUOTES, 'UTF-8') ?></span>
            <?php endif; ?>
            <div class="help-text">Только буквы, пробелы, дефисы. До 150 символов.</div>
        </div>

        <div class="form-group">
            <label>Телефон <span class="required">*</span></label>
            <input type="tel" name="phone" value="<?= htmlspecialchars($formData['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                   class="<?= isset($errors['phone']) ? 'error-field' : '' ?>">
            <?php if (isset($errors['phone'])): ?>
                <span class="error-text"><?= htmlspecialchars($errors['phone'], ENT_QUOTES, 'UTF-8') ?></span>
            <?php endif; ?>
            <div class="help-text">Цифры, +, -, пробелы, скобки. 10-20 символов.</div>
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
            <div class="help-text">Выберите один или несколько языков</div>
        </div>

        <div class="form-group">
            <label>Биография</label>
            <textarea name="biography" rows="5"><?= htmlspecialchars($formData['biography'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
            <div class="help-text">Необязательное поле</div>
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

        <button type="submit">💾 Сохранить в БД (защищённо)</button>
    </form>
</div>
</body>
</html>