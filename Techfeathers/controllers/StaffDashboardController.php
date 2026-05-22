<?php
// controllers/StaffDashboardController.php

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/DashboardModel.php';
require_once __DIR__ . '/../includes/auth.php';

class StaffDashboardController extends BaseController
{
    protected $model;

    public function __construct()
    {
        $this->model = new DashboardModel();
    }

    public function index()
    {
        require_login();
        $user = current_user();
        $role = $user['role'] ?? '';
        if ($role !== 'staff') {
            header('Location: dashboard.php');
            exit;
        }

        $data = [
            'totalChickens'   => $this->model->getTotalChickens(),
            'dailyEggs'       => $this->model->getDailyEggs(date('Y-m-d')),
            'feedInventoryKg' => $this->model->getFeedInventoryKg(),
            'pageTitle'       => 'Staff Dashboard',
            'pageDescription' => 'Welcome, staff! View products and orders below.',
        ];
        return $this->render('staff_dashboard', $data);
    }
}
