<?php
require_once dirname(__DIR__) . '/includes/db.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$id) { die('Missing id'); }

$q = $pdo->prepare("SELECT q.*, c.name as client_name, c.address as client_address, p.name as project_name
                    FROM quotations q
                    LEFT JOIN clients c ON q.client_id = c.id
                    LEFT JOIN projects p ON q.project_id = p.id
                    WHERE q.id = ?");
$q->execute([$id]);
$quotation = $q->fetch(PDO::FETCH_ASSOC);
if (!$quotation) { die('Quotation not found'); }

$it = $pdo->prepare("SELECT * FROM quotation_items WHERE quotation_id = ?");
$it->execute([$id]);
$items = $it->fetchAll(PDO::FETCH_ASSOC);

$print = isset($_GET['print']);
$uploadDir = dirname(__DIR__) . '/uploads';
$logoFs = $uploadDir . '/company_logo.png';
$logoUrl = '../uploads/company_logo.png';
function envv($k){ return getenv($k) ?: ''; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Quotation #<?php echo htmlspecialchars($quotation['id']); ?></title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://kit.fontawesome.com/42d5adcbca.js" crossorigin="anonymous"></script>
  <style>@media print { .no-print { display:none } }</style>
</head>
<body class="bg-gray-50">
  <div class="max-w-5xl mx-auto my-6 bg-white shadow rounded-lg">
    <div class="p-6 border-b flex items-center justify-between no-print">
      <h1 class="text-2xl font-bold">Quotation</h1>
      <div class="space-x-2">
        <a href="?id=<?php echo $quotation['id']; ?>&print=1" class="px-3 py-2 rounded bg-primary text-white"><i class="fas fa-print mr-1"></i>Print</a>
        <a href="../index.php?page=quotations" class="px-3 py-2 rounded border">Back</a>
      </div>
    </div>
    <div class="p-6 grid grid-cols-1 md:grid-cols-3 gap-6">
      <div class="md:col-span-1 flex items-center">
        <div class="w-full">
          <?php if (file_exists($logoFs)): ?>
            <img src="<?php echo $logoUrl; ?>?t=<?php echo time(); ?>" alt="Logo" class="max-h-28 object-contain">
          <?php endif; ?>
        </div>
      </div>
      <div class="md:col-span-2 text-center md:text-right">
        <div class="font-semibold text-gray-900 uppercase"><?php echo htmlspecialchars(envv('COMPANY_NAME')); ?></div>
        <div class="text-gray-700 whitespace-pre-line"><?php echo nl2br(htmlspecialchars(envv('COMPANY_ADDRESS'))); ?></div>
        <?php if (envv('COMPANY_PHONE')): ?><div class="text-gray-700">Mobile: <?php echo htmlspecialchars(envv('COMPANY_PHONE')); ?></div><?php endif; ?>
        <?php if (envv('COMPANY_TOLL_FREE')): ?><div class="text-gray-700">Toll free: <?php echo htmlspecialchars(envv('COMPANY_TOLL_FREE')); ?></div><?php endif; ?>
        <?php if (envv('COMPANY_WEBSITE')): ?><div class="text-gray-700"><?php echo htmlspecialchars(envv('COMPANY_WEBSITE')); ?></div><?php endif; ?>
      </div>
    </div>
    <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6">
      <div>
        <h2 class="font-semibold text-gray-700 mb-2">Customer</h2>
        <div class="text-gray-900 font-medium"><?php echo htmlspecialchars($quotation['client_name'] ?? ''); ?></div>
        <div class="text-gray-600 whitespace-pre-line"><?php echo htmlspecialchars($quotation['client_address'] ?? ''); ?></div>
      </div>
      <div class="md:text-right">
        <div><span class="text-gray-600">Quotation #:</span> <span class="font-medium"><?php echo htmlspecialchars($quotation['id']); ?></span></div>
        <div><span class="text-gray-600">Project:</span> <span class="font-medium"><?php echo htmlspecialchars($quotation['project_name'] ?? ''); ?></span></div>
        <div><span class="text-gray-600">Date:</span> <span class="font-medium"><?php echo htmlspecialchars($quotation['date']); ?></span></div>
        <div><span class="text-gray-600">Status:</span> <span class="font-medium capitalize"><?php echo htmlspecialchars($quotation['status'] ?? 'pending'); ?></span></div>
      </div>
    </div>
    <div class="px-6 pb-6">
      <table class="w-full text-sm">
        <thead class="bg-gray-50">
          <tr>
            <th class="text-left px-4 py-2">Description</th>
            <th class="text-right px-4 py-2">Qty</th>
            <th class="text-right px-4 py-2">Price</th>
            <th class="text-right px-4 py-2">Amount</th>
          </tr>
        </thead>
        <tbody>
          <?php $subtotal = 0; foreach ($items as $it): $subtotal += (float)$it['total']; ?>
          <tr class="border-b">
            <td class="px-4 py-2"><?php echo htmlspecialchars($it['description']); ?></td>
            <td class="px-4 py-2 text-right"><?php echo htmlspecialchars($it['quantity']); ?></td>
            <td class="px-4 py-2 text-right">$<?php echo number_format($it['price'], 2); ?></td>
            <td class="px-4 py-2 text-right">$<?php echo number_format($it['total'], 2); ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <div class="mt-4 flex justify-end space-x-8">
        <div class="text-gray-600">Subtotal: <span class="text-gray-900 font-semibold">$<?php echo number_format($subtotal, 2); ?></span></div>
        <div class="text-gray-600">Total: <span class="text-gray-900 font-semibold">$<?php echo number_format($quotation['total_amount'], 2); ?></span></div>
      </div>
      <?php $footerText = getenv('QUOTE_FOOTER_TEXT') ?: ''; $footerText = str_replace('\\n', "\n", $footerText); if ($footerText): ?>
      <div class="mt-8">
        <div class="px-4 py-3 bg-gray-50 border rounded font-semibold text-gray-700">Footer</div>
        <div class="p-4 whitespace-pre-line text-gray-800"><?php echo htmlspecialchars($footerText); ?></div>
      </div>
      <?php endif; ?>
      <div class="no-print mt-6 text-right">
        <button onclick="window.print()" class="px-4 py-2 rounded bg-gray-900 text-white"><i class="fas fa-print mr-1"></i>Print</button>
      </div>
    </div>
  </div>

  <?php if ($print): ?>
  <script>window.print()</script>
  <?php endif; ?>
</body>
</html>
