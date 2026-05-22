<?php
// staff_dashboard.php (entry point)
require_once __DIR__ . '/controllers/StaffDashboardController.php';
$controller = new StaffDashboardController();
$controller->index();

