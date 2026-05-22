<?php
/**
 * ЗАДАНИЕ 4 + ЗАДАНИЕ 7
 * Валидация формы с Cookies (без БД)
 */

ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

session_start();

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

header('Content-Type: text/html; charset=UTF-8');

$fields = [
    'fio' => ['required' => true, 'label' => 'ФИО', 'pattern' => '/^[а-яА-Яa-zA-Z\s\-]{1,150}$/u', 'error' => 'Только буквы, пробелы, дефисы'],
    'phone' => ['required' => true, 'label' => 'Телефон', 'pattern' => '/^[\d\+\-\(\)\s]{10,20}$/', 'error' => 'Цифры, +, -, (, ), пробелы'],
    'email' => ['required' => true, 'label' => 'Email', 'pattern' => '/^[^\s@]+@[^\s@]+\.[^\s@]+$/', 'error' => 'Некорректный email'],
    'birthdate' => ['required' => true, 'label' => 'Дата рождения', 'pattern' => '/^\d{4}-\d{2}-\d{2}$/', 'error' => 'Формат ГГГГ-ММ-ДД'],
    'gender' => ['required' => true, 'label' => 'Пол', 'pattern' => '/^(male|female)$/', 'error' => 'Выберите пол'],
    'biography' => ['required' => false, 'label' => 'Биография'],
    'contract' => ['required' => true, 'label' => 'Контракт', 'type' => 'checkbox']
];

if ($_SERVER['REQUEST_METHOD'] == 'GET') {
    $messages = [];
    $errors = [];
    $values = [];

    if (!empty($_COOKIE['save_success'])) {
        setcookie('save_success', '', time() - 3600, '/');
        $messages[] = '<div class="message success">✅ Данные сохранены в Cookies на год!</div>';
    }

    foreach (['fio', 'phone', 'email', 'birthdate', 'gender', 'biography'] as $field) {
        $errors[$field] = !empty($_COOKIE[$field . '_error']);
        if ($errors[$field]) {
            setcookie($field . '_error', '', time() - 3600, '/');
            $messages[] = '<div class="message error">❌ Ошибка в поле "' . $fields[$field]['label'] . '": ' . $fields[$field]['error'] . '</div>';
        }
    }
    
    $errors['contract'] = !empty($_COOKIE['contract_error']);
    if ($errors['contract']) {
        setcookie('contract_error', '', time() - 3600, '/');
        $messages[] = '<div class="message error">❌ Ошибка: необходимо подтвердить контракт</div>';
    }

    foreach (['fio', 'phone', 'email', 'birthdate', 'gender', 'biography'] as $field) {
        $values[$field] = $_COOKIE[$field . '_value'] ?? '';
    }
    $values['contract'] = $_COOKIE['contract_value'] ?? '';

    include 'form4.php';
} else {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die('Ошибка CSRF');
    }
    
    $has_errors = false;
    foreach (['fio', 'phone', 'email', 'birthdate', 'gender', 'biography'] as $field) {
        $value = trim($_POST[$field] ?? '');
        if ($fields[$field]['required'] && empty($value)) {
            setcookie($field . '_error', '1', 0, '/');
            $has_errors = true;
        } elseif (!empty($value) && isset($fields[$field]['pattern']) && !preg_match($fields[$field]['pattern'], $value)) {
            setcookie($field . '_error', '1', 0, '/');
            $has_errors = true;
        }
        setcookie($field . '_value', $value, time() + 30 * 24 * 60 * 60, '/');
    }
    
    $contract = isset($_POST['contract']) && $_POST['contract'] == 'on';
    if (!$contract) {
        setcookie('contract_error', '1', 0, '/');
        $has_errors = true;
    }
    setcookie('contract_value', $contract ? '1' : '', time() + 30 * 24 * 60 * 60, '/');
    
    if ($has_errors) {
        header('Location: index4.php');
        exit();
    }
    
    foreach (['fio', 'phone', 'email', 'birthdate', 'gender', 'biography'] as $field) {
        setcookie($field . '_error', '', time() - 3600, '/');
        if (!empty($_POST[$field])) {
            setcookie($field . '_value', $_POST[$field], time() + 365 * 24 * 60 * 60, '/');
        }
    }
    setcookie('contract_error', '', time() - 3600, '/');
    setcookie('contract_value', '1', time() + 365 * 24 * 60 * 60, '/');
    setcookie('save_success', '1', time() + 365 * 24 * 60 * 60, '/');
    
    header('Location: index4.php');
    exit();
}
?>