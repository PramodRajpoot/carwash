// Layouts
import LandingLayout from '@/layouts/LandingLayout.vue';
import DashboardLayout from '@/layouts/DashboardLayout.vue';

// Public Views
import HomeView from '@/views/public/HomeView.vue';
import AboutView from '@/views/public/AboutView.vue';
import ServicesView from '@/views/public/ServicesView.vue';
import OutletView from '@/views/public/OutletView.vue';
import CentersView from '@/views/public/CentersView.vue';
import PartnerView from '@/views/public/PartnerView.vue';
import ContactView from '@/views/public/ContactView.vue';
import BlogView from '@/views/public/BlogView.vue';
import BlogPostView from '@/views/public/BlogPostView.vue';
import TermsView from '@/views/public/TermsView.vue';
import PrivacyView from '@/views/public/PrivacyView.vue';
import DeleteAccountView from '@/views/public/DeleteAccountView.vue';

// Auth Views
import LoginView from '@/views/auth/LoginView.vue';
import RegisterView from '@/views/auth/RegisterView.vue';
import ResetPasswordView from '@/views/auth/ResetPasswordView.vue';
import OAuthCallbackView from '@/views/auth/OAuthCallbackView.vue';

// Customer Views
import CustomerDashboard from '@/views/customer/CustomerDashboard.vue';
import CustomerBookings from '@/views/customer/CustomerBookings.vue';
import CustomerVehicles from '@/views/customer/CustomerVehicles.vue';
import CustomerSubscriptions from '@/views/customer/CustomerSubscriptions.vue';
import CustomerWishlist from '@/views/customer/CustomerWishlist.vue';
import CustomerReferrals from '@/views/customer/CustomerReferrals.vue';
import CustomerWallet from '@/views/customer/CustomerWallet.vue';
import CustomerSupport from '@/views/customer/CustomerSupport.vue';
import CustomerOffers from '@/views/customer/CustomerOffers.vue';
import CustomerNotifications from '@/views/customer/CustomerNotifications.vue';
import CustomerProfile from '@/views/customer/CustomerProfile.vue';

// Franchisee Views
import FranchiseeDashboard from '@/views/franchisee/FranchiseeDashboard.vue';
import FranchiseeOrders from '@/views/franchisee/FranchiseeOrders.vue';
import FranchiseeExpenses from '@/views/franchisee/FranchiseeExpenses.vue';
import FranchiseeReports from '@/views/franchisee/FranchiseeReports.vue';
import FranchiseeRoyalty from '@/views/franchisee/FranchiseeRoyalty.vue';
import FranchiseeSubscriptions from '@/views/franchisee/FranchiseeSubscriptions.vue';
import FranchiseeOffers from '@/views/franchisee/FranchiseeOffers.vue';
import FranchiseeSlots from '@/views/franchisee/FranchiseeSlots.vue';
import FranchiseeWashers from '@/views/franchisee/FranchiseeWashers.vue';

// Washer Views
import WasherDashboard from '@/views/washer/WasherDashboard.vue';
import WasherTasks from '@/views/washer/WasherTasks.vue';

// Outlet Manager Views
import OutletManagerDashboard from '@/views/outlet-manager/OutletManagerDashboard.vue';
import OutletManagerOrders from '@/views/outlet-manager/OutletManagerOrders.vue';
import OutletManagerCustomers from '@/views/outlet-manager/OutletManagerCustomers.vue';
import OutletManagerExpenses from '@/views/outlet-manager/OutletManagerExpenses.vue';
import OutletManagerInventory from '@/views/outlet-manager/OutletManagerInventory.vue';
import OutletManagerStaff from '@/views/outlet-manager/OutletManagerStaff.vue';
import OutletManagerReports from '@/views/outlet-manager/OutletManagerReports.vue';
import OutletManagerBilling from '@/views/outlet-manager/OutletManagerBilling.vue';

// Admin Views
import AdminDashboard from '@/views/admin/AdminDashboard.vue';
import AdminUsers from '@/views/admin/AdminUsers.vue';
import AdminOrders from '@/views/admin/AdminOrders.vue';
import AdminSlots from '@/views/admin/AdminSlots.vue';
import AdminCoupons from '@/views/admin/AdminCoupons.vue';
import AdminReports from '@/views/admin/AdminReports.vue';
import AdminFranchisees from '@/views/admin/AdminFranchisees.vue';
import AdminWashers from '@/views/admin/AdminWashers.vue';
import AdminPackages from '@/views/admin/AdminPackages.vue';
import AdminReferrals from '@/views/admin/AdminReferrals.vue';
import AdminBlog from '@/views/admin/AdminBlog.vue';
import AdminTickets from '@/views/admin/AdminTickets.vue';
import AdminPartners from '@/views/admin/AdminPartners.vue';
import AdminDeletionRequests from '@/views/admin/AdminDeletionRequests.vue';

// Super Admin Views
import SuperAdminDashboard from '@/views/super-admin/SuperAdminDashboard.vue';
import SuperAdminAdmins from '@/views/super-admin/SuperAdminAdmins.vue';
import SuperAdminSettings from '@/views/super-admin/SuperAdminSettings.vue';
import SuperAdminSlots from '@/views/super-admin/SuperAdminSlots.vue';
import SuperAdminBanners from '@/views/super-admin/SuperAdminBanners.vue';
import SuperAdminGallery from '@/views/super-admin/SuperAdminGallery.vue';
import SuperAdminServicePartners from '@/views/super-admin/SuperAdminServicePartners.vue';
import SuperAdminTestimonials from '@/views/super-admin/SuperAdminTestimonials.vue';
import SuperAdminPartnerFeedback from '@/views/super-admin/SuperAdminPartnerFeedback.vue';
import SuperAdminFaqs from '@/views/super-admin/SuperAdminFaqs.vue';
import CmsAboutUs from '@/views/super-admin/cms/CmsAboutUs.vue';
import CmsPrivacyPolicy from '@/views/super-admin/cms/CmsPrivacyPolicy.vue';
import CmsTerms from '@/views/super-admin/cms/CmsTerms.vue';
import CmsContact from '@/views/super-admin/cms/CmsContact.vue';
import SuperAdminPaymentGateway from '@/views/super-admin/SuperAdminPaymentGateway.vue';
import SuperAdminOrders from '@/views/super-admin/SuperAdminOrders.vue';
import SuperAdminServices from '@/views/super-admin/SuperAdminServices.vue';
import SuperAdminMarketing from '@/views/super-admin/SuperAdminMarketing.vue';
import SuperAdminWithdrawals from '@/views/super-admin/SuperAdminWithdrawals.vue';
import SuperAdminPartnerValuableFeedback from '@/views/super-admin/SuperAdminPartnerValuableFeedback.vue';

export const routes = [
    // ── Public Pages ─────────────────────────────────────────────
    {
        path: '/',
        component: LandingLayout,
        children: [
            { path: '', name: 'home', component: HomeView },
            { path: 'about', name: 'about', component: AboutView },
            { path: 'services', name: 'services', component: ServicesView },
            { path: 'outlet', name: 'outlet', component: OutletView },
            { path: 'centers', name: 'centers', component: CentersView },
            { path: 'become-partner', name: 'partner', component: PartnerView },
            { path: 'contact', name: 'contact', component: ContactView },
            { path: 'blog', name: 'blog', component: BlogView },
            { path: 'blog/:slug', name: 'blog-post', component: BlogPostView },
            { path: 'terms', name: 'terms', component: TermsView },
            { path: 'privacy', name: 'privacy', component: PrivacyView },
            { path: 'delete-account', name: 'delete-account', component: DeleteAccountView },
        ],
    },

    // ── Auth ─────────────────────────────────────────────────────
    { path: '/login', name: 'login', component: LoginView, meta: { guest: true } },
    { path: '/register', name: 'register', component: RegisterView, meta: { guest: true } },
    { path: '/reset-password', name: 'reset-password', component: ResetPasswordView },
    { path: '/oauth/callback', name: 'oauth-callback', component: OAuthCallbackView, meta: { guest: true } },

    // ── Customer Dashboard ───────────────────────────────────────
    {
        path: '/customer',
        component: DashboardLayout,
        meta: { requiresAuth: true, role: 'customer' },
        children: [
            { path: '', name: 'customer-dashboard', component: CustomerDashboard },
            { path: 'bookings', name: 'customer-bookings', component: CustomerBookings },
            { path: 'vehicles', name: 'customer-vehicles', component: CustomerVehicles },
            { path: 'subscriptions', name: 'customer-subscriptions', component: CustomerSubscriptions },
            { path: 'wishlist', name: 'customer-wishlist', component: CustomerWishlist },
            { path: 'referrals', name: 'customer-referrals', component: CustomerReferrals },
            { path: 'wallet', name: 'customer-wallet', component: CustomerWallet },
            { path: 'support', name: 'customer-support', component: CustomerSupport },
            { path: 'offers', name: 'customer-offers', component: CustomerOffers },
            { path: 'notifications', name: 'customer-notifications', component: CustomerNotifications },
            { path: 'profile', name: 'customer-profile', component: CustomerProfile },
        ],
    },

    // ── Franchisee Panel ─────────────────────────────────────────
    {
        path: '/franchisee',
        component: DashboardLayout,
        meta: { requiresAuth: true, role: 'franchisee' },
        children: [
            { path: '', name: 'franchisee-dashboard', component: FranchiseeDashboard },
            { path: 'orders', name: 'franchisee-orders', component: FranchiseeOrders },
            { path: 'washers', name: 'franchisee-washers', component: FranchiseeWashers },
            { path: 'slots', name: 'franchisee-slots', component: FranchiseeSlots },
            { path: 'expenses', name: 'franchisee-expenses', component: FranchiseeExpenses },
            { path: 'reports', name: 'franchisee-reports', component: FranchiseeReports },
            { path: 'royalty', name: 'franchisee-royalty', component: FranchiseeRoyalty },
            { path: 'subscriptions', name: 'franchisee-subscriptions', component: FranchiseeSubscriptions },
            { path: 'offers', name: 'franchisee-offers', component: FranchiseeOffers },
            { path: 'profile', name: 'franchisee-profile', component: CustomerProfile },
        ],
    },

    // ── Admin / Super Admin ───────────────────────────────────────
    {
        path: '/admin',
        component: DashboardLayout,
        meta: { requiresAuth: true, role: 'admin' },
        children: [
            { path: '', name: 'admin-dashboard', component: AdminDashboard },
            { path: 'users', name: 'admin-users', component: AdminUsers },
            { path: 'washers', name: 'admin-washers', component: AdminWashers },
            { path: 'orders', name: 'admin-orders', component: AdminOrders },
            { path: 'slots', name: 'admin-slots', component: AdminSlots },
            { path: 'coupons', name: 'admin-coupons', component: AdminCoupons },
            { path: 'reports', name: 'admin-reports', component: AdminReports },
            { path: 'franchisees', name: 'admin-franchisees', component: AdminFranchisees },
            { path: 'packages', name: 'admin-packages', component: AdminPackages },
            { path: 'referrals', name: 'admin-referrals', component: AdminReferrals },
            { path: 'blog', name: 'admin-blog', component: AdminBlog },
            { path: 'customers', name: 'admin-customers', component: () => import('@/views/super-admin/SuperAdminCustomers.vue') },
            { path: 'tickets', name: 'admin-tickets', component: AdminTickets },
            { path: 'deletion-requests', name: 'admin-deletion-requests', component: AdminDeletionRequests },
            { path: 'profile', name: 'admin-profile', component: CustomerProfile },
        ],
    },

    // ── Super Admin ───────────────────────────────────────────────
    {
        path: '/super-admin',
        component: DashboardLayout,
        meta: { requiresAuth: true, role: 'super_admin' },
        children: [
            { path: '', name: 'superadmin-dashboard', component: SuperAdminDashboard },
            { path: 'admins', name: 'superadmin-admins', component: SuperAdminAdmins },
            { path: 'settings', name: 'superadmin-settings', component: SuperAdminSettings },
            { path: 'master-slots', name: 'superadmin-slots', component: SuperAdminSlots },
            { path: 'banners', name: 'superadmin-banners', component: SuperAdminBanners },
            { path: 'gallery', name: 'superadmin-gallery', component: SuperAdminGallery },
            { path: 'service-partners', name: 'superadmin-service-partners', component: SuperAdminServicePartners },
            { path: 'testimonials', name: 'superadmin-testimonials', component: SuperAdminTestimonials },
            { path: 'partner-feedback', name: 'superadmin-partner-feedback', component: SuperAdminPartnerFeedback },
            { path: 'faqs', name: 'superadmin-faqs', component: SuperAdminFaqs },
            { path: 'cms/about', name: 'superadmin-cms-about', component: CmsAboutUs },
            { path: 'cms/privacy-policy', name: 'superadmin-cms-privacy-policy', component: CmsPrivacyPolicy },
            { path: 'cms/terms', name: 'superadmin-cms-terms', component: CmsTerms },
            { path: 'cms/contact', name: 'superadmin-cms-contact', component: CmsContact },
            { path: 'partner-valuable-feedback', name: 'superadmin-partner-valuable-feedback', component: SuperAdminPartnerValuableFeedback },
            // Super admin also has access to all admin sub-pages via their own routes
            { path: 'users', name: 'superadmin-users', component: AdminUsers },
            { path: 'customers', name: 'superadmin-customers', component: () => import('@/views/super-admin/SuperAdminCustomers.vue') },
            { path: 'orders', name: 'superadmin-orders', component: SuperAdminOrders },
            { path: 'services', name: 'superadmin-services', component: SuperAdminServices },
            { path: 'franchisees', name: 'superadmin-franchisees', component: AdminFranchisees },
            { path: 'washers', name: 'superadmin-washers', component: AdminWashers },
            { path: 'packages', name: 'superadmin-packages', component: AdminPackages },
            { path: 'referrals', name: 'superadmin-referrals', component: AdminReferrals },
            { path: 'coupons', name: 'superadmin-coupons', component: AdminCoupons },
            { path: 'blog', name: 'superadmin-blog', component: AdminBlog },
            { path: 'tickets', name: 'superadmin-tickets', component: AdminTickets },
            { path: 'deletion-requests', name: 'superadmin-deletion-requests', component: AdminDeletionRequests },
            { path: 'partners', name: 'superadmin-partners', component: AdminPartners },
            { path: 'reports', name: 'superadmin-reports', component: AdminReports },
            { path: 'payment-gateway', name: 'superadmin-payment-gateway', component: SuperAdminPaymentGateway },
            { path: 'marketing', name: 'superadmin-marketing', component: SuperAdminMarketing },
            { path: 'withdrawals', name: 'superadmin-withdrawals', component: SuperAdminWithdrawals },
            { path: 'happy-customers', name: 'superadmin-happy-customers', component: SuperAdminPartnerFeedback },
            { path: 'profile', name: 'superadmin-profile', component: CustomerProfile },
        ],
    },

    // ── Washer Station ───────────────────────────────────────────
    {
        path: '/washer',
        component: DashboardLayout,
        meta: { requiresAuth: true, role: 'washer' },
        children: [
            { path: '', name: 'washer-dashboard', component: WasherDashboard },
            { path: 'tasks', name: 'washer-tasks', component: WasherTasks },
            { path: 'profile', name: 'washer-profile', component: CustomerProfile },
        ],
    },

    // ── Outlet Manager Panel ─────────────────────────────────────
    {
        path: '/outlet-panel',
        component: DashboardLayout,
        meta: { requiresAuth: true, role: 'outlet_manager' },
        children: [
            { path: '', name: 'outlet-manager-dashboard', component: OutletManagerDashboard },
            { path: 'bookings', name: 'outlet-manager-orders', component: OutletManagerOrders },
            { path: 'customers', name: 'outlet-manager-customers', component: OutletManagerCustomers },
            { path: 'expenses', name: 'outlet-manager-expenses', component: OutletManagerExpenses },
            { path: 'inventory', name: 'outlet-manager-inventory', component: OutletManagerInventory },
            { path: 'staff', name: 'outlet-manager-staff', component: OutletManagerStaff },
            { path: 'reports', name: 'outlet-manager-reports', component: OutletManagerReports },
            { path: 'billing', name: 'outlet-manager-billing', component: OutletManagerBilling },
            { path: 'profile', name: 'outlet-manager-profile', component: CustomerProfile },
        ],
    },

    // ── Catch-all ─────────────────────────────────────────────────
    { path: '/:pathMatch(.*)*', redirect: '/' },
];
