<?php
// controllers/ChickenController.php

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/ChickenModel.php';
require_once __DIR__ . '/../includes/auth.php';

class ChickenController extends BaseController
{
    protected $model;

    public function __construct()
    {
        $this->model = new ChickenModel();
    }

    public function index()
    {
        require_role(['admin', 'manager']);

        $message = '';

        // =========================
        // HANDLE FORM SUBMISSIONS
        // =========================
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {

            // =========================
            // ADD / UPDATE / DELETE BATCH
            // =========================
            if (isset($_POST['batch_submission'])) {

                $batchId = (int) ($_POST['batch_id'] ?? 0);
                $action = trim($_POST['batch_action'] ?? 'add');
                $code = trim($_POST['batch_code'] ?? '');
                $breed = trim($_POST['breed'] ?? '');
                $quantity = (int) ($_POST['quantity'] ?? 0);
                $startedAt = $_POST['started_at'] ?? date('Y-m-d');
                $status = trim($_POST['status'] ?? 'active');

                if (
                    empty($code) ||
                    empty($breed) ||
                    $quantity <= 0 ||
                    !in_array($status, ['active', 'inactive'], true)
                ) {

                    $message = 'Please provide complete batch information.';

                } else {

                    if ($action === 'update' && $batchId > 0) {

                        $this->model->updateBatch(
                            $batchId,
                            $code,
                            $breed,
                            $quantity,
                            $startedAt,
                            $status
                        );

                        $message = 'Batch updated successfully.';

                    } else {

                        $this->model->addBatch(
                            $code,
                            $breed,
                            $quantity,
                            $startedAt
                        );

                        $message = 'Batch added successfully.';
                    }
                }
            }

            if (isset($_POST['batch_delete'])) {

                $batchId = (int) ($_POST['batch_id'] ?? 0);

                if ($batchId > 0) {
                    $this->model->deleteBatch($batchId);
                    $message = 'Batch deleted successfully.';
                } else {
                    $message = 'Unable to delete batch.';
                }
            }

            // =========================
            // MORTALITY RECORD
            // =========================
            if (isset($_POST['mortality_submission'])) {

                $batchId = (int) ($_POST['mortality_batch'] ?? 0);

                $deaths = (int) ($_POST['mortality_count'] ?? 0);

                $reason = trim($_POST['mortality_reason'] ?? '');

                $notes = trim($_POST['mortality_notes'] ?? '');

                $recordedAt = $_POST['mortality_date'] ?? date('Y-m-d');

                if ($batchId <= 0 || $deaths < 0) {

                    $message = 'Please select a valid batch and death count.';

                } else {

                    $this->model->addMortalityRecord(
                        $batchId,
                        $deaths,
                        $reason,
                        $notes,
                        $recordedAt
                    );

                    $message = 'Mortality record saved successfully.';
                }
            }
        }

        // =========================
        // FILTERS
        // =========================
        $search = trim($_GET['search'] ?? '');

        $status = trim($_GET['status'] ?? '');

        $viewMode = $_GET['view'] ?? 'list';

        if (!in_array($viewMode, ['list', 'grid'], true)) {
            $viewMode = 'list';
        }

        // =========================
        // FETCH DATA
        // =========================
        $batches = $this->model->getFilteredBatches(
            $search,
            $status
        );

        // =========================
        // CSV EXPORT
        // =========================
        if (
            isset($_GET['export']) &&
            $_GET['export'] === '1'
        ) {

            // Prevent output before headers
            if (ob_get_length()) {
                ob_end_clean();
            }

            $filename = 'chicken_batches_' .
                        date('Ymd_His') .
                        '.csv';

            header('Content-Type: text/csv; charset=utf-8');

            header(
                'Content-Disposition: attachment; filename="' .
                $filename .
                '"'
            );

            $output = fopen('php://output', 'w');

            // CSV HEADERS
            fputcsv($output, [
                'Batch Code',
                'Breed',
                'Started At',
                'Quantity',
                'Status'
            ]);

            // CSV DATA
            foreach ($batches as $batch) {

                fputcsv($output, [
                    $batch['batch_code'] ?? '',
                    $batch['breed'] ?? '',
                    $batch['started_at'] ?? '',
                    $batch['quantity'] ?? 0,
                    $batch['status'] ?? ''
                ]);
            }

            fclose($output);

            exit();
        }

        // =========================
        // VIEW DATA
        // =========================
        $data = [

            'batches'           => $batches,

            'mortalityRecords'  => $this->model->getMortalityRecords(),

            'totalPopulation'   => $this->model->getTotalPopulation(),

            'totalBreeds'       => $this->model->getTotalBreeds(),

            'productionReady'   => $this->model->getProductionReady(),

            'avgMortality'      => $this->model->getAvgMortality(),

            'message'           => $message,

            'search'            => $search,

            'status'            => $status,

            'viewMode'          => $viewMode,

            'pageTitle'         => 'Chickens',

            'pageDescription'   => 'Manage chicken batches and inventory.',

            'activeNav'         => 'chickens'
        ];

        return $this->render('chicken', $data);
    }
}
?>