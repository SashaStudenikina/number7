<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Задание 4 — Валидация с Cookies</title>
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
            transition: 0.2s;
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
        hr { margin: 20px 0; border: none; border-top: 1px solid #e2e8f0; }
    </style>
</head>
<body>
<div class="container">
    <h1>📋 Задание 4</h1>
    <div class="sub">Валидация формы (на основе Задания 3) с Cookies — без БД</div>

    <?php if (!empty($messages)): ?>
        <?php foreach ($messages as $msg): ?>
            <?= $msg ?>
        <?php endforeach; ?>
    <?php endif; ?>

    <form method="POST" action="">
        <!-- ФИО -->
        <div class="form-group">
            <label>ФИО <span class="required">*</span></label>
            <input type="text" name="fio" value="<?= htmlspecialchars($values['fio'] ?? '') ?>"
                   class="<?= !empty($errors['fio']) ? 'error-field' : '' ?>">
            <div class="help-text">Только буквы, пробелы, дефисы. До 150 символов.</div>
        </div>

        <!-- Телефон -->
        <div class="form-group">
            <label>Телефон <span class="required">*</span></label>
            <input type="tel" name="phone" value="<?= htmlspecialchars($values['phone'] ?? '') ?>"
                   class="<?= !empty($errors['phone']) ? 'error-field' : '' ?>">
            <div class="help-text">Цифры, +, -, пробелы, скобки. 10-20 символов.</div>
        </div>

        <!-- Email -->
        <div class="form-group">
            <label>Email <span class="required">*</span></label>
            <input type="email" name="email" value="<?= htmlspecialchars($values['email'] ?? '') ?>"
                   class="<?= !empty($errors['email']) ? 'error-field' : '' ?>">
        </div>

        <!-- Дата рождения -->
        <div class="form-group">
            <label>Дата рождения <span class="required">*</span></label>
            <input type="date" name="birthdate" value="<?= htmlspecialchars($values['birthdate'] ?? '') ?>"
                   class="<?= !empty($errors['birthdate']) ? 'error-field' : '' ?>">
        </div>

        <!-- Пол -->
        <div class="form-group">
            <label>Пол <span class="required">*</span></label>
            <div class="radio-group">
                <label><input type="radio" name="gender" value="male" <?= ($values['gender'] ?? '') == 'male' ? 'checked' : '' ?>> Мужской</label>
                <label><input type="radio" name="gender" value="female" <?= ($values['gender'] ?? '') == 'female' ? 'checked' : '' ?>> Женский</label>
            </div>
        </div>

        <!-- Любимые языки -->
        <div class="form-group">
            <label>Любимые языки программирования <span class="required">*</span></label>
            <div class="languages-grid">
                <?php foreach (['Pascal', 'C', 'C++', 'JavaScript', 'PHP', 'Python', 'Java', 'Haskell', 'Clojure', 'Prolog', 'Scala', 'Go'] as $lang): ?>
                    <label>
                        <input type="checkbox" name="languages[]" value="<?= $lang ?>"
                            <?= in_array($lang, $values['languages'] ?? []) ? 'checked' : '' ?>>
                        <?= $lang ?>
                    </label>
                <?php endforeach; ?>
            </div>
            <?php if (!empty($errors['languages'])): ?>
                <span class="error-text">Выберите хотя бы один язык</span>
            <?php endif; ?>
        </div>

        <!-- Биография -->
        <div class="form-group">
            <label>Биография</label>
            <textarea name="biography" rows="5"><?= htmlspecialchars($values['biography'] ?? '') ?></textarea>
        </div>

        <!-- Чекбокс контракта -->
        <div class="form-group">
            <label class="checkbox-group">
                <input type="checkbox" name="contract" <?= !empty($values['contract']) ? 'checked' : '' ?>>
                Я ознакомлен(а) с контрактом <span class="required">*</span>
            </label>
            <?php if (!empty($errors['contract'])): ?>
                <span class="error-text">Необходимо подтвердить ознакомление</span>
            <?php endif; ?>
        </div>

        <button type="submit">💾 Сохранить</button>
    </form>
</div>
</body>
</html>