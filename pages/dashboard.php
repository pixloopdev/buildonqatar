<?php include 'includes/db.php'; ?>
<div class="mb-6">
    <h1 class="text-3xl font-bold text-gray-900">Dashboard</h1>
    <p class="text-gray-600 mt-2">Welcome to Buildon Accounts Dashboard</p>
</div>

<div class="space-y-6">
    <div class="flex flex-wrap -mx-2">
        <!-- Card: Today's Money -->
        <div class="w-full sm:w-1/2 lg:w-1/4 p-2">
            <div class="bg-white rounded-xl shadow-md p-6 hover:shadow-lg transition-shadow">
                <div class="flex items-center">
                    <div class="flex-1">
                        <p class="text-sm uppercase font-bold text-gray-600 mb-1">Today's Money</p>
                        <h5 class="text-2xl font-bold text-gray-900 mb-1">
                            $<?php echo number_format($pdo->query("SELECT SUM(amount) as total FROM payments")->fetch()['total'] ?? 0, 2); ?>
                        </h5>
                        <p class="text-sm"><span class="text-green-500 font-bold">+55%</span> since yesterday</p>
                    </div>
                    <div class="w-12 h-12 rounded-full bg-orange-500 flex items-center justify-center text-white">
                        <i class="fas fa-dollar-sign text-lg"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card: New Clients -->
        <div class="w-full sm:w-1/2 lg:w-1/4 p-2">
            <div class="bg-white rounded-xl shadow-md p-6 hover:shadow-lg transition-shadow">
                <div class="flex items-center">
                    <div class="flex-1">
                        <p class="text-sm uppercase font-bold text-gray-600 mb-1">New Clients</p>
                        <h5 class="text-2xl font-bold text-gray-900">
                            <?php echo $pdo->query("SELECT count(*) as total FROM clients")->fetch()['total'] ?? 0; ?>
                        </h5>
                        <p class="text-sm"><span class="text-green-500 font-bold">+3%</span> since last week</p>
                    </div>
                    <div class="w-12 h-12 rounded-full bg-green-500 flex items-center justify-center text-white">
                        <i class="fas fa-users"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card: Total Expenses -->
        <div class="w-full sm:w-1/2 lg:w-1/4 p-2">
            <div class="bg-white rounded-xl shadow-md p-6 hover:shadow-lg transition-shadow">
                <div class="flex items-center">
                    <div class="flex-1">
                        <p class="text-sm uppercase font-bold text-gray-600 mb-1">Total Expenses</p>
                        <h5 class="text-2xl font-bold text-gray-900">
                            $<?php echo number_format(($pdo->query("SELECT SUM(amount) as total FROM expenses")->fetch()['total'] ?? 0) + ($pdo->query("SELECT SUM(amount) as total FROM vendor_payments")->fetch()['total'] ?? 0), 2); ?>
                        </h5>
                        <p class="text-sm"><span class="text-red-500 font-bold">-2%</span> since last quarter</p>
                    </div>
                    <div class="w-12 h-12 rounded-full bg-red-500 flex items-center justify-center text-white">
                        <i class="fas fa-arrow-down"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card: Sales -->
        <div class="w-full sm:w-1/2 lg:w-1/4 p-2">
            <div class="bg-white rounded-xl shadow-md p-6 hover:shadow-lg transition-shadow">
                <div class="flex items-center">
                    <div class="flex-1">
                        <p class="text-sm uppercase font-bold text-gray-600 mb-1">Sales</p>
                        <h5 class="text-2xl font-bold text-gray-900">
                            $<?php echo number_format($pdo->query("SELECT SUM(total_amount) as total FROM invoices")->fetch()['total'] ?? 0, 2); ?>
                        </h5>
                        <p class="text-sm"><span class="text-green-500 font-bold">+5%</span> than last month</p>
                    </div>
                    <div class="w-12 h-12 rounded-full bg-yellow-500 flex items-center justify-center text-white">
                        <i class="fas fa-chart-bar"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="flex flex-wrap mt-4">
        <div class="w-full lg:w-3/4 mb-4">
            <div class="bg-white rounded-lg shadow-md h-full">
                <div class="p-4 border-b">
                    <h6 class="capitalize text-lg font-semibold">Sales overview</h6>
                    <p class="text-sm text-gray-600">
                        <i class="fa fa-arrow-up text-green-500"></i>
                        <span class="font-bold">4% more</span> in 2021
                    </p>
                </div>
                <div class="p-4">
                    <div class="chart">
                        <canvas id="chart-line" class="chart-canvas" height="300"></canvas>
                    </div>
                </div>
            </div>
        </div>
        <div class="w-full lg:w-1/4">
            <div class="bg-white rounded-lg shadow-md">
                 <div class="p-4 border-b">
                    <h6 class="capitalize text-lg font-semibold">Payment Modes</h6>
                </div>
                <div class="p-4">
                    <div class="chart">
                        <canvas id="chart-pie" class="chart-canvas" height="300"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
    var ctx1 = document.getElementById("chart-line").getContext("2d");
    var ctx2 = document.getElementById("chart-pie").getContext("2d");


    new Chart(ctx1, {
        type: "line",
        data: {
            labels: ["Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"],
            datasets: [{
                label: "Mobile apps",
                tension: 0.4,
                borderWidth: 0,
                pointRadius: 0,
                borderColor: "#5e72e4",
                backgroundColor: 'transparent',
                borderWidth: 4,
                fill: true,
                data: [50, 40, 300, 220, 500, 250, 400, 230, 500],
                maxBarThickness: 6

            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
        }
    });

    new Chart(ctx2, {
        type: "pie",
        data: {
            labels: ['Cash', 'Bank'],
            datasets: [{
                label: "Payments",
                backgroundColor: [
                    '#5e72e4',
                    '#825ee4'
                ],
                data: [
                <?php echo $pdo->query("SELECT COUNT(*) FROM payments WHERE payment_method = 'cash'")->fetchColumn(); ?>,
                <?php echo $pdo->query("SELECT COUNT(*) FROM payments WHERE payment_method = 'bank'")->fetchColumn(); ?>
                ]
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
        }
    });
</script>
