<?php


include 'includes/db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    if (isset($_POST['add'])) {

        // Calculate total_earnings

        $employee = $pdo->query("SELECT * FROM employees WHERE id = " . $_POST['employee_id'])->fetch();

        $total_earnings = ($_POST['working_days'] * $employee['per_day_rate']) + ($_POST['overtime_hours'] * $employee['per_hour_rate']);

        $stmt = $pdo->prepare("INSERT INTO attendance (employee_id, month, year, working_days, overtime_hours, total_earnings) VALUES (?, ?, ?, ?, ?, ?)");

        $stmt->execute([$_POST['employee_id'], $_POST['month'], $_POST['year'], $_POST['working_days'], $_POST['overtime_hours'], $total_earnings]);

    } elseif (isset($_POST['update'])) {
        $employee = $pdo->query("SELECT * FROM employees WHERE id = {$_POST['employee_id']}")->fetch(PDO::FETCH_ASSOC);
        $total_earnings = ($_POST['working_days'] * $employee['per_day_rate']) + ($_POST['overtime_hours'] * $employee['per_hour_rate']);
        $stmt = $pdo->prepare("UPDATE attendance SET employee_id=?, month=?, year=?, working_days=?, overtime_hours=?, total_earnings=? WHERE id=?");
        $stmt->execute([$_POST['employee_id'], $_POST['month'], $_POST['year'], $_POST['working_days'], $_POST['overtime_hours'], $total_earnings, $_POST['id']]);
    }

}

if (isset($_GET['delete'])) {

    $stmt = $pdo->prepare("DELETE FROM attendance WHERE id=?");

    $stmt->execute([$_GET['delete']]);

}

$attendance = $pdo->query("SELECT a.*, e.name as employee_name FROM attendance a LEFT JOIN employees e ON a.employee_id = e.id")->fetchAll();

$employees = $pdo->query("SELECT id, name FROM employees")->fetchAll();

?>

<div class="mb-6">
    <h1 class="text-3xl font-bold text-gray-900">Employee Attendance</h1>
    <p class="text-gray-600 mt-2">Track employee working days, overtime, and calculate earnings</p>
</div>

<div class="space-y-6">
    <div class="bg-white rounded-lg shadow-md">
        <div class="p-6 border-b">
            <div class="flex items-center justify-between">
                <h2 class="text-xl font-semibold text-gray-900">Attendance Records</h2>
                <button class="bg-primary hover:bg-secondary text-white px-4 py-2 rounded-lg text-sm font-medium transition-colors" onclick="document.getElementById('addForm').classList.toggle('hidden')">
                    <i class="fas fa-calendar-plus mr-2"></i>Add Attendance
                </button>
            </div>
        </div>

        <div id="addForm" class="hidden p-6 border-b bg-gray-50">
            <form method="post" class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Employee</label>
                        <select name="employee_id" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent" required>
                            <option value="">Select Employee</option>
                            <?php foreach ($employees as $employee): ?>
                            <option value="<?php echo $employee['id']; ?>"><?php echo htmlspecialchars($employee['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Month</label>
                        <input type="number" name="month" placeholder="1-12" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent" required min="1" max="12">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Year</label>
                        <input type="number" name="year" placeholder="2024" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Working Days</label>
                        <input type="number" step="0.01" name="working_days" placeholder="0.00" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Overtime Hours</label>
                        <input type="number" step="0.01" name="overtime_hours" placeholder="0.00" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent" required>
                    </div>
                </div>
                <div class="flex justify-end space-x-3">
                    <button type="button" class="px-4 py-2 text-gray-700 bg-gray-200 rounded-md hover:bg-gray-300 transition-colors" onclick="document.getElementById('addForm').classList.add('hidden')">Cancel</button>
                    <button type="submit" name="add" class="bg-primary hover:bg-secondary text-white px-6 py-2 rounded-md font-medium transition-colors">
                        <i class="fas fa-save mr-2"></i>Add Attendance
                    </button>
                </div>
            </form>
        </div>

        <div class="p-6">
            <div class="overflow-x-auto">
                <table class="w-full table-auto">

        <thead class="bg-gray-50">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Employee</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Month</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Year</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Working Days</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Overtime Hours</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total Earnings</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
            </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
            <?php foreach ($attendance as $att): ?>
            <tr class="hover:bg-gray-50">
                <td class="px-6 py-4 whitespace-nowrap">
                    <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($att['employee_name'] ?? 'N/A'); ?></div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <div class="text-sm text-gray-900"><?php echo date('F', mktime(0, 0, 0, $att['month'], 1)); ?></div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <div class="text-sm text-gray-900"><?php echo $att['year']; ?></div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <div class="text-sm text-gray-900"><?php echo number_format($att['working_days'], 1); ?> days</div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <div class="text-sm text-blue-600"><?php echo number_format($att['overtime_hours'], 1); ?> hrs</div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <div class="text-sm font-medium text-green-600">$<?php echo number_format($att['total_earnings'], 2); ?></div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                    <button class="text-primary hover:text-secondary mr-3" onclick="editAttendance(<?php echo htmlspecialchars(json_encode($att), ENT_QUOTES, 'UTF-8'); ?>)">
                        <i class="fas fa-edit"></i> Edit
                    </button>
                    <a href="?page=attendance&delete=<?php echo $att['id']; ?>" class="text-red-600 hover:text-red-900" onclick="return confirm('Are you sure you want to delete this attendance record?')">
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
                    <h3 class="text-lg leading-6 font-medium text-gray-900 mb-4">Edit Attendance</h3>
                    <input type="hidden" id="edit-id" name="id">
                    <div class="mb-4">
                        <label for="edit-employee_id" class="block text-sm font-medium text-gray-700">Employee</label>
                        <select name="employee_id" id="edit-employee_id" class="mt-1 block w-full pl-3 pr-10 py-2 text-base border-gray-300 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm rounded-md">
                            <?php foreach ($employees as $employee): ?>
                            <option value="<?php echo $employee['id']; ?>"><?php echo $employee['name']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-4">
                        <label for="edit-month" class="block text-sm font-medium text-gray-700">Month</label>
                        <input type="number" name="month" id="edit-month" class="mt-1 block w-full shadow-sm sm:text-sm border-gray-300 rounded-md">
                    </div>
                    <div class="mb-4">
                        <label for="edit-year" class="block text-sm font-medium text-gray-700">Year</label>
                        <input type="number" name="year" id="edit-year" class="mt-1 block w-full shadow-sm sm:text-sm border-gray-300 rounded-md">
                    </div>
                    <div class="mb-4">
                        <label for="edit-working_days" class="block text-sm font-medium text-gray-700">Working Days</label>
                        <input type="number" step="0.01" name="working_days" id="edit-working_days" class="mt-1 block w-full shadow-sm sm:text-sm border-gray-300 rounded-md">
                    </div>
                    <div class="mb-4">
                        <label for="edit-overtime_hours" class="block text-sm font-medium text-gray-700">Overtime Hours</label>
                        <input type="number" step="0.01" name="overtime_hours" id="edit-overtime_hours" class="mt-1 block w-full shadow-sm sm:text-sm border-gray-300 rounded-md">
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
function editAttendance(attendance) {
    document.getElementById('editModal').classList.remove('hidden');
    document.getElementById('edit-id').value = attendance.id;
    document.getElementById('edit-employee_id').value = attendance.employee_id;
    document.getElementById('edit-month').value = attendance.month;
    document.getElementById('edit-year').value = attendance.year;
    document.getElementById('edit-working_days').value = attendance.working_days;
    document.getElementById('edit-overtime_hours').value = attendance.overtime_hours;
}

function closeEditModal() {
    document.getElementById('editModal').classList.add('hidden');
}
</script>
