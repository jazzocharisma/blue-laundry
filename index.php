<?php
session_start();
require 'config/database.php';

$page = isset($_GET['page']) ? $_GET['page'] : 'login';

switch ($page) {
    case 'login':
        require 'controllers/AuthController.php';
        break;

    case 'register':
        require 'controllers/RegisterController.php';
        break;

    case 'dashboard_owner':
        require_once 'controllers/OwnerController.php';
        $controller = new OwnerController($pdo);
        $controller->index();
        break;

    case 'manage_staff_owner':
        require_once 'controllers/OwnerController.php';
        $controller = new OwnerController($pdo);
        $controller->manageStaff();
        break;

    case 'detail_pesanan_processing_owner':
        require_once 'controllers/OwnerController.php';
        $controller = new OwnerController($pdo);
        $controller->detailPesananProcessing();
        break;

    case 'detail_pesanan_ready_owner':
        require_once 'controllers/OwnerController.php';
        $controller = new OwnerController($pdo);
        $controller->detailPesananReady();
        break;

    case 'detail_pesanan_completed_owner':
        require_once 'controllers/OwnerController.php';
        $controller = new OwnerController($pdo);
        $controller->detailPesananCompleted();
        break;

    case 'reports_management_owner':
        require_once 'controllers/OwnerController.php';
        $controller = new OwnerController($pdo);
        $controller->reportsManagement();
        break;

    case 'owner_api':
        require_once 'controllers/OwnerController.php';
        $controller = new OwnerController($pdo);
        $controller->handleApi();
        break;

    case 'dashboard_staff':
        require_once 'controllers/StaffController.php';
        $controller = new StaffController($pdo);
        $controller->index();
        break;

    case 'dashboard_customer':
        require_once 'controllers/CustomerController.php';
        $controller = new CustomerController($pdo);
        $controller->index();
        break;

    case 'new_order':
        require_once 'controllers/CustomerController.php';
        $controller = new CustomerController($pdo);
        $controller->newOrder();
        break;

    case 'store_order':
        require_once 'controllers/CustomerController.php';
        $controller = new CustomerController($pdo);
        $controller->storeOrder();
        break;
    
    case 'store_draft':
        require_once 'controllers/CustomerController.php';
        $controller = new CustomerController($pdo);
        $controller->storeDraft();
        break;
    
    case 'list_draft':
        require_once 'controllers/CustomerController.php';
        $controller = new CustomerController($pdo);
        $controller->listDraft();
        break;
    
    case 'continue_draft':
        require_once 'controllers/CustomerController.php';
        $controller = new CustomerController($pdo);
        $controller->continueDraft();
        break;
    
    case 'delete_draft':
        require_once 'controllers/CustomerController.php';
        $controller = new CustomerController($pdo);
        $controller->deleteDraft();
        break;

    case 'history':
        require_once 'controllers/CustomerController.php';
        $controller = new CustomerController($pdo);
        $controller->history();
        break;

    case 'order_detail':
        require_once 'controllers/CustomerController.php';
        $controller = new CustomerController($pdo);
        $controller->orderDetail();
        break;

    case 'profile':
        require_once 'controllers/CustomerController.php';
        $controller = new CustomerController($pdo);
        $controller->profile();
        break;

    case 'update_profile':
        require_once 'controllers/CustomerController.php';
        $controller = new CustomerController($pdo);
        $controller->updateProfile();
        break;

    case 'update_password':
        require_once 'controllers/CustomerController.php';
        $controller = new CustomerController($pdo);
        $controller->updatePassword();
        break;

    case 'update_address':
        require_once 'controllers/CustomerController.php';
        $controller = new CustomerController($pdo);
        $controller->updateOrderAddress();
        break;

    case 'add_review':
        require_once 'controllers/CustomerController.php';
        $controller = new CustomerController($pdo);
        $controller->addReview();
        break;
 
    case 'get_review_status':
        require_once 'controllers/CustomerController.php';
        $controller = new CustomerController($pdo);
        $controller->getReviewStatus();
        break;
    
    case 'order_detail_staff':
        require_once 'controllers/StaffController.php';
        $controller = new StaffController($pdo);
        $controller->orderDetail();
        break;

    case 'update_status_staff':
        require_once 'controllers/StaffController.php';
        $controller = new StaffController($pdo);
        $controller->updateStatus();
        break;

    case 'confirm_payment_staff':
        require_once 'controllers/StaffController.php';
        $controller = new StaffController($pdo);
        $controller->confirmPayment();
        break;

    case 'cancel_order_staff':
        require_once 'controllers/StaffController.php';
        $controller = new StaffController($pdo);
        $controller->cancelOrder();
        break;

    case 'delete_orders_staff':
        require_once 'controllers/StaffController.php';
        $controller = new StaffController($pdo);
        $controller->deleteOrders();
        break;
    
    case 'new_order_staff':
        require_once 'controllers/StaffController.php';
        $controller = new StaffController($pdo);
        $controller->newOrder();
        break;

    case 'store_order_staff':
        require_once 'controllers/StaffController.php';
        $controller = new StaffController($pdo);
        $controller->storeOrder();
        break;

    case 'logout':
        session_destroy();
        header("Location: index.php?page=login");
        exit;
        
    default:
        require 'controllers/AuthController.php';
        break;
}
?>