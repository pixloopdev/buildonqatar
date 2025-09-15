<?php


include 'includes/db.php';

// Ensure uploads directory exists for logo
$uploadDir = dirname(__DIR__) . '/uploads';
if (!is_dir($uploadDir)) {
    @mkdir($uploadDir, 0775, true);
}
$companyLogoPath = $uploadDir . '/company_logo.png';
$companyLogoUrl = 'uploads/company_logo.png';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Remove logo
    if (isset($_POST['remove_logo'])) {
        if (file_exists($companyLogoPath)) { @unlink($companyLogoPath); }
    }

    // Handle logo upload if provided
    if (!empty($_FILES['company_logo']['tmp_name']) && is_uploaded_file($_FILES['company_logo']['tmp_name'])) {
        @move_uploaded_file($_FILES['company_logo']['tmp_name'], $companyLogoPath);
    }

    // Quick-create client from a vendor
    if (isset($_POST['create_client_from_vendor']) && isset($_POST['vendor_id'])) {
        $vid = (int)$_POST['vendor_id'];
        $stmt = $pdo->prepare("SELECT * FROM vendors WHERE id = ?");
        $stmt->execute([$vid]);
        if ($v = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $ins = $pdo->prepare("INSERT INTO clients (name, contact, email, phone, address) VALUES (?, ?, ?, ?, ?)");
            $ins->execute([
                $v['name'] ?? '',
                $v['contact'] ?? null,
                $v['email'] ?? null,
                $v['phone'] ?? null,
                $v['address'] ?? null,
            ]);
            $newId = $pdo->lastInsertId();
            header('Location: index.php?page=quotations&new_client_id=' . urlencode($newId));
            exit;
        }
    }

    if (isset($_POST['add']) && empty($_POST['edit_id'])) {

        // Build total from item rows
        $descs = $_POST['item_description'] ?? [];
        $qtys = $_POST['item_quantity'] ?? [];
        $prices = $_POST['item_price'] ?? [];
        $discount = floatval($_POST['discount'] ?? 0);
        $subtotal = 0.0;
        $n = max(count($descs), count($qtys), count($prices));
        for ($i = 0; $i < $n; $i++) {
            $q = isset($qtys[$i]) ? floatval($qtys[$i]) : 0;
            $p = isset($prices[$i]) ? floatval($prices[$i]) : 0;
            $d = isset($descs[$i]) ? trim($descs[$i]) : '';
            if ($d === '' && $q <= 0 && $p <= 0) continue;
            $subtotal += ($q * $p);
        }
        $totalAmount = max(0, $subtotal - $discount);

        $stmt = $pdo->prepare("INSERT INTO quotations (client_id, project_id, date, total_amount) VALUES (?, ?, ?, ?)");
        $stmt->execute([$_POST['client_id'], $_POST['project_id'], $_POST['date'], $totalAmount]);
        $qid = $pdo->lastInsertId();

        // Insert quotation items
        if ($qid) {
            $iStmt = $pdo->prepare("INSERT INTO quotation_items (quotation_id, description, quantity, price, total) VALUES (?, ?, ?, ?, ?)");
            for ($i = 0; $i < $n; $i++) {
                $d = isset($descs[$i]) ? trim($descs[$i]) : '';
                $q = isset($qtys[$i]) ? floatval($qtys[$i]) : 0;
                $p = isset($prices[$i]) ? floatval($prices[$i]) : 0;
                if ($d === '' && $q <= 0 && $p <= 0) continue;
                $iStmt->execute([$qid, $d, $q, $p, $q * $p]);
            }
        }

    } elseif ((isset($_POST['add']) && !empty($_POST['edit_id'])) || isset($_POST['save'])) {

        // Update an existing quotation and its items
        $qid = (int)($_POST['edit_id'] ?? 0);
        if ($qid > 0) {
            $descs = $_POST['item_description'] ?? [];
            $qtys = $_POST['item_quantity'] ?? [];
            $prices = $_POST['item_price'] ?? [];
            $discount = floatval($_POST['discount'] ?? 0);
            $subtotal = 0.0;
            $n = max(count($descs), count($qtys), count($prices));
            for ($i = 0; $i < $n; $i++) {
                $qv = isset($qtys[$i]) ? floatval($qtys[$i]) : 0;
                $pv = isset($prices[$i]) ? floatval($prices[$i]) : 0;
                $dv = isset($descs[$i]) ? trim($descs[$i]) : '';
                if ($dv === '' && $qv <= 0 && $pv <= 0) continue;
                $subtotal += ($qv * $pv);
            }
            $totalAmount = max(0, $subtotal - $discount);

            $stmt = $pdo->prepare("UPDATE quotations SET client_id=?, project_id=?, date=?, total_amount=? WHERE id=?");
            $stmt->execute([$_POST['client_id'], $_POST['project_id'], $_POST['date'], $totalAmount, $qid]);

            // Replace items
            $pdo->prepare("DELETE FROM quotation_items WHERE quotation_id = ?")->execute([$qid]);
            $iStmt = $pdo->prepare("INSERT INTO quotation_items (quotation_id, description, quantity, price, total) VALUES (?, ?, ?, ?, ?)");
            for ($i = 0; $i < $n; $i++) {
                $d = isset($descs[$i]) ? trim($descs[$i]) : '';
                $qv = isset($qtys[$i]) ? floatval($qtys[$i]) : 0;
                $pv = isset($prices[$i]) ? floatval($prices[$i]) : 0;
                if ($d === '' && $qv <= 0 && $pv <= 0) continue;
                $iStmt->execute([$qid, $d, $qv, $pv, $qv * $pv]);
            }
        }

        header('Location: index.php?page=quotations');
        exit;

    } elseif (isset($_POST['update'])) {

        $stmt = $pdo->prepare("UPDATE quotations SET client_id=?, project_id=?, date=?, total_amount=? WHERE id=?");

        $stmt->execute([$_POST['client_id'], $_POST['project_id'], $_POST['date'], $_POST['total_amount'], $_POST['id']]);

    }

}

if (isset($_GET['delete'])) {

    $stmt = $pdo->prepare("DELETE FROM quotations WHERE id=?");

    $stmt->execute([$_GET['delete']]);

}

$quotations = $pdo->query("SELECT q.*, c.name as client_name, p.name as project_name FROM quotations q LEFT JOIN clients c ON q.client_id = c.id LEFT JOIN projects p ON q.project_id = p.id")->fetchAll();
$currencySym = function_exists('currency_symbol') ? currency_symbol() : (getenv('CURRENCY_SYMBOL') ?: '$');

$clients = $pdo->query("SELECT id, name FROM clients")->fetchAll();

$projects = $pdo->query("SELECT id, name FROM projects")->fetchAll();
$vendors = $pdo->query("SELECT id, name, contact, email, phone FROM vendors ORDER BY name ASC")->fetchAll();
$newClientId = isset($_GET['new_client_id']) ? intval($_GET['new_client_id']) : null;

// Prefill state for duplicate → opens add form with items
$duplicateQuote = null;
$duplicateItems = [];
$editQuote = null;
$editItems = [];
$prefillClientId = null;
$prefillProjectId = null;
$prefillDate = null;
$showAddForm = false;
$isEditMode = false;
if (isset($_GET['duplicate'])) {
    $showAddForm = true;
    $dupId = (int) $_GET['duplicate'];
    $q = $pdo->prepare("SELECT * FROM quotations WHERE id = ?");
    $q->execute([$dupId]);
    $duplicateQuote = $q->fetch(PDO::FETCH_ASSOC);
    if ($duplicateQuote) {
        $prefillClientId = $duplicateQuote['client_id'] ?? null;
        $prefillProjectId = $duplicateQuote['project_id'] ?? null;
        $prefillDate = $duplicateQuote['date'] ?? null;
        $it = $pdo->prepare("SELECT description, quantity, price FROM quotation_items WHERE quotation_id = ?");
        $it->execute([$dupId]);
        $duplicateItems = $it->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }
}

// Edit mode: open full composer with existing data
if (isset($_GET['edit'])) {
    $showAddForm = true;
    $isEditMode = true;
    $editId = (int) $_GET['edit'];
    $q = $pdo->prepare("SELECT * FROM quotations WHERE id = ?");
    $q->execute([$editId]);
    $editQuote = $q->fetch(PDO::FETCH_ASSOC);
    if ($editQuote) {
        $prefillClientId = $editQuote['client_id'] ?? null;
        $prefillProjectId = $editQuote['project_id'] ?? null;
        $prefillDate = $editQuote['date'] ?? null;
        $it = $pdo->prepare("SELECT description, quantity, price FROM quotation_items WHERE quotation_id = ?");
        $it->execute([$editId]);
        $editItems = $it->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }
}

// Decide which set of items to prefill (duplicate or edit)
$prefillItems = !empty($editItems) ? $editItems : $duplicateItems;

?>

<div class="mb-6">
    <h1 class="text-3xl font-bold text-gray-900">Quotations</h1>
    <p class="text-gray-600 mt-2">Manage project quotations and track their approval status</p>
</div>

<div class="space-y-6">
    <div class="bg-white rounded-lg shadow-md">
        <div class="p-6 border-b">
            <div class="flex items-center justify-between">
                <h2 class="text-xl font-semibold text-gray-900">Quotation Management</h2>
                <button class="bg-primary hover:bg-secondary text-white px-4 py-2 rounded-lg text-sm font-medium transition-colors" onclick="document.getElementById('addForm').classList.toggle('hidden')">
                    <i class="fas fa-plus mr-2"></i>Add Quotation
                </button>
            </div>
        </div>

        <div id="addForm" class="<?php echo $showAddForm ? '' : 'hidden '; ?>p-6 border-b bg-gray-50">
            <form method="post" enctype="multipart/form-data" class="space-y-6" id="quotationAddForm">
                <!-- Header: business, title, summary, and logo -->
                <div class="border rounded-xl bg-white">
                    <div class="px-4 py-3 border-b flex items-center justify-between">
                        <div class="font-semibold text-gray-700">Business address and contact details, title, summary, and logo</div>
                        <button type="button" class="text-gray-500" onclick="this.closest('.border').classList.toggle('collapsed')"><i class="fas fa-angle-down"></i></button>
                    </div>
                    <div class="p-4 grid grid-cols-1 lg:grid-cols-3 gap-4 items-start">
                        <div>
                            <div class="border rounded-lg p-4 flex items-center justify-center min-h-[150px] bg-gray-50">
                                <?php if (file_exists($companyLogoPath)): ?>
                                    <img src="<?php echo $companyLogoUrl; ?>?t=<?php echo time(); ?>" alt="Company Logo" class="max-h-32 object-contain">
                                <?php else: ?>
                                    <span class="text-gray-400">No logo uploaded</span>
                                <?php endif; ?>
                            </div>
                            <div class="mt-3 flex items-center space-x-3">
                                <input type="file" name="company_logo" accept="image/*" class="text-sm">
                                <?php if (file_exists($companyLogoPath)): ?>
                                <button name="remove_logo" value="1" class="text-primary text-sm" onclick="return confirm('Remove current logo?')">Remove logo</button>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="lg:col-span-2">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Document Title</label>
                                    <input type="text" class="w-full px-3 py-2 border rounded-md" value="Quotation" readonly>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Project name :</label>
                                    <input type="text" class="w-full px-3 py-2 border rounded-md" placeholder="Optional">
                                </div>
                            </div>
                            <?php 
                                $cn = getenv('COMPANY_NAME') ?: '';
                                $ca = getenv('COMPANY_ADDRESS') ?: '';
                                $cp = getenv('COMPANY_PHONE') ?: '';
                                $ct = getenv('COMPANY_TOLL_FREE') ?: '';
                                $cw = getenv('COMPANY_WEBSITE') ?: '';
                            ?>
                            <div class="mt-4 text-center">
                                <div class="font-semibold text-gray-900 uppercase"><?php echo htmlspecialchars($cn); ?></div>
                                <div class="text-gray-700 whitespace-pre-line"><?php echo nl2br(htmlspecialchars($ca)); ?></div>
                                <?php if ($cp): ?><div class="text-gray-700">Mobile: <?php echo htmlspecialchars($cp); ?></div><?php endif; ?>
                                <?php if ($ct): ?><div class="text-gray-700">Toll free: <?php echo htmlspecialchars($ct); ?></div><?php endif; ?>
                                <?php if ($cw): ?><div class="text-gray-700"><?php echo htmlspecialchars($cw); ?></div><?php endif; ?>
                                <div class="mt-2"><a class="text-primary text-sm" href="index.php?page=settings">Edit your business address and contact details</a></div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
                    <div class="lg:col-span-1">
                        <div class="border rounded-xl bg-white p-4 h-full">
                            <div class="flex items-center justify-between mb-3">
                                <div class="font-semibold text-gray-700">Customer</div>
                                <button type="button" class="text-primary text-sm" onclick="openVendorModal()">+ Add customer from Vendors</button>
                            </div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Select Customer</label>
                            <select id="client_id" name="client_id" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent" required>
                                <option value="">Select Client</option>
                                <?php foreach ($clients as $client): ?>
                                <option value="<?php echo $client['id']; ?>" <?php echo (($newClientId && (int)$client['id']===$newClientId) || ($prefillClientId && (int)$client['id']===$prefillClientId)) ? 'selected' : ''; ?>><?php echo htmlspecialchars($client['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <label class="block text-sm font-medium text-gray-700 mt-4 mb-1">Project</label>
                            <select name="project_id" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent" required>
                                <option value="">Select Project</option>
                                <?php foreach ($projects as $project): ?>
                                <option value="<?php echo $project['id']; ?>" <?php echo ($prefillProjectId && (int)$project['id']===$prefillProjectId) ? 'selected' : ''; ?>><?php echo htmlspecialchars($project['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="lg:col-span-2 grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Estimate number</label>
                            <input type="text" id="estimate_no" class="w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-50" readonly>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Customer ref</label>
                            <input type="text" id="customer_ref" class="w-full px-3 py-2 border border-gray-300 rounded-md" placeholder="#optional">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Date</label>
                            <input type="date" name="date" id="q_date" value="<?php echo htmlspecialchars($prefillDate ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent" required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Valid until</label>
                            <input type="date" id="valid_until" class="w-full px-3 py-2 border border-gray-300 rounded-md">
                            <p class="text-xs text-gray-500">Within 15 days</p>
                        </div>
                    </div>
                </div>

                <div class="border rounded-xl bg-white">
                    <div class="px-4 py-3 border-b flex items-center justify-between">
                        <div class="font-semibold text-gray-700">Items</div>
                        <button type="button" class="text-primary text-sm" onclick="addItemRow()">+ Add item</button>
                    </div>
                    <div class="p-4 overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead class="text-gray-500">
                                <tr>
                                    <th class="text-left pb-2">Description</th>
                                    <th class="text-right pb-2 w-28">Qty</th>
                                    <th class="text-right pb-2 w-32">Price</th>
                                    <th class="text-right pb-2 w-32">Amount</th>
                                    <th class="w-10"></th>
                                </tr>
                            </thead>
                            <tbody id="itemsBody"></tbody>
                        </table>
                    </div>
                    <div class="px-4 py-3 border-t">
                        <div class="flex items-center justify-end space-x-6">
                            <div class="flex items-center space-x-2">
                                <label class="text-sm text-gray-700">Discount</label>
                                <input type="number" step="0.01" name="discount" id="discount" value="0" class="w-28 px-2 py-1 border rounded text-right">
                            </div>
                            <div class="hidden md:flex items-center space-x-2">
                                <label class="text-sm text-gray-700">Total</label>
                                <select id="currency" class="px-2 py-1 border rounded text-sm">
                                    <option>QAR (﷼) - Qatari riyal</option>
                                </select>
                            </div>
                            <div class="text-sm text-gray-600">Subtotal: <span id="subtotal" class="font-semibold text-gray-900">0.00</span></div>
                            <div class="text-sm text-gray-600">Total: <span id="total" class="font-semibold text-gray-900">0.00</span></div>
                        </div>
                    </div>
                </div>

                <!-- Footer / Notes section -->
                <div class="border rounded-xl bg-white">
                    <div class="px-4 py-3 border-b flex items-center justify-between">
                        <div class="font-semibold text-gray-700">Footer</div>
                        <button type="button" class="text-gray-500" onclick="this.closest('.border').classList.toggle('collapsed')"><i class="fas fa-angle-up"></i></button>
                    </div>
                    <div class="p-4">
                        <?php $defaultFooter = getenv('QUOTE_FOOTER_TEXT') ?: 'We hope that the above quotation is submitted in line with your requirements. If you need any further information, please do not hesitate to contact us. Yours faithfully.'; $defaultFooter = str_replace('\\n', "\n", $defaultFooter); ?>
                        <textarea name="footer_text" rows="3" class="w-full px-3 py-2 border rounded-md" placeholder="Enter footer text..."><?php echo htmlspecialchars($defaultFooter, ENT_QUOTES, 'UTF-8'); ?></textarea>
                    </div>
                </div>

                <div class="flex justify-end space-x-3">
                    <button type="button" class="px-4 py-2 text-gray-700 bg-gray-200 rounded-md hover:bg-gray-300 transition-colors" onclick="document.getElementById('addForm').classList.add('hidden')">Cancel</button>
                    <?php if ($isEditMode && isset($editId) && $editId): ?>
                        <input type="hidden" name="edit_id" value="<?php echo (int)$editId; ?>">
                        <button type="submit" name="add" class="bg-primary hover:bg-secondary text-white px-6 py-2 rounded-md font-medium transition-colors">
                            <i class="fas fa-save mr-2"></i>Update Quotation
                        </button>
                    <?php else: ?>
                        <button type="submit" name="add" class="bg-primary hover:bg-secondary text-white px-6 py-2 rounded-md font-medium transition-colors">
                            <i class="fas fa-save mr-2"></i>Add Quotation
                        </button>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <div class="p-6">
            <div class="overflow-x-auto">
                <table class="w-full table-auto">

        <thead class="bg-gray-50">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Client</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Project</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total Amount</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
            </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
            <?php foreach ($quotations as $quotation): ?>
            <tr class="hover:bg-gray-50">
                <td class="px-6 py-4 whitespace-nowrap">
                    <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($quotation['client_name'] ?? 'N/A'); ?></div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <div class="text-sm text-gray-900"><?php echo htmlspecialchars($quotation['project_name'] ?? 'N/A'); ?></div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <div class="text-sm text-gray-900"><?php echo date('M d, Y', strtotime($quotation['date'])); ?></div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full
                        <?php
                        switch($quotation['status']) {
                            case 'approved': echo 'bg-green-100 text-green-800'; break;
                            case 'pending': echo 'bg-yellow-100 text-yellow-800'; break;
                            case 'rejected': echo 'bg-red-100 text-red-800'; break;
                            default: echo 'bg-gray-100 text-gray-800';
                        }
                        ?>">
                        <?php echo ucfirst($quotation['status'] ?? 'pending'); ?>
                    </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <div class="text-sm text-gray-900"><?php echo htmlspecialchars($currencySym); ?><?php echo number_format($quotation['total_amount'], 2); ?></div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-3">
                    <a href="pages/quotation_view.php?id=<?php echo $quotation['id']; ?>" class="text-gray-700 hover:text-gray-900">
                        <i class="fas fa-eye"></i> View
                    </a>
                    <a href="pages/quotation_view.php?id=<?php echo $quotation['id']; ?>&print=1" target="_blank" class="text-gray-700 hover:text-gray-900">
                        <i class="fas fa-print"></i> Print
                    </a>
                    <a href="?page=quotations&duplicate=<?php echo $quotation['id']; ?>" class="text-gray-700 hover:text-gray-900" onclick="return confirm('Duplicate this quotation?')">
                        <i class="fas fa-copy"></i> Duplicate
                    </a>
                    <a href="?page=quotations&edit=<?php echo $quotation['id']; ?>" class="text-primary hover:text-secondary">
                        <i class="fas fa-edit"></i> Edit
                    </a>
                    <a href="?page=quotations&delete=<?php echo $quotation['id']; ?>" class="text-red-600 hover:text-red-900" onclick="return confirm('Are you sure you want to delete this quotation?')">
                        <i class="fas fa-trash"></i> Delete
                    </a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
</div>

<div id="editModal" class="hidden fixed z-10 inset-0 overflow-y-auto">
    <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 transition-opacity" aria-hidden="true">
            <div class="absolute inset-0 bg-gray-500 opacity-75"></div>
        </div>
        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
        <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
            <form method="post">
                <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                    <h3 class="text-lg leading-6 font-medium text-gray-900 mb-4">Edit Quotation</h3>
                    <input type="hidden" id="edit-id" name="id">
                    <div class="mb-4">
                        <label for="edit-client_id" class="block text-sm font-medium text-gray-700">Client</label>
                        <select name="client_id" id="edit-client_id" class="mt-1 block w-full pl-3 pr-10 py-2 text-base border-gray-300 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm rounded-md">
                            <?php foreach ($clients as $client): ?>
                            <option value="<?php echo $client['id']; ?>"><?php echo $client['name']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-4">
                        <label for="edit-project_id" class="block text-sm font-medium text-gray-700">Project</label>
                        <select name="project_id" id="edit-project_id" class="mt-1 block w-full pl-3 pr-10 py-2 text-base border-gray-300 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm rounded-md">
                            <?php foreach ($projects as $project): ?>
                            <option value="<?php echo $project['id']; ?>"><?php echo $project['name']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-4">
                        <label for="edit-date" class="block text-sm font-medium text-gray-700">Date</label>
                        <input type="date" name="date" id="edit-date" class="mt-1 block w-full shadow-sm sm:text-sm border-gray-300 rounded-md">
                    </div>
                    <div class="mb-4">
                        <label for="edit-total_amount" class="block text-sm font-medium text-gray-700">Total Amount</label>
                        <input type="number" step="0.01" name="total_amount" id="edit-total_amount" class="mt-1 block w-full shadow-sm sm:text-sm border-gray-300 rounded-md">
                    </div>
                    <div class="mb-4">
                        <label for="edit-status" class="block text-sm font-medium text-gray-700">Status</label>
                        <select name="status" id="edit-status" class="mt-1 block w-full pl-3 pr-10 py-2 text-base border-gray-300 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm rounded-md">
                            <option value="pending">Pending</option>
                            <option value="approved">Approved</option>
                            <option value="rejected">Rejected</option>
                        </select>
                    </div>
                </div>
                <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                    <button type="submit" name="update" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-primary text-base font-medium text-white hover:bg-secondary focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500 sm:ml-3 sm:w-auto sm:text-sm">
                        Update
                    </button>
                    <button type="button" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm" onclick="closeEditModal()">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
    // Prefill meta
    // Duplicate payload from server (if present)
    window.prefillItems = <?php echo json_encode($prefillItems); ?>;
    (function(){
        const d=new Date();
        const pad=n=>String(n).padStart(2,'0');
        const today=d.getFullYear()+"-"+pad(d.getMonth()+1)+"-"+pad(d.getDate());
        const valid=new Date(d.getTime()+15*24*60*60*1000);
        const validStr=valid.getFullYear()+"-"+pad(valid.getMonth()+1)+"-"+pad(valid.getDate());
        const est='QBU'+d.getFullYear().toString().slice(-2)+pad(d.getMonth()+1)+pad(d.getDate())+'-'+Math.floor(Math.random()*90+10);
        if(document.getElementById('q_date') && !document.getElementById('q_date').value) document.getElementById('q_date').value=today;
        if(document.getElementById('valid_until')) document.getElementById('valid_until').value=validStr;
        if(document.getElementById('estimate_no')) document.getElementById('estimate_no').value=est;
    })();

    function currency(n){return (Number(n)||0).toFixed(2)}
    function recalc(){
        let subtotal=0;
        document.querySelectorAll('#itemsBody tr').forEach(tr=>{
            const q=parseFloat(tr.querySelector('.it-qty')?.value||'0');
            const p=parseFloat(tr.querySelector('.it-price')?.value||'0');
            const amt=q*p; subtotal+=amt;
            const el=tr.querySelector('.it-amount'); if(el) el.textContent=currency(amt);
        });
        const subEl=document.getElementById('subtotal'); if(subEl) subEl.textContent=currency(subtotal);
        const disc=parseFloat(document.getElementById('discount')?.value||'0');
        const totEl=document.getElementById('total'); if(totEl) totEl.textContent=currency(Math.max(0, subtotal-disc));
    }
    function addItemRow(desc='',qty='',price=''){
        const tr=document.createElement('tr');
        tr.innerHTML=`
            <td class="py-1 pr-2"><input name="item_description[]" value="${desc}" class="w-full px-2 py-1 border rounded" placeholder="Description"></td>
            <td class="py-1 pr-2 text-right"><input name="item_quantity[]" value="${qty}" type="number" step="0.01" class="it-qty w-24 px-2 py-1 border rounded text-right"></td>
            <td class="py-1 pr-2 text-right"><input name="item_price[]" value="${price}" type="number" step="0.01" class="it-price w-28 px-2 py-1 border rounded text-right"></td>
            <td class="py-1 pr-2 text-right"><span class="it-amount">0.00</span></td>
            <td class="py-1 text-right"><button type="button" class="text-red-600 hover:text-red-800 flex items-center space-x-1" onclick="this.closest('tr').remove(); recalc();"><i class="fas fa-trash"></i><span class="hidden sm:inline">Remove</span></button></td>`;
        document.getElementById('itemsBody')?.appendChild(tr);
        tr.querySelector('.it-qty')?.addEventListener('input', recalc);
        tr.querySelector('.it-price')?.addEventListener('input', recalc);
        recalc();
    }
    document.getElementById('discount')?.addEventListener('input', recalc);
    if(document.getElementById('itemsBody')) {
        if (Array.isArray(window.prefillItems) && window.prefillItems.length) {
            window.prefillItems.forEach(function(it){
                addItemRow(it.description || '', it.quantity || '', it.price || '');
            });
        } else {
            addItemRow(); addItemRow(); addItemRow(); addItemRow();
        }
    }

    function openVendorModal(){ document.getElementById('vendorModal')?.classList.remove('hidden'); }
    function closeVendorModal(){ document.getElementById('vendorModal')?.classList.add('hidden'); }
    window.addItemRow=addItemRow; window.openVendorModal=openVendorModal; window.closeVendorModal=closeVendorModal;

function editQuotation(quotation) {
    document.getElementById('editModal').classList.remove('hidden');
    document.getElementById('edit-id').value = quotation.id;
    document.getElementById('edit-client_id').value = quotation.client_id;
    document.getElementById('edit-project_id').value = quotation.project_id;
    document.getElementById('edit-date').value = quotation.date;
    document.getElementById('edit-total_amount').value = quotation.total_amount;
    document.getElementById('edit-status').value = quotation.status;
}

function closeEditModal() {
    document.getElementById('editModal').classList.add('hidden');
}

</script>

<!-- Vendor -> Customer Modal -->
<div id="vendorModal" class="hidden fixed z-20 inset-0 overflow-y-auto">
  <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
    <div class="fixed inset-0 transition-opacity" aria-hidden="true">
      <div class="absolute inset-0 bg-gray-900 opacity-50" onclick="closeVendorModal()"></div>
    </div>
    <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
    <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-2xl sm:w-full">
      <div class="px-6 py-4 border-b flex items-center justify-between">
        <h3 class="text-lg font-semibold text-gray-900">Add customer from Vendors</h3>
        <button class="text-gray-500" onclick="closeVendorModal()"><i class="fas fa-times"></i></button>
      </div>
      <div class="p-6 max-h-[60vh] overflow-y-auto">
        <table class="min-w-full text-sm">
          <thead class="text-gray-500">
            <tr>
              <th class="text-left pb-2">Vendor</th>
              <th class="text-left pb-2">Contact</th>
              <th class="text-left pb-2">Email</th>
              <th class="text-left pb-2">Phone</th>
              <th class="w-32"></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($vendors as $v): ?>
            <tr class="border-t">
              <td class="py-2"><?php echo htmlspecialchars($v['name']); ?></td>
              <td class="py-2"><?php echo htmlspecialchars($v['contact'] ?? ''); ?></td>
              <td class="py-2"><?php echo htmlspecialchars($v['email'] ?? ''); ?></td>
              <td class="py-2"><?php echo htmlspecialchars($v['phone'] ?? ''); ?></td>
              <td class="py-2 text-right">
                <form method="post">
                  <input type="hidden" name="vendor_id" value="<?php echo $v['id']; ?>">
                  <button name="create_client_from_vendor" value="1" class="px-3 py-1 bg-primary text-white rounded">Use as customer</button>
                </form>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div class="px-6 py-3 bg-gray-50 text-right">
        <button class="px-4 py-2 bg-white border rounded" onclick="closeVendorModal()">Close</button>
      </div>
    </div>
  </div>
</div>
