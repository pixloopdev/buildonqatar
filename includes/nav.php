<?php $page = $_GET['page'] ?? 'dashboard'; ?>
<div class="h-full flex flex-col">
    <div class="bg-primary text-white p-4">
        <span class="text-lg font-bold">Buildon Accounts</span>
    </div>
    <nav class="flex-1 px-2 py-4">
        <a href="index.php?page=dashboard" class="block px-4 py-2 mb-1 rounded <?php echo ($page==='dashboard') ? 'bg-primary text-white hover:opacity-90' : 'text-gray-700 hover:bg-gray-100'; ?>">
            <i class="fas fa-tachometer-alt mr-2"></i> Dashboard
        </a>
        <a href="index.php?page=clients" class="block px-4 py-2 mb-1 rounded <?php echo ($page==='clients') ? 'bg-primary text-white hover:opacity-90' : 'text-gray-700 hover:bg-gray-100'; ?>">
            <i class="fas fa-users mr-2"></i> Clients
        </a>
        <a href="index.php?page=vendors" class="block px-4 py-2 mb-1 rounded <?php echo ($page==='vendors') ? 'bg-primary text-white hover:opacity-90' : 'text-gray-700 hover:bg-gray-100'; ?>">
            <i class="fas fa-store mr-2"></i> Vendors
        </a>
        <a href="index.php?page=projects" class="block px-4 py-2 mb-1 rounded <?php echo ($page==='projects') ? 'bg-primary text-white hover:opacity-90' : 'text-gray-700 hover:bg-gray-100'; ?>">
            <i class="fas fa-project-diagram mr-2"></i> Projects
        </a>
        <a href="index.php?page=quotations" class="block px-4 py-2 mb-1 rounded <?php echo ($page==='quotations') ? 'bg-primary text-white hover:opacity-90' : 'text-gray-700 hover:bg-gray-100'; ?>">
            <i class="fas fa-file-invoice mr-2"></i> Quotations
        </a>
        <a href="index.php?page=invoices" class="block px-4 py-2 mb-1 rounded <?php echo ($page==='invoices') ? 'bg-primary text-white hover:opacity-90' : 'text-gray-700 hover:bg-gray-100'; ?>">
            <i class="fas fa-file-invoice-dollar mr-2"></i> Invoices
        </a>
        <a href="index.php?page=payments" class="block px-4 py-2 mb-1 rounded <?php echo ($page==='payments') ? 'bg-primary text-white hover:opacity-90' : 'text-gray-700 hover:bg-gray-100'; ?>">
            <i class="fas fa-dollar-sign mr-2"></i> Payments
        </a>
        <a href="index.php?page=payroll" class="block px-4 py-2 mb-1 rounded <?php echo ($page==='payroll') ? 'bg-primary text-white hover:opacity-90' : 'text-gray-700 hover:bg-gray-100'; ?>">
            <i class="fas fa-money-check-alt mr-2"></i> Payroll
        </a>
        <a href="index.php?page=attendance" class="block px-4 py-2 mb-1 rounded <?php echo ($page==='attendance') ? 'bg-primary text-white hover:opacity-90' : 'text-gray-700 hover:bg-gray-100'; ?>">
            <i class="fas fa-user-check mr-2"></i> Attendance
        </a>
        <a href="index.php?page=labours" class="block px-4 py-2 mb-1 rounded <?php echo ($page==='labours') ? 'bg-primary text-white hover:opacity-90' : 'text-gray-700 hover:bg-gray-100'; ?>">
            <i class="fas fa-hard-hat mr-2"></i> Outside Labours
        </a>
        <a href="index.php?page=vehicles" class="block px-4 py-2 mb-1 rounded <?php echo ($page==='vehicles') ? 'bg-primary text-white hover:opacity-90' : 'text-gray-700 hover:bg-gray-100'; ?>">
            <i class="fas fa-car mr-2"></i> Vehicles
        </a>
        <a href="index.php?page=ledger" class="block px-4 py-2 mb-1 rounded <?php echo ($page==='ledger') ? 'bg-primary text-white hover:opacity-90' : 'text-gray-700 hover:bg-gray-100'; ?>">
            <i class="fas fa-book mr-2"></i> General Ledger
        </a>
        <a href="index.php?page=cashbook" class="block px-4 py-2 mb-1 rounded <?php echo ($page==='cashbook') ? 'bg-primary text-white hover:opacity-90' : 'text-gray-700 hover:bg-gray-100'; ?>">
            <i class="fas fa-cash-register mr-2"></i> Cash & Bank Book
        </a>
    </nav>
    <div class="px-2 py-4 border-t">
        <h6 class="text-xs text-gray-500 uppercase font-bold px-4 mb-2">Account Pages</h6>
        <a href="index.php?page=settings" class="block px-4 py-2 rounded <?php echo ($page==='settings') ? 'bg-primary text-white hover:opacity-90' : 'text-gray-700 hover:bg-gray-100'; ?>">
            <i class="fas fa-cog mr-2"></i> Settings
        </a>
        <a href="pages/logout.php" class="block px-4 py-2 text-gray-700 hover:bg-gray-100 rounded">
            <i class="fas fa-sign-out-alt mr-2"></i> Logout
        </a>
    </div>
</div>
