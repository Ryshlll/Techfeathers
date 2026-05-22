<?php
// controllers/DashboardController.php

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/DashboardModel.php';
require_once __DIR__ . '/../includes/auth.php';

class DashboardController extends BaseController
{
    protected $model;

    public function __construct()
    {
        $this->model = new DashboardModel();
    }

    public function index()
    {
        // =========================
        // CHECK LOGIN
        // =========================
        require_login();

        $user = current_user();

        // Prevent undefined role errors
        $role = $user['role'] ?? '';

        $isAdmin  = ($role === 'admin');
        $isManager = ($role === 'manager');
        $isStaff  = ($role === 'staff');

        // =========================
        // ADMIN DASHBOARD
        // =========================
        if ($isAdmin) {

            $data = [

                'totalChickens'   => $this->model->getTotalChickens(),

                'dailyEggs'       => $this->model->getDailyEggs(date('Y-m-d')),

                'feedInventoryKg' => $this->model->getFeedInventoryKg(),

                'monthlyNetProfit'=> $this->model->getMonthlyNetProfit(date('Y-m')),

                'batches'         => $this->model->getActiveBatches(),

                'eggTrend'        => $this->model->getEggProductionTrend(),

                'pageTitle'       => 'Farm Overview',

                'pageDescription' => 'Real-time pulse of your poultry operations.',

                'activeNav'       => 'dashboard'
            ];

            return $this->render('dashboard', $data);
        }

        // Staff Dashboard - similar to admin but with limited data
        elseif ($isStaff) {

            $data = [

            ];

            return $this->render('staff_dashboard', $data);
        }

        // =========================
        // CUSTOMER DASHBOARD
        // =========================
        $data = [

            'pageTitle'       => 'Customer Portal',

            'pageDescription' => 'Welcome to our farm products ordering system.',

            'activeNav'       => 'dashboard'
        ];

        return $this->render('customer_dashboard', $data);
    }
}
?>