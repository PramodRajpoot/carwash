<template>
  <div class="dash-layout">
    <div v-if="showMobileMenu" class="modal-overlay" style="z-index: 1040" @click="showMobileMenu = false"></div>

    <aside class="dash-sidebar" :class="{ 'mobile-open': showMobileMenu }">
      <div class="dash-sidebar-logo">
        <router-link to="/" style="display:flex;align-items:center;text-decoration:none;">
          <img src="/logo.png" alt="Cleanatdoorstep" class="brand-logo-img" style="height:48px;max-width:180px;object-fit:contain;" />
        </router-link>
      </div>
      <ul class="dash-sidebar-nav">
        <!-- Customer Sidebar -->
        <template v-if="role === 'customer'">
          <li><router-link to="/customer"><span class="nav-icon">📊</span> Dashboard</router-link></li>
          <li><router-link to="/customer/bookings"><span class="nav-icon">📅</span> Bookings</router-link></li>
          <li><router-link to="/customer/vehicles"><span class="nav-icon">🚗</span> My Vehicles</router-link></li>
          <li><router-link to="/customer/subscriptions"><span class="nav-icon">📦</span> Subscriptions</router-link></li>
          <li><router-link to="/customer/wallet"><span class="nav-icon">💰</span> E-Points Wallet</router-link></li>
          <li><router-link to="/customer/referrals"><span class="nav-icon">🔗</span> Referrals</router-link></li>
          <li><router-link to="/customer/offers"><span class="nav-icon">🎟️</span> Offers</router-link></li>
          <li><router-link to="/customer/support"><span class="nav-icon">🎫</span> Support</router-link></li>
          <li>
            <router-link to="/customer/notifications">
              <span class="nav-icon">🔔</span> Notifications
              <span v-if="unreadCount > 0" style="margin-left:auto;background:var(--accent-cyan);color:#000;font-size:0.7rem;padding:0.15rem 0.4rem;border-radius:999px;font-weight:700">{{ unreadCount }}</span>
            </router-link>
          </li>
          <li><router-link to="/customer/wishlist"><span class="nav-icon">❤️</span> Wishlist</router-link></li>
        </template>

        <!-- Washer Sidebar -->
        <template v-else-if="role === 'washer'">
          <li><router-link to="/washer"><span class="nav-icon">📊</span> Dashboard</router-link></li>
          <li><router-link to="/washer/tasks"><span class="nav-icon">🧼</span> My Tasks</router-link></li>
        </template>

        <!-- Outlet Manager Sidebar -->
        <template v-else-if="role === 'outlet_manager'">
          <li><router-link to="/outlet-panel" exact><span class="nav-icon">📊</span> Dashboard</router-link></li>
          <li><router-link to="/outlet-panel/bookings"><span class="nav-icon">📋</span> Booking Management</router-link></li>
          <li><router-link to="/outlet-panel/customers"><span class="nav-icon">🤝</span> Customer Management</router-link></li>
          <li><router-link to="/outlet-panel/expenses"><span class="nav-icon">💰</span> Expense Management</router-link></li>
          <li><router-link to="/outlet-panel/inventory"><span class="nav-icon">📦</span> Inventory Management</router-link></li>
          <li><router-link to="/outlet-panel/staff"><span class="nav-icon">👥</span> Staff Management</router-link></li>
          <li><router-link to="/outlet-panel/reports"><span class="nav-icon">📈</span> Reports</router-link></li>
          <li><router-link to="/outlet-panel/billing"><span class="nav-icon">🧾</span> Billing Management</router-link></li>
        </template>

        <!-- Franchisee Sidebar -->
        <template v-else-if="role === 'franchisee'">
          <li><router-link to="/franchisee"><span class="nav-icon">📊</span> Dashboard</router-link></li>
          <template v-if="!isInactiveFranchisee">
            <li><router-link to="/franchisee/orders"><span class="nav-icon">📋</span> Booking Management</router-link></li>
            <li><router-link to="/franchisee/washers"><span class="nav-icon">🧼</span> Our Washers</router-link></li>
            <li><router-link to="/franchisee/slots"><span class="nav-icon">🕐</span> Slots Management</router-link></li>
            <li><router-link to="/franchisee/subscriptions"><span class="nav-icon">📦</span> Subscriptions</router-link></li>
            <li><router-link to="/franchisee/royalty"><span class="nav-icon">💳</span> Royalty</router-link></li>
            <li><router-link to="/franchisee/expenses"><span class="nav-icon">💰</span> Expenses</router-link></li>
            <li><router-link to="/franchisee/reports"><span class="nav-icon">📈</span> Reports</router-link></li>
            <li><router-link to="/franchisee/offers"><span class="nav-icon">🎟️</span> Offers</router-link></li>
          </template>
        </template>

        <!-- Admin Sidebar -->
        <template v-else-if="role === 'admin'">
          <li><router-link to="/admin"><span class="nav-icon">📊</span> Dashboard</router-link></li>
          <li><router-link to="/admin/franchisees"><span class="nav-icon">🏪</span> Franchisees</router-link></li>
          <li><router-link to="/admin/washers"><span class="nav-icon">🧼</span> Washers</router-link></li>
          <li><router-link to="/admin/customers"><span class="nav-icon">🤝</span> Customer management</router-link></li>
          <li><router-link to="/admin/users"><span class="nav-icon">👥</span> Users</router-link></li>
          <li><router-link to="/admin/orders"><span class="nav-icon">📋</span> Booking Management</router-link></li>
          <li><router-link to="/admin/packages"><span class="nav-icon">📦</span> Packages</router-link></li>
          <li><router-link to="/admin/slots"><span class="nav-icon">🕐</span> Slots</router-link></li>
          <li><router-link to="/admin/coupons"><span class="nav-icon">🎟️</span> Coupons</router-link></li>
          <li><router-link to="/admin/referrals"><span class="nav-icon">🔗</span> Referrals</router-link></li>
          <li><router-link to="/admin/tickets"><span class="nav-icon">🎫</span> Support Tickets</router-link></li>
          <li><router-link to="/admin/deletion-requests"><span class="nav-icon">🗑️</span> Account Deletions</router-link></li>
          <li><router-link to="/admin/blog"><span class="nav-icon">📝</span> Blog</router-link></li>
          <li><router-link to="/admin/reports"><span class="nav-icon">📈</span> Reports</router-link></li>
        </template>

        <!-- Super Admin Sidebar -->
        <template v-else-if="role === 'super_admin'">
          <li><router-link to="/super-admin"><span class="nav-icon">🛡️</span> Dashboard</router-link></li>
          <li><router-link to="/super-admin/franchisees"><span class="nav-icon">🏪</span> Franchise management</router-link></li>
          <li><router-link to="/super-admin/washers"><span class="nav-icon">🧼</span> Washer Management</router-link></li>
          <li><router-link to="/super-admin/customers"><span class="nav-icon">🤝</span> Customer management</router-link></li>
          <li><router-link to="/super-admin/users"><span class="nav-icon">👥</span> User & Role Management</router-link></li>
          <li><router-link to="/super-admin/orders"><span class="nav-icon">📋</span> Booking management</router-link></li>
          <li><router-link to="/super-admin/services"><span class="nav-icon">🚗</span> Services management</router-link></li>
          <li><router-link to="/super-admin/packages"><span class="nav-icon">📦</span> Subscription plan</router-link></li>
          <li><router-link to="/super-admin/partners"><span class="nav-icon">❓</span> (Partner app) Franchise queries</router-link></li>
          <li><router-link to="/super-admin/withdrawals"><span class="nav-icon">💸</span> Payouts & Withdrawals</router-link></li>
          <li><router-link to="/super-admin/reports"><span class="nav-icon">📈</span> Reports & Analytics</router-link></li>
          <li><router-link to="/super-admin/marketing"><span class="nav-icon">📢</span> Marketing</router-link></li>
          <li @click="isCmsOpen = !isCmsOpen" style="cursor: pointer; padding:0.5rem 1.5rem;font-size:0.72rem;text-transform:uppercase;letter-spacing:1px;color:var(--text-muted);border-top:1px solid var(--border-color);margin-top:0.5rem; display: flex; justify-content: space-between; align-items: center; user-select: none;">
            <span>CMS Management</span>
            <svg style="transition: transform 0.2s; width: 14px; height: 14px;" :style="{ transform: isCmsOpen ? 'rotate(90deg)' : 'rotate(0deg)' }" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"></polyline></svg>
          </li>
          <template v-if="isCmsOpen">
            <li><router-link to="/super-admin/cms/about"><span class="nav-icon">ℹ️</span> About Us</router-link></li>
            <li><router-link to="/super-admin/testimonials"><span class="nav-icon">💬</span> Testimonials</router-link></li>
            <li><router-link to="/super-admin/happy-customers"><span class="nav-icon">😊</span> Happy Customers</router-link></li>
            <li><router-link to="/super-admin/blog"><span class="nav-icon">📝</span> Blog</router-link></li>
            <li><router-link to="/super-admin/faqs"><span class="nav-icon">❓</span> FAQs</router-link></li>
            <li><router-link to="/super-admin/cms/privacy-policy"><span class="nav-icon">🔒</span> Privacy Policy</router-link></li>
            <li><router-link to="/super-admin/cms/terms"><span class="nav-icon">📜</span> Terms & Conditions</router-link></li>
            <li><router-link to="/super-admin/cms/contact"><span class="nav-icon">📞</span> Contact Page</router-link></li>
            <li><router-link to="/super-admin/banners"><span class="nav-icon">🖼️</span> Banners</router-link></li>
            <li><router-link to="/super-admin/gallery"><span class="nav-icon">📸</span> Gallery</router-link></li>
          </template>
          <li style="border-top:1px solid var(--border-color);margin-top:0.5rem;padding-top:0.5rem;"></li>
          <li><router-link to="/super-admin/payment-gateway"><span class="nav-icon">💳</span> Payment Gateway</router-link></li>
          <li><router-link to="/super-admin/referrals"><span class="nav-icon">🔗</span> Refferal Program</router-link></li>
          <li><router-link to="/super-admin/settings"><span class="nav-icon">⚙️</span> Setting</router-link></li>
          <li><router-link to="/super-admin/tickets"><span class="nav-icon">🎫</span> Supports</router-link></li>
          <li><router-link to="/super-admin/deletion-requests"><span class="nav-icon">🗑️</span> Account Deletions</router-link></li>
          <li><router-link to="/super-admin/partner-valuable-feedback"><span class="nav-icon">🎥</span> Partner Valuable Feedback</router-link></li>
        </template>
      </ul>
      <div style="padding:0 1.5rem;margin-top:auto;border-top:1px solid var(--border-color);padding-top:1rem">
        <router-link to="/" class="btn btn-ghost btn-sm w-full" style="justify-content:flex-start;gap:0.5rem">🏠 Website</router-link>
        <button class="btn btn-ghost btn-sm w-full" style="justify-content:flex-start;gap:0.5rem;margin-top:0.25rem" @click="logout">🚪 Logout</button>
      </div>
    </aside>

    <main class="dash-main">
      <div class="dash-header">
        <div style="display: flex; align-items: center;">
          <button class="dash-mobile-toggle" @click="showMobileMenu = true">☰</button>
          <h1>{{ pageTitle }}</h1>
        </div>
        <div class="user-info">
          <button class="theme-toggle-inline" @click="toggleTheme" :title="isDark ? 'Switch to Light Mode' : 'Switch to Dark Mode'">
            {{ isDark ? '☀️' : '🌙' }}
          </button>
          <div class="user-menu-wrapper" style="position:relative">
            <div class="avatar avatar-btn" @click="showUserMenu = !showUserMenu" tabindex="0" @blur="delayCloseMenu">
              <img v-if="user.avatar" :src="'/' + user.avatar" class="avatar-img-header" alt="" />
              <span v-else>{{ user.name ? user.name.charAt(0).toUpperCase() : 'U' }}</span>
            </div>
            <transition name="menu-fade">
              <div v-if="showUserMenu" class="user-dropdown">
                <div style="padding: 0.5rem 1rem; border-bottom: 1px solid var(--border-color); margin-bottom: 0.5rem;">
                  <div style="font-weight: 600; line-height: 1.2;">{{ user.name }}</div>
                  <div class="text-secondary" style="font-size: 0.75rem; text-transform: capitalize; margin-top: 0.25rem;">{{ role.replace('_', ' ') }}</div>
                </div>
                <router-link :to="profileRoute" class="dropdown-item" @click.native="showUserMenu = false">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                  Profile
                </router-link>
                <button class="dropdown-item" @click="logout">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                  Logout
                </button>
              </div>
            </transition>
          </div>
        </div>
      </div>
      <router-view />
    </main>
  </div>
</template>

<script>
import axios from 'axios';
export default {
  name: 'DashboardLayout',
  data() {
    return {
      user: JSON.parse(localStorage.getItem('auth_user') || '{}'),
      isDark: true,
      unreadCount: 0,
      showUserMenu: false,
      showMobileMenu: false,
      isCmsOpen: true, // Default to open
    };
  },
  computed: {
    role() { return this.user.role || 'customer'; },
    isInactiveFranchisee() {
      if (this.role !== 'franchisee') return false;
      return this.user.franchisee?.status === 'inactive' || this.user.status === 'inactive';
    },
    profileRoute() {
      const base = {
        customer: '/customer',
        franchisee: '/franchisee',
        admin: '/admin',
        super_admin: '/super-admin',
        'super-admin': '/super-admin',
        washer: '/washer',
        outlet_manager: '/outlet-panel',
      };
      return (base[this.role] || '/customer') + '/profile';
    },
    pageTitle() {
      const n = this.$route.name || '';
      const map = {
        'customer-dashboard': 'Dashboard', 'customer-bookings': 'Bookings', 'customer-vehicles': 'My Vehicles',
        'customer-subscriptions': 'Subscriptions', 'customer-wallet': 'E-Points Wallet', 'customer-referrals': 'Referrals',
        'customer-offers': 'Offers & Coupons', 'customer-support': 'Help & Support', 'customer-notifications': 'Notifications',
        'customer-wishlist': 'Wishlist', 'customer-profile': 'My Profile',
        'washer-dashboard': 'Washer Station', 'washer-tasks': 'Assigned Tasks', 'washer-profile': 'My Profile',
        'outlet-manager-dashboard': 'Outlet Partners Dashboard',
        'outlet-manager-orders': 'Booking Management',
        'outlet-manager-customers': 'Customer Management',
        'outlet-manager-expenses': 'Expense Management',
        'outlet-manager-inventory': 'Inventory Management',
        'outlet-manager-staff': 'Staff Management',
        'outlet-manager-reports': 'Outlet Reports',
        'outlet-manager-billing': 'Billing Management',
        'outlet-manager-profile': 'My Profile',
        'franchisee-dashboard': 'Dashboard', 'franchisee-orders': 'Booking Management', 'franchisee-washers': 'Our Washer Team', 'franchisee-slots': 'Slots Management',
        'franchisee-expenses': 'Expenses',
        'franchisee-reports': 'Reports', 'franchisee-royalty': 'Royalty Management', 'franchisee-subscriptions': 'Subscriptions',
        'franchisee-offers': 'Offers', 'franchisee-profile': 'My Profile',
        'admin-dashboard': 'Dashboard', 'admin-franchisees': 'Franchise Management', 'admin-washers': 'Washer Management',
        'admin-users': 'Users', 'admin-orders': 'Booking Management', 'admin-slots': 'Slots',
        'admin-coupons': 'Coupons', 'admin-reports': 'Reports',
        'admin-packages': 'Subscription Packages', 'admin-referrals': 'Referral Network', 'admin-blog': 'Blog',
        'admin-tickets': 'Support Tickets', 'admin-deletion-requests': 'Account Deletion Requests', 'admin-partners': 'Partner Applications', 'admin-customers': 'Customer Management',
        'admin-profile': 'My Profile',
        'superadmin-dashboard': 'Super Admin Dashboard', 'superadmin-admins': 'Admin Management',
        'superadmin-washers': 'Washer Management', 'superadmin-customers': 'Customer Management',
        'superadmin-orders': 'Booking Management', 'superadmin-settings': 'Platform Settings', 'superadmin-service-partners': 'Service Partners Management',
        'superadmin-marketing': 'Marketing', 'superadmin-withdrawals': 'Payouts & Withdrawals',
        'superadmin-happy-customers': 'Happy Customers', 'superadmin-partner-feedback': 'Partner Valuable Feedback',
        'superadmin-gallery': 'Gallery',
        'superadmin-deletion-requests': 'Account Deletion Requests', 'superadmin-profile': 'My Profile',
      };
      return map[n] || n.split('-').map(w => w.charAt(0).toUpperCase() + w.slice(1)).join(' ');
    },
  },
  methods: {
    toggleTheme() {
      this.isDark = !this.isDark;
      const theme = this.isDark ? 'dark' : 'light';
      document.documentElement.setAttribute('data-theme', theme);
      localStorage.setItem('ch_theme', theme);
    },
    loadTheme() {
      const saved = localStorage.getItem('ch_theme') || 'dark';
      this.isDark = saved === 'dark';
      document.documentElement.setAttribute('data-theme', saved);
    },
    delayCloseMenu() {
      setTimeout(() => { this.showUserMenu = false; }, 200);
    },
    async logout() {
      this.showUserMenu = false;
      try { await axios.post('/api/auth/logout'); } catch (e) {}
      localStorage.removeItem('auth_token');
      localStorage.removeItem('auth_user');
      this.$router.push('/login');
    },
    async loadUnread() {
      if (this.role === 'customer') {
        try { const { data } = await axios.get('/api/notifications'); this.unreadCount = data.unread_count || 0; }
        catch (e) {}
      }
    },
    updateLocalUser() {
      this.user = JSON.parse(localStorage.getItem('auth_user') || '{}');
    },
    async refreshUserData() {
      if (this.role === 'franchisee') {
        try {
          const { data } = await axios.get('/api/auth/me');
          if (data) {
            this.user = data;
            localStorage.setItem('auth_user', JSON.stringify(data));
          }
        } catch (e) {}
      }
    },
  },
  mounted() {
    this.loadTheme();
    this.loadUnread();
    this.refreshUserData();
    window.addEventListener('user-updated', this.updateLocalUser);
  },
  watch: {
    $route() {
      this.showMobileMenu = false;
    }
  },
  beforeUnmount() {
    window.removeEventListener('user-updated', this.updateLocalUser);
  },
};
</script>
