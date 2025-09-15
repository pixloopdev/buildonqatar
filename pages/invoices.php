<?php


include 'includes/db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    if (isset($_POST['add'])) {

        $stmt = $pdo->prepare("INSERT INTO invoices (quotation_id, client_id, date, total_amount) VALUES (?, ?, ?, ?)");

        $stmt->execute([$_POST['quotation_id'], $_POST['client_id'], $_POST['date'], $_POST['total_amount']]);

    } elseif (isset($_POST['update'])) {

        $stmt = $pdo->prepare("UPDATE invoices SET quotation_id=?, client_id=?, date=?, total_amount=? WHERE id=?");

        $stmt->execute([$_POST['quotation_id'], $_POST['client_id'], $_POST['date'], $_POST['total_amount'], $_POST['id']]);

    }

}

if (isset($_GET['delete'])) {

    $stmt = $pdo->prepare("DELETE FROM invoices WHERE id=?");

    $stmt->execute([$_GET['delete']]);

}

$invoices = $pdo->query("SELECT i.*, q.total_amount as quotation_amount, c.name as client_name FROM invoices i LEFT JOIN quotations q ON i.quotation_id = q.id LEFT JOIN clients c ON i.client_id = c.id")->fetchAll();

$quotations = $pdo->query("SELECT id, client_id, date, total_amount FROM quotations WHERE status = 'approved'")->fetchAll();

$clients = $pdo->query("SELECT id, name FROM clients")->fetchAll();

?>

<div class="mb-6">
    <h1 class="text-3xl font-bold text-gray-900">Invoices</h1>
    <p class="text-gray-600 mt-2">Manage project invoices and track payment status</p>
</div>

<div class="space-y-6">
    <div class="bg-white rounded-lg shadow-md">
        <div class="p-6 border-b">
            <div class="flex items-center justify-between">
                <h2 class="text-xl font-semibold text-gray-900">Invoice Management</h2>
                <button class="bg-primary hover:bg-secondary text-white px-4 py-2 rounded-lg text-sm font-medium transition-colors" onclick="document.getElementById('addForm').classList.toggle('hidden')">
                    <i class="fas fa-plus mr-2"></i>Add Invoice
                </button>
            </div>
        </div>

        <div id="addForm" class="hidden p-6 border-b bg-gray-50">
            <form method="post" class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Quotation</label>
                        <select name="quotation_id" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent" required>
                            <option value="">Select Quotation</option>
                            <?php foreach ($quotations as $quotation): ?>
                            <option value="<?php echo $quotation['id']; ?>" data-client-id="<?php echo $quotation['client_id']; ?>" data-amount="<?php echo $quotation['total_amount']; ?>" data-date="<?php echo $quotation['date']; ?>">Q#<?php echo $quotation['id']; ?> — $<?php echo number_format($quotation['total_amount'], 2); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Client</label>
                        <select name="client_id" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent" required>
                            <option value="">Select Client</option>
                            <?php foreach ($clients as $client): ?>
                            <option value="<?php echo $client['id']; ?>"><?php echo htmlspecialchars($client['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Date</label>
                        <input type="date" name="date" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Total Amount</label>
                        <input type="number" step="0.01" name="total_amount" placeholder="0.00" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent" required>
                    </div>
                </div>
                <div class="flex justify-end space-x-3">
                    <button type="button" class="px-4 py-2 text-gray-700 bg-gray-200 rounded-md hover:bg-gray-300 transition-colors" onclick="document.getElementById('addForm').classList.add('hidden')">Cancel</button>
                    <button type="submit" name="add" class="bg-primary hover:bg-secondary text-white px-6 py-2 rounded-md font-medium transition-colors">
                        <i class="fas fa-save mr-2"></i>Add Invoice
                    </button>
                </div>
            </form>
        </div>

        <div class="p-6">
            <div class="overflow-x-auto">
                <table class="w-full table-auto">

        <thead class="bg-gray-50">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Quotation Amount</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Client</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total Amount</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Paid Amount</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Balance</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
            </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
            <?php foreach ($invoices as $invoice): ?>
            <tr class="hover:bg-gray-50">
                <td class="px-6 py-4 whitespace-nowrap">
                    <div class="text-sm text-gray-900">$<?php echo number_format($invoice['quotation_amount'] ?? 0, 2); ?></div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($invoice['client_name'] ?? 'N/A'); ?></div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <div class="text-sm text-gray-900"><?php echo date('M d, Y', strtotime($invoice['date'])); ?></div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full
                        <?php
                        switch($invoice['status']) {
                            case 'paid': echo 'bg-green-100 text-green-800'; break;
                            case 'unpaid': echo 'bg-red-100 text-red-800'; break;
                            case 'partially_paid': echo 'bg-yellow-100 text-yellow-800'; break;
                            default: echo 'bg-gray-100 text-gray-800';
                        }
                        ?>">
                        <?php echo ucfirst(str_replace('_', ' ', $invoice['status'] ?? 'unpaid')); ?>
                    </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <div class="text-sm text-gray-900">$<?php echo number_format($invoice['total_amount'], 2); ?></div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <div class="text-sm text-gray-900">$<?php echo number_format($invoice['paid_amount'] ?? 0, 2); ?></div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <div class="text-sm text-gray-900">$<?php echo number_format($invoice['balance'] ?? 0, 2); ?></div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                    <button class="text-primary hover:text-secondary mr-3" onclick="editInvoice(<?php echo htmlspecialchars(json_encode($invoice), ENT_QUOTES, 'UTF-8'); ?>)">
                        <i class="fas fa-edit"></i> Edit
                    </button>
                    <a href="?page=invoices&delete=<?php echo $invoice['id']; ?>" class="text-red-600 hover:text-red-900" onclick="return confirm('Are you sure you want to delete this invoice?')">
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
                    <h3 class="text-lg leading-6 font-medium text-gray-900 mb-4">Edit Invoice</h3>
                    <input type="hidden" id="edit-id" name="id">
                    <div class="mb-4">
                        <label for="edit-quotation_id" class="block text-sm font-medium text-gray-700">Quotation</label>
                        <select name="quotation_id" id="edit-quotation_id" class="mt-1 block w-full pl-3 pr-10 py-2 text-base border-gray-300 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm rounded-md">
                            <?php foreach ($quotations as $quotation): ?>
                            <option value="<?php echo $quotation['id']; ?>" data-client-id="<?php echo $quotation['client_id']; ?>" data-amount="<?php echo $quotation['total_amount']; ?>" data-date="<?php echo $quotation['date']; ?>">Q#<?php echo $quotation['id']; ?> — $<?php echo number_format($quotation['total_amount'], 2); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-4">
                        <label for="edit-client_id" class="block text-sm font-medium text-gray-700">Client</label>
                        <select name="client_id" id="edit-client_id" class="mt-1 block w-full pl-3 pr-10 py-2 text-base border-gray-300 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm rounded-md">
                            <?php foreach ($clients as $client): ?>
                            <option value="<?php echo $client['id']; ?>"><?php echo $client['name']; ?></option>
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
                            <option value="unpaid">Unpaid</option>
                            <option value="paid">Paid</option>
                            <option value="partially_paid">Partially Paid</option>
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
document.addEventListener('DOMContentLoaded', function () {
  // Auto-fill Add form fields based on selected quotation
  const qSelect = document.querySelector('select[name="quotation_id"]');
  const clientSelect = document.querySelector('select[name="client_id"]');
  const dateInput = document.querySelector('input[name="date"]');
  const amountInput = document.querySelector('input[name="total_amount"]');

  function syncFromQuotationOption(option, targets) {
    if (!option) return;
    const clientId = option.getAttribute('data-client-id');
    const amount = option.getAttribute('data-amount');
    const date = option.getAttribute('data-date');
    if (clientId && targets.client) targets.client.value = clientId;
    if (amount && targets.amount) targets.amount.value = (Number(amount) || 0).toFixed(2);
    if (date && targets.date) targets.date.value = date;
  }

  if (qSelect) {
    qSelect.addEventListener('change', function () {
      syncFromQuotationOption(this.selectedOptions[0], {
        client: clientSelect,
        amount: amountInput,
        date: dateInput
      });
    });
  }

  // Edit modal auto-fill when quotation changes
  const qEdit = document.getElementById('edit-quotation_id');
  const clientEdit = document.getElementById('edit-client_id');
  const dateEdit = document.getElementById('edit-date');
  const amountEdit = document.getElementById('edit-total_amount');

  if (qEdit) {
    qEdit.addEventListener('change', function () {
      syncFromQuotationOption(this.selectedOptions[0], {
        client: clientEdit,
        amount: amountEdit,
        date: dateEdit
      });
    });
  }
});

// Open edit modal and ensure the quotation is selectable even if not in the approved list
function editInvoice(invoice) {
  document.getElementById('editModal').classList.remove('hidden');
  document.getElementById('edit-id').value = invoice.id;

  const qSel = document.getElementById('edit-quotation_id');
  if (qSel) {
    qSel.value = invoice.quotation_id;
    if (String(qSel.value) !== String(invoice.quotation_id)) {
      const opt = document.createElement('option');
      opt.value = invoice.quotation_id;
      const amountLabel = (invoice.quotation_amount !== undefined && invoice.quotation_amount !== null)
        ? ' — $' + (Number(invoice.quotation_amount) || 0).toFixed(2)
        : '';
      opt.textContent = 'Q#' + invoice.quotation_id + amountLabel;
      qSel.appendChild(opt);
      qSel.value = invoice.quotation_id;
    }
  }

  document.getElementById('edit-quotation_id').dispatchEvent(new Event('change'));
  document.getElementById('edit-client_id').value = invoice.client_id;
  document.getElementById('edit-date').value = invoice.date;
  document.getElementById('edit-total_amount').value = invoice.total_amount;
  document.getElementById('edit-status').value = invoice.status;
}

function closeEditModal() {
  document.getElementById('editModal').classList.add('hidden');
}
</script>
