<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\OtpController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\FranchiseeController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\SuperAdminController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\WalletController;
use App\Http\Controllers\SupportTicketController;
use App\Http\Controllers\FeedbackController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\PartnerController;
use App\Http\Controllers\SuperAdminSlotController;
use App\Http\Controllers\BannerController;
use App\Http\Controllers\GalleryController;
use App\Http\Controllers\ServicePartnerController;
use App\Http\Controllers\TestimonialController;
use App\Http\Controllers\PartnerFeedbackController;
use App\Http\Controllers\FaqController;
use App\Http\Controllers\NewsletterController;
use App\Http\Controllers\CmsController;
use App\Http\Controllers\PaymentGatewayController;
use App\Http\Controllers\CashfreeController;
use App\Http\Controllers\WasherController;
use App\Http\Controllers\OutletManagerController;
use App\Http\Controllers\PartnerValuableFeedbackController;
use App\Http\Controllers\AccountDeletionController;

/*
|--------------------------------------------------------------------------
| API Routes — Cleanatdoorstep Platform
|--------------------------------------------------------------------------
*/

// ── Public & Auth ────────────────────────────────────────────────────────

Route::post('/auth/register', [AuthController::class, 'register']);
Route::post('/auth/login',    [AuthController::class, 'login']);
Route::post('/auth/forgot-password', [AuthController::class, 'forgotPassword']);
Route::post('/auth/reset-password',  [AuthController::class, 'resetPassword']);

// OTP Authentication (alternative login)
Route::post('/auth/otp/send',   [OtpController::class, 'send']);
Route::post('/auth/otp/verify', [OtpController::class, 'verify']);

// Google OAuth
Route::get('/auth/google', [App\Http\Controllers\GoogleAuthController::class, 'redirect']);
Route::get('/auth/google/callback', [App\Http\Controllers\GoogleAuthController::class, 'callback']);

// Public service data
Route::get('/categories', [BookingController::class, 'getCategories']);
Route::get('/service-types', function(\Illuminate\Http\Request $request) {
    $query = \App\Models\ServiceType::where('status', 'active');
    $serviceFilter = function($q) {
        $q->where('is_addon', 0)
          ->where('is_subscription', 0)
          ->where(function($sub) {
              $sub->where('frequency_days', '<', 30)
                  ->orWhereNull('frequency_days')
                  ->orWhere('max_bookings', '<=', 1);
          });
    };
    if ($request->boolean('has_services')) {
        $query->whereHas('packages', $serviceFilter);
    }
    return response()->json($query->withCount(['packages' => $serviceFilter])->get());
});
Route::get('/packages', [BookingController::class, 'getPackages']);
Route::get('/centers',  [BookingController::class, 'getCenters']);
Route::get('/outlet-centers', [BookingController::class, 'getOutletCenters']);
Route::get('/offers',   [BookingController::class, 'getOffers']);
Route::get('/banners',  [BannerController::class, 'index']);
Route::get('/gallery',  [GalleryController::class, 'index']);
Route::get('/service-partners', [ServicePartnerController::class, 'index']);
Route::get('/testimonials', [TestimonialController::class, 'index']);
Route::get('/partner-feedback', [PartnerFeedbackController::class, 'index']);
Route::get('/faqs', [FaqController::class, 'index']);

// CMS Public
Route::get('/cms/about-us', [CmsController::class, 'getAboutUs']);
Route::get('/cms/privacy-policy', [CmsController::class, 'getPrivacyPolicy']);
Route::get('/cms/terms', [CmsController::class, 'getTermsAndConditions']);
Route::get('/cms/contact', [CmsController::class, 'getContactPage']);

// Newsletter
Route::post('/newsletter/subscribe', [NewsletterController::class, 'subscribe']);

// Public blog
Route::get('/blog',       [BlogController::class, 'index']);

// Public: Become Partner inquiry
Route::post('/partner/apply', [PartnerController::class, 'store']);
Route::get('/blog/{slug}', [BlogController::class, 'show']);

// Cashfree return URL (public — redirect from Cashfree after checkout)
Route::get('/cashfree/return', [CashfreeController::class, 'handleReturn']);

// Public Account Deletion Request (Google Play compliance)
Route::post('/account-deletion-request', [AccountDeletionController::class, 'submitPublic']);

// ── Protected Routes (Sanctum) ───────────────────────────────────────────

Route::middleware('auth:sanctum')->group(function () {

    // Auth actions
    Route::post('/auth/logout',      [AuthController::class, 'logout']);
    Route::get('/auth/me',           [AuthController::class, 'me']);
    Route::put('/auth/profile',      [AuthController::class, 'updateProfile']);
    Route::put('/auth/password',     [AuthController::class, 'changePassword']);
    Route::post('/auth/avatar',      [AuthController::class, 'uploadAvatar']);
    Route::post('/auth/avatar/remove',[AuthController::class, 'removeAvatar']);
    Route::delete('/auth/avatar/remove', [AuthController::class, 'removeAvatar']);
    Route::delete('/auth/avatar',    [AuthController::class, 'deleteAvatar']);
    Route::get('/auth/deletion-request',    [AccountDeletionController::class, 'myStatus']);
    Route::post('/auth/deletion-request',   [AccountDeletionController::class, 'submitAuthenticated']);
    Route::delete('/auth/deletion-request', [AccountDeletionController::class, 'cancelAuthenticated']);

    // Booking actions
    Route::get('/bookings/slots',         [BookingController::class, 'checkSlotAvailability']);
    Route::post('/bookings/apply-coupon', [BookingController::class, 'applyCoupon']);
    Route::post('/bookings',              [BookingController::class, 'createBooking']);
    Route::post('/bookings/{id}/cancel',  [BookingController::class, 'cancelBooking']);
    Route::post('/bookings/{id}/postpone',[BookingController::class, 'postponeBooking']);
    Route::post('/bookings/{id}/payment-method', [BookingController::class, 'updatePaymentMethod']);
    Route::get('/bookings/{id}/invoice',  [BookingController::class, 'downloadInvoice']);

    // Cashfree Payment
    Route::post('/cashfree/create-order',       [CashfreeController::class, 'createOrder']);
    Route::post('/cashfree/create-subscription-order', [CashfreeController::class, 'createSubscriptionOrder']);
    Route::get('/cashfree/verify/{orderId}',    [CashfreeController::class, 'verifyPayment']);

    // Feedback / Reviews
    Route::post('/feedback',                      [FeedbackController::class, 'store']);
    Route::get('/feedback/booking/{bookingId}',   [FeedbackController::class, 'show']);

    // Notifications
    Route::get('/notifications',               [NotificationController::class, 'index']);
    Route::post('/notifications/{id}/read',    [NotificationController::class, 'markRead']);
    Route::post('/notifications/read-all',     [NotificationController::class, 'markAllRead']);

    // ── Customer Panel ───────────────────────────────────────────────────

    Route::prefix('customer')->group(function () {
        Route::get('/dashboard',              [CustomerController::class, 'dashboard']);
        Route::get('/vehicles',               [CustomerController::class, 'getVehicles']);
        Route::post('/vehicles',              [CustomerController::class, 'addVehicle']);
        Route::delete('/vehicles/{id}',       [CustomerController::class, 'deleteVehicle']);
        Route::get('/subscriptions',          [CustomerController::class, 'getSubscriptions']);
        Route::post('/subscriptions',         [CustomerController::class, 'buySubscription']);
        Route::get('/wishlist',               [CustomerController::class, 'getWishlist']);
        Route::post('/wishlist',              [CustomerController::class, 'addToWishlist']);
        Route::delete('/wishlist/{id}',       [CustomerController::class, 'removeFromWishlist']);
        Route::get('/referrals',              [CustomerController::class, 'getReferrals']);
    });

    // Customer Wallet
    Route::prefix('wallet')->group(function () {
        Route::get('/balance',   [WalletController::class, 'balance']);
        Route::get('/history',   [WalletController::class, 'history']);
        Route::post('/redeem',   [WalletController::class, 'redeem']);
        Route::get('/bank-details', [\App\Http\Controllers\Customer\WalletController::class, 'getBankDetails']);
        Route::post('/bank-details', [\App\Http\Controllers\Customer\WalletController::class, 'updateBankDetails']);
        Route::post('/withdraw', [\App\Http\Controllers\Customer\WalletController::class, 'requestWithdrawal']);
        Route::get('/withdrawals', [\App\Http\Controllers\Customer\WalletController::class, 'getWithdrawalHistory']);
    });

    // Customer Support Tickets
    Route::prefix('support')->group(function () {
        Route::get('/tickets',       [SupportTicketController::class, 'index']);
        Route::post('/tickets',      [SupportTicketController::class, 'store']);
        Route::get('/tickets/{id}',  [SupportTicketController::class, 'show']);
    });

    // ── Franchisee Panel ─────────────────────────────────────────────────

    Route::prefix('franchisee')->group(function () {
        Route::get('/dashboard',                        [FranchiseeController::class, 'dashboard']);

        // Operational routes requiring an active franchisee
        Route::middleware('franchisee.active')->group(function () {
            Route::get('/orders',                           [FranchiseeController::class, 'getOrders']);
            Route::put('/orders/{id}/status',               [FranchiseeController::class, 'updateBookingStatus']);
            Route::post('/orders/{id}/reschedule',          [FranchiseeController::class, 'rescheduleService']);
            Route::put('/slots/{id}/toggle',                [FranchiseeController::class, 'toggleSlotStatus']);
            Route::get('/expenses',                         [FranchiseeController::class, 'getExpenses']);
            Route::post('/expenses',                        [FranchiseeController::class, 'addExpense']);
            Route::delete('/expenses/{id}',                 [FranchiseeController::class, 'deleteExpense']);
            Route::get('/reports',                          [FranchiseeController::class, 'getReports']);
            Route::get('/royalty',                          [FranchiseeController::class, 'getRoyalty']);
            Route::get('/subscriptions',                    [FranchiseeController::class, 'getSubscriptions']);
            Route::get('/offers',                           [FranchiseeController::class, 'getOffers']);
            Route::get('/washers',                          [WasherController::class, 'franchiseeWashers']);
            Route::post('/orders/{id}/assign-washer',        [WasherController::class, 'franchiseeAssignTask']);
        });
    });

    // ── Admin Panel ──────────────────────────────────────────────────────

    Route::prefix('admin')->group(function () {
        // Dashboard
        Route::get('/dashboard', [AdminController::class, 'dashboard']);

        // Users
        Route::get('/users',                        [AdminController::class, 'getUsers']);
        Route::post('/users',                       [AdminController::class, 'createUser']);
        Route::put('/users/{id}',                   [AdminController::class, 'updateUser']);
        Route::delete('/users/{id}',                [AdminController::class, 'deleteUser']);
        Route::post('/users/{id}/reset-password',   [AdminController::class, 'resetUserPassword']);

        // Orders
        Route::get('/orders',          [AdminController::class, 'getOrders']);
        Route::put('/orders/{id}',     [AdminController::class, 'modifyOrder']);
        Route::get('/orders/{id}/invoice', [SuperAdminController::class, 'downloadInvoice']);

        // Slots
        Route::get('/slots',   [AdminController::class, 'getSlots']);
        Route::post('/slots',  [AdminController::class, 'saveSlotConfig']);
        Route::put('/slots/{id}', [AdminController::class, 'updateSlot']);

        // Coupons
        Route::get('/coupons',          [AdminController::class, 'getCoupons']);
        Route::post('/coupons',         [AdminController::class, 'createCoupon']);
        Route::delete('/coupons/{id}',  [AdminController::class, 'deleteCoupon']);

        // Reports
        Route::get('/reports', [AdminController::class, 'getReports']);

        // Franchise Management
        Route::get('/franchisees',                  [AdminController::class, 'getFranchisees']);
        Route::put('/franchisees/{id}/status',      [AdminController::class, 'updateFranchiseeStatus']);
        Route::post('/franchisees/{id}/renew',      [AdminController::class, 'renewAgreement']);
        Route::post('/franchisees/{id}/upload-document', [AdminController::class, 'uploadDocument']);
        Route::get('/franchisees/{id}/documents/download', [AdminController::class, 'downloadDocument']);
        Route::get('/franchisees/{id}/documents/view',     [AdminController::class, 'viewDocument']);
        Route::delete('/franchisees/{id}/document', [AdminController::class, 'deleteDocument']);
        Route::delete('/franchisees/{id}/documents/{docId?}', [AdminController::class, 'deleteDocument']);
        Route::get('/franchisees/{id}/slots',       [SuperAdminSlotController::class, 'getAssignedSlots']);
        Route::post('/franchisees/{id}/slots',      [SuperAdminSlotController::class, 'assignSlots']);

        // Master Slots (Read Only for Admin)
        Route::get('/master-slots', [SuperAdminSlotController::class, 'getMasterSlots']);

        // Package Plans CRUD
        Route::get('/packages',             [AdminController::class, 'getPackages']);
        Route::post('/packages',            [AdminController::class, 'createPackage']);
        Route::put('/packages/{id}',        [AdminController::class, 'updatePackage']);
        Route::delete('/packages/{id}',     [AdminController::class, 'deletePackage']);

        // Referral Network
        Route::get('/referrals', [AdminController::class, 'getReferrals']);

        // Support Tickets
        Route::get('/tickets',          [AdminController::class, 'getTickets']);
        Route::put('/tickets/{id}',     [AdminController::class, 'updateTicket']);
        Route::post('/tickets/{id}',    [AdminController::class, 'updateTicket']);

        // Blog
        Route::get('/blog',             [BlogController::class, 'adminIndex']);
        Route::post('/blog',            [BlogController::class, 'store']);
        Route::put('/blog/{id}',        [BlogController::class, 'update']);
        Route::delete('/blog/{id}',     [BlogController::class, 'destroy']);

        // Feedback Reviews
        Route::get('/feedback',         [FeedbackController::class, 'adminIndex']);

        // Partner Inquiries
        Route::get('/partners',             [PartnerController::class, 'adminIndex']);
        Route::put('/partners/{id}',        [PartnerController::class, 'adminUpdate']);
        Route::delete('/partners/{id}',     [PartnerController::class, 'adminDestroy']);

        // Washer Management
        Route::get('/washers',                          [WasherController::class, 'index']);
        Route::post('/washers',                         [WasherController::class, 'store']);
        Route::put('/washers/{id}',                     [WasherController::class, 'update']);
        Route::delete('/washers/{id}',                  [WasherController::class, 'destroy']);
        // Customer Management
        Route::get('/customers',                     [SuperAdminController::class, 'getCustomers']);
        Route::get('/customers/{id}',                [SuperAdminController::class, 'getCustomerDetails']);
        Route::post('/customers/{id}/toggle-status', [SuperAdminController::class, 'toggleCustomerStatus']);

        // Account Deletion Requests
        Route::get('/deletion-requests',                    [AccountDeletionController::class, 'index']);
        Route::put('/deletion-requests/{id}',               [AccountDeletionController::class, 'updateStatus']);
        Route::post('/deletion-requests/{id}/approve-delete', [AccountDeletionController::class, 'approveAndDelete']);
    });

    // ── Super Admin Panel ────────────────────────────────────────────────

    Route::prefix('super-admin')->middleware('super_admin')->group(function () {
        Route::get('/dashboard',     [SuperAdminController::class, 'dashboard']);

        // Admin Management
        Route::get('/admins',              [SuperAdminController::class, 'getAdmins']);
        Route::post('/admins',             [SuperAdminController::class, 'createAdmin']);
        Route::put('/admins/{id}',         [SuperAdminController::class, 'updateAdmin']);
        Route::delete('/admins/{id}',      [SuperAdminController::class, 'deleteAdmin']);

        // Platform Settings
        Route::get('/settings',     [SuperAdminController::class, 'getSettings']);
        Route::post('/settings',    [SuperAdminController::class, 'updateSettings']);

        // Services & Categories Management
        Route::get('/categories', [SuperAdminController::class, 'getCategories']);
        Route::post('/categories', [SuperAdminController::class, 'createCategory']);
        Route::put('/categories/{id}', [SuperAdminController::class, 'updateCategory']);
        Route::delete('/categories/{id}', [SuperAdminController::class, 'deleteCategory']);

        Route::get('/service-types', [SuperAdminController::class, 'getServiceTypes']);
        Route::post('/service-types', [SuperAdminController::class, 'createServiceType']);
        Route::put('/service-types/{id}', [SuperAdminController::class, 'updateServiceType']);
        Route::delete('/service-types/{id}', [SuperAdminController::class, 'deleteServiceType']);

        Route::get('/services', [SuperAdminController::class, 'getServices']);
        Route::post('/services', [SuperAdminController::class, 'createService']);
        Route::post('/services/{id}', [SuperAdminController::class, 'updateService']); // Using POST to support multipart form data (method spoofing can also be used but POST is simpler for file upload)
        Route::post('/services/{id}/toggle-starting-at', [SuperAdminController::class, 'toggleStartingAt']);
        Route::post('/services/{id}/addons', [SuperAdminController::class, 'manageServiceAddons']);
        Route::delete('/services/{id}', [SuperAdminController::class, 'deleteService']);

        // Customer Management
        Route::get('/customers', [SuperAdminController::class, 'getCustomers']);
        Route::get('/customers/{id}', [SuperAdminController::class, 'getCustomerDetails']);
        Route::post('/customers/{id}/toggle-status', [SuperAdminController::class, 'toggleCustomerStatus']);

        // Full Data Access
        Route::get('/users',        [SuperAdminController::class, 'getAllUsers']);
        Route::get('/orders',       [SuperAdminController::class, 'getAllOrders']);
        Route::post('/orders',      [SuperAdminController::class, 'createOrder']);
        Route::put('/orders/{id}/assign', [SuperAdminController::class, 'assignOrder']);
        Route::put('/orders/{id}/reschedule', [SuperAdminController::class, 'rescheduleOrder']);
        Route::put('/orders/{id}/change-plan', [SuperAdminController::class, 'changePlan']);
        Route::put('/orders/{id}/cancel', [SuperAdminController::class, 'cancelOrder']);
        Route::put('/orders/{id}/refund', [SuperAdminController::class, 'refundOrder']);
        Route::get('/orders/{id}/invoice', [SuperAdminController::class, 'downloadInvoice']);
        Route::get('/wallet',       [SuperAdminController::class, 'getAllWalletTransactions']);

        // Master Slots Management
        Route::post('/master-slots', [SuperAdminSlotController::class, 'createMasterSlot']);
        Route::put('/master-slots/{id}', [SuperAdminSlotController::class, 'updateMasterSlot']);
        Route::delete('/master-slots/{id}', [SuperAdminSlotController::class, 'deleteMasterSlot']);

        // Banner Management
        Route::get('/banners', [BannerController::class, 'adminIndex']);
        Route::post('/banners', [BannerController::class, 'store']);
        Route::put('/banners/{id}', [BannerController::class, 'update']);
        Route::delete('/banners/{id}', [BannerController::class, 'destroy']);

        // Gallery Management
        Route::get('/gallery', [GalleryController::class, 'adminIndex']);
        Route::post('/gallery', [GalleryController::class, 'store']);
        Route::put('/gallery/{id}', [GalleryController::class, 'update']);
        Route::post('/gallery/{id}', [GalleryController::class, 'update']);
        Route::delete('/gallery/{id}', [GalleryController::class, 'destroy']);

        // Service Partners Management
        Route::get('/service-partners', [ServicePartnerController::class, 'adminIndex']);
        Route::post('/service-partners', [ServicePartnerController::class, 'store']);
        Route::put('/service-partners/{id}', [ServicePartnerController::class, 'update']);
        Route::delete('/service-partners/{id}', [ServicePartnerController::class, 'destroy']);

        // Testimonial Management
        Route::get('/testimonials', [TestimonialController::class, 'adminIndex']);
        Route::post('/testimonials', [TestimonialController::class, 'store']);
        Route::put('/testimonials/{id}', [TestimonialController::class, 'update']);
        Route::delete('/testimonials/{id}', [TestimonialController::class, 'destroy']);

        // Partner Feedback Management
        Route::get('/partner-feedback', [PartnerFeedbackController::class, 'adminIndex']);
        Route::post('/partner-feedback', [PartnerFeedbackController::class, 'store']);
        Route::put('/partner-feedback/{id}', [PartnerFeedbackController::class, 'update']);
        Route::post('/partner-feedback/{id}', [PartnerFeedbackController::class, 'update']); // FormData with _method=PUT
        Route::delete('/partner-feedback/{id}', [PartnerFeedbackController::class, 'destroy']);

        // Partner Valuable Feedback Management
        Route::get('/partner-valuable-feedback', [PartnerValuableFeedbackController::class, 'adminIndex']);
        Route::post('/partner-valuable-feedback', [PartnerValuableFeedbackController::class, 'store']);
        Route::put('/partner-valuable-feedback/{id}', [PartnerValuableFeedbackController::class, 'update']);
        Route::post('/partner-valuable-feedback/{id}', [PartnerValuableFeedbackController::class, 'update']);
        Route::delete('/partner-valuable-feedback/{id}', [PartnerValuableFeedbackController::class, 'destroy']);

        // FAQ Management
        Route::get('/faqs', [FaqController::class, 'adminIndex']);
        Route::post('/faqs', [FaqController::class, 'store']);
        Route::put('/faqs/{id}', [FaqController::class, 'update']);
        Route::delete('/faqs/{id}', [FaqController::class, 'destroy']);
        
        // CMS Management
        Route::get('/cms/about-us', [CmsController::class, 'getAboutUs']);
        Route::post('/cms/about', [CmsController::class, 'updateAboutUs']);
        Route::post('/cms/privacy-policy', [CmsController::class, 'updatePrivacyPolicy']);
        Route::post('/cms/terms', [CmsController::class, 'updateTermsAndConditions']);
        Route::post('/cms/contact', [CmsController::class, 'updateContactPage']);
        Route::put('/cms/about-us', [CmsController::class, 'updateAboutUs']);
        Route::get('/cms/privacy-policy', [CmsController::class, 'getPrivacyPolicy']);
        Route::put('/cms/privacy-policy', [CmsController::class, 'updatePrivacyPolicy']);

        // Payment Gateway Settings
        Route::get('/payment-gateways', [PaymentGatewayController::class, 'index']);
        Route::post('/payment-gateways', [PaymentGatewayController::class, 'store']);
        Route::put('/payment-gateways/{slug}', [PaymentGatewayController::class, 'update']);
        Route::put('/payment-gateways/{slug}/activate', [PaymentGatewayController::class, 'activate']);
        Route::delete('/payment-gateways/{slug}', [PaymentGatewayController::class, 'destroy']);

        // Payouts & Withdrawals
        Route::get('/withdrawals', [\App\Http\Controllers\SuperAdmin\PayoutController::class, 'getWithdrawalRequests']);
        Route::post('/withdrawals/{id}/process', [\App\Http\Controllers\SuperAdmin\PayoutController::class, 'processWithdrawal']);

        // Washer Management
        Route::get('/washers',                          [WasherController::class, 'index']);
        Route::post('/washers',                         [WasherController::class, 'store']);
        Route::put('/washers/{id}',                     [WasherController::class, 'update']);
        Route::delete('/washers/{id}',                  [WasherController::class, 'destroy']);
        Route::put('/washers/{id}/assign-franchise',    [WasherController::class, 'assignFranchise']);

        // Support Tickets
        Route::get('/tickets',                          [AdminController::class, 'getTickets']);
        Route::put('/tickets/{id}',                     [AdminController::class, 'updateTicket']);
        Route::post('/tickets/{id}',                    [AdminController::class, 'updateTicket']);

        // Account Deletion Requests
        Route::get('/deletion-requests',                    [AccountDeletionController::class, 'index']);
        Route::put('/deletion-requests/{id}',               [AccountDeletionController::class, 'updateStatus']);
        Route::post('/deletion-requests/{id}/approve-delete', [AccountDeletionController::class, 'approveAndDelete']);
    });

    // ── Washer Panel ─────────────────────────────────────────────────────

    Route::prefix('washer')->group(function () {
        Route::get('/dashboard',                        [WasherController::class, 'washerDashboard']);
        Route::get('/tasks',                            [WasherController::class, 'washerTasks']);
        Route::match(['put', 'post'], '/tasks/{id}/status', [WasherController::class, 'washerUpdateTaskStatus']);
        Route::post('/tasks/{id}/complete',             [WasherController::class, 'washerUpdateTaskStatus']);
    });

    // ── Outlet Manager Panel ─────────────────────────────────────────────

    Route::prefix('outlet-manager')->middleware('outlet_manager')->group(function () {
        Route::get('/dashboard',                         [OutletManagerController::class, 'dashboard']);
        Route::get('/services',                          [OutletManagerController::class, 'getServices']);
        Route::get('/centers',                           [OutletManagerController::class, 'getCenters']);
        Route::get('/washers',                           [OutletManagerController::class, 'getWashers']);

        // Customer Management
        Route::get('/customers',                         [OutletManagerController::class, 'getCustomers']);
        Route::post('/customers',                        [OutletManagerController::class, 'createCustomer']);
        Route::get('/customers/{id}',                    [OutletManagerController::class, 'getCustomerDetails']);
        Route::put('/customers/{id}',                    [OutletManagerController::class, 'updateCustomer']);
        Route::post('/customers/{id}/vehicles',          [OutletManagerController::class, 'addCustomerVehicle']);

        // Booking Management
        Route::get('/orders',                            [OutletManagerController::class, 'getOrders']);
        Route::post('/orders',                           [OutletManagerController::class, 'createOrder']);
        Route::post('/orders/assign',                    [OutletManagerController::class, 'assignOrders']);
        Route::put('/orders/{id}/status',                [OutletManagerController::class, 'updateStatus']);
        Route::get('/orders/{id}/invoice',               [OutletManagerController::class, 'downloadInvoice']);

        // Expense Management
        Route::get('/expenses',                          [OutletManagerController::class, 'getExpenses']);
        Route::post('/expenses',                         [OutletManagerController::class, 'addExpense']);
        Route::put('/expenses/{id}',                     [OutletManagerController::class, 'updateExpense']);
        Route::delete('/expenses/{id}',                  [OutletManagerController::class, 'deleteExpense']);

        // Inventory Management
        Route::get('/inventory',                         [OutletManagerController::class, 'getInventory']);
        Route::post('/inventory',                        [OutletManagerController::class, 'addInventoryItem']);
        Route::put('/inventory/{id}',                    [OutletManagerController::class, 'updateInventoryItem']);
        Route::post('/inventory/{id}/adjust',            [OutletManagerController::class, 'adjustInventoryStock']);
        Route::delete('/inventory/{id}',                 [OutletManagerController::class, 'deleteInventoryItem']);

        // Staff Management
        Route::get('/staff',                             [OutletManagerController::class, 'getStaff']);
        Route::post('/staff',                            [OutletManagerController::class, 'addStaff']);
        Route::put('/staff/{id}',                        [OutletManagerController::class, 'updateStaff']);
        Route::delete('/staff/{id}',                     [OutletManagerController::class, 'deleteStaff']);

        // Reports (Custom Filter)
        Route::get('/reports',                           [OutletManagerController::class, 'getReports']);

        // Billing Management
        Route::get('/billing',                           [OutletManagerController::class, 'getBilling']);
        Route::post('/billing/{id}/collect',             [OutletManagerController::class, 'collectBillPayment']);
    });
});

// Public Feedback Endpoints
Route::get('/partner-valuable-feedback', [PartnerValuableFeedbackController::class, 'index']);
