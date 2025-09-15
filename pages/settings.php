<?php

// Settings page: change login username/password stored in .env
require_once dirname(__DIR__) . '/includes/functions.php';

if (!isset($_SESSION['logged_in'])) {
    header('Location: index.php');
    exit;
}

$message = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_credentials'])) {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $confirm  = trim($_POST['confirm'] ?? '');

    if ($username === '' || $password === '') {
        $error = 'Username and password are required';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match';
    } else {
        $ok = updateEnv(dirname(__DIR__) . '/.env', [
            'LOGIN_USERNAME' => $username,
            'LOGIN_PASSWORD' => $password,
        ]);
        if ($ok) {
            $message = 'Credentials updated successfully. They will apply on next login.';
        } else {
            $error = 'Failed to update .env file. Check file permissions.';
        }
    }
}

$currentUser = getenv('LOGIN_USERNAME') ?: '';
$companyName = getenv('COMPANY_NAME') ?: '';
$companyAddress = getenv('COMPANY_ADDRESS') ?: '';
$companyPhone = getenv('COMPANY_PHONE') ?: '';
$companyToll = getenv('COMPANY_TOLL_FREE') ?: '';
$companyWebsite = getenv('COMPANY_WEBSITE') ?: '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_business'])) {
    $ok = updateEnv(dirname(__DIR__) . '/.env', [
        'COMPANY_NAME' => trim($_POST['COMPANY_NAME'] ?? ''),
        'COMPANY_ADDRESS' => trim($_POST['COMPANY_ADDRESS'] ?? ''),
        'COMPANY_PHONE' => trim($_POST['COMPANY_PHONE'] ?? ''),
        'COMPANY_TOLL_FREE' => trim($_POST['COMPANY_TOLL_FREE'] ?? ''),
        'COMPANY_WEBSITE' => trim($_POST['COMPANY_WEBSITE'] ?? ''),
    ]);
    if ($ok) {
        $message = ($message ? $message.' ' : '') . 'Business profile updated.';
        $companyName = getenv('COMPANY_NAME') ?: '';
        $companyAddress = getenv('COMPANY_ADDRESS') ?: '';
        $companyPhone = getenv('COMPANY_PHONE') ?: '';
        $companyToll = getenv('COMPANY_TOLL_FREE') ?: '';
        $companyWebsite = getenv('COMPANY_WEBSITE') ?: '';
    } else {
        $error = ($error ? $error.' ' : '') . 'Failed to update business profile.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_quotation_defaults'])) {
    $raw = trim($_POST['QUOTE_FOOTER_TEXT'] ?? '');
    // Store as single line with escaped newlines to avoid breaking .env parsing
    $escaped = str_replace(["\r\n", "\r", "\n"], "\\n", $raw);
    $updates = [
        'QUOTE_FOOTER_TEXT' => $escaped,
    ];
    if (isset($_POST['CURRENCY_SYMBOL'])) {
        $updates['CURRENCY_SYMBOL'] = trim($_POST['CURRENCY_SYMBOL']);
    }
    $ok = updateEnv(dirname(__DIR__) . '/.env', $updates);
    if ($ok) {
        $message = ($message ? $message.' ' : '') . 'Quotation defaults updated.';
    } else {
        $error = ($error ? $error.' ' : '') . 'Failed to update quotation defaults.';
    }
}
?>

<div class="mb-6">
    <h1 class="text-3xl font-bold text-gray-900">Settings</h1>
    <p class="text-gray-600 mt-2">Manage application login credentials</p>
    <?php if ($message): ?>
        <div class="mt-4 rounded-lg border border-green-300 bg-green-50 text-green-700 text-sm px-4 py-3"><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="mt-4 rounded-lg border border-red-300 bg-red-50 text-red-700 text-sm px-4 py-3"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
    <?php endif; ?>
    <?php if (!is_writable(dirname(__DIR__) . '/.env')): ?>
        <div class="mt-4 rounded-lg border border-yellow-300 bg-yellow-50 text-yellow-800 text-sm px-4 py-3">
            Warning: .env file may not be writable. Changes could fail.
        </div>
    <?php endif; ?>
    <div class="mt-4 p-4 rounded border bg-white">Current user: <span class="font-mono"><?php echo htmlspecialchars($currentUser, ENT_QUOTES, 'UTF-8'); ?></span></div>
</div>

<div class="space-y-6">
    <div class="bg-white rounded-lg shadow-md">
        <div class="p-6 border-b">
            <h2 class="text-xl font-semibold text-gray-900">Update Credentials</h2>
        </div>
        <div class="p-6">
            <form method="post" class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Username</label>
                        <input type="text" name="username" value="<?php echo htmlspecialchars($currentUser, ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">New Password</label>
                        <input type="password" name="password" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Confirm Password</label>
                        <input type="password" name="confirm" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent" required>
                    </div>
                </div>
                <div class="flex justify-end">
                    <button type="submit" name="update_credentials" class="bg-primary hover:bg-secondary text-white px-6 py-2 rounded-md font-medium transition-colors">
                        Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="bg-white rounded-lg shadow-md">
        <div class="p-6 border-b">
            <h2 class="text-xl font-semibold text-gray-900">Business Profile</h2>
            <p class="text-gray-600 text-sm">These details appear on quotation headers.</p>
        </div>
        <div class="p-6">
            <form method="post" class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Company Name</label>
                        <input type="text" name="COMPANY_NAME" value="<?php echo htmlspecialchars($companyName, ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Phone</label>
                        <input type="text" name="COMPANY_PHONE" value="<?php echo htmlspecialchars($companyPhone, ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Address</label>
                        <textarea name="COMPANY_ADDRESS" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent"><?php echo htmlspecialchars($companyAddress, ENT_QUOTES, 'UTF-8'); ?></textarea>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Toll Free</label>
                        <input type="text" name="COMPANY_TOLL_FREE" value="<?php echo htmlspecialchars($companyToll, ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Website</label>
                        <input type="text" name="COMPANY_WEBSITE" value="<?php echo htmlspecialchars($companyWebsite, ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent">
                    </div>
                </div>
                <div class="flex justify-end">
                    <button type="submit" name="update_business" class="bg-primary hover:bg-secondary text-white px-6 py-2 rounded-md font-medium transition-colors">Save Business Profile</button>
                </div>
            </form>
        </div>
    </div>

    <div class="bg-white rounded-lg shadow-md">
        <div class="p-6 border-b">
            <h2 class="text-xl font-semibold text-gray-900">Quotation Defaults</h2>
            <p class="text-sm text-gray-600">Default footer text shown on quotations.</p>
        </div>
        <div class="p-6">
            <?php $quoteFooter = getenv('QUOTE_FOOTER_TEXT') ?: ""; $currencySym = getenv('CURRENCY_SYMBOL') ?: '$'; ?>
            <form method="post" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Currency Symbol</label>
                    <input type="text" name="CURRENCY_SYMBOL" value="<?php echo htmlspecialchars($currencySym, ENT_QUOTES, 'UTF-8'); ?>" class="w-32 px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent">
                    <p class="text-xs text-gray-500 mt-1">Examples: $, ﷼, ₹, €, QAR</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Footer Text</label>
                    <textarea name="QUOTE_FOOTER_TEXT" rows="4" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent"><?php echo htmlspecialchars($quoteFooter, ENT_QUOTES, 'UTF-8'); ?></textarea>
                </div>
                <div class="flex justify-end">
                    <button type="submit" name="update_quotation_defaults" class="bg-primary hover:bg-secondary text-white px-6 py-2 rounded-md font-medium transition-colors">Save Defaults</button>
                </div>
            </form>
        </div>
    </div>
</div>
