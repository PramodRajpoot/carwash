<template>
  <div>
    <!-- Fixed top-right theme toggle -->
    <button class="theme-toggle-fixed" @click="toggleTheme" :title="isDark ? 'Switch to Light Mode' : 'Switch to Dark Mode'">
      {{ isDark ? '☀️' : '🌙' }}
    </button>

    <div class="notification-strip">
      🚗 Book your first wash &amp; get <strong>10% OFF</strong> — Use code <strong>WELCOME10</strong> | India's #1 Doorstep Car Cleaning Service
    </div>
    <nav class="navbar">
      <div class="navbar-inner">
        <router-link to="/" class="navbar-logo" style="display:flex;align-items:center;text-decoration:none;">
          <img src="/logo.png" alt="Cleanatdoorstep" style="height:48px;max-width:180px;object-fit:contain;" />
        </router-link>
        <button class="mobile-toggle" @click="menuOpen = !menuOpen">☰</button>
        <ul class="navbar-links" :class="{ open: menuOpen }">
          <li><router-link to="/" @click="menuOpen = false">Home</router-link></li>
          <li><router-link to="/about" @click="menuOpen = false">About Us</router-link></li>
          <li><router-link to="/services" @click="menuOpen = false">Services</router-link></li>
          <li><router-link to="/outlet" @click="menuOpen = false">Outlet</router-link></li>
          <li><router-link to="/centers" @click="menuOpen = false">Doorstep Centers</router-link></li>
          <li><router-link to="/become-partner" @click="menuOpen = false">Become Partner</router-link></li>
          <li><router-link to="/contact" @click="menuOpen = false">Contact</router-link></li>
          <li v-if="!isLoggedIn"><router-link to="/login" class="btn btn-outline btn-sm" @click="menuOpen = false">SignIn</router-link></li>
          <li v-else><router-link :to="dashboardPath" class="btn btn-outline btn-sm" @click="menuOpen = false">Dashboard</router-link></li>
        </ul>
      </div>
    </nav>
    <router-view />
    <footer class="footer">
      <div class="container">
        <div class="footer-grid">
          <div>
            <router-link to="/" style="display:inline-block;margin-bottom:0.75rem;">
              <img src="/logo.png" alt="Cleanatdoorstep" style="height:52px;max-width:200px;object-fit:contain;" />
            </router-link>
            <p class="text-muted" style="font-size:0.9rem;line-height:1.7">India's premium doorstep vehicle cleaning &amp; detailing service. We bring the shine to your doorstep using eco-friendly waterless technology.</p>
          </div>
          <div>
            <h4>Quick Links</h4>
            <ul>
              <li><router-link to="/about">About Us</router-link></li>
              <li><router-link to="/services">Services</router-link></li>
              <li><router-link to="/centers">Doorstep Centers</router-link></li>
              <li><router-link to="/blog">Blog</router-link></li>
              <li><router-link to="/contact">Contact</router-link></li>
              <li><router-link to="/terms">Terms &amp; Conditions</router-link></li>
              <li><router-link to="/privacy">Privacy Policy</router-link></li>
              <li><router-link to="/delete-account">Delete Account</router-link></li>
            </ul>
          </div>
          <div>
            <h4>Services</h4>
            <ul>
              <li><router-link to="/services?category=carwash&vehicle=hatchback">Hatchback Wash</router-link></li>
              <li><router-link to="/services?category=carwash&vehicle=sedan">Sedan Detailing</router-link></li>
              <li><router-link to="/services?category=carwash&vehicle=suv">SUV Premium Wash</router-link></li>
              <li><router-link to="/services?category=carwash">Bus &amp; Fleet Cleaning</router-link></li>
              <li><router-link to="/outlet">Outlet</router-link></li>
            </ul>
          </div>
          <div>
            <h4>Contact</h4>
            <ul>
              <li><span class="text-muted" style="font-size:0.9rem">📞 +91 99102 26873</span></li>
              <li><span class="text-muted" style="font-size:0.9rem">✉️ info@cleanatdoorstep.com</span></li>
              <li><span class="text-muted" style="font-size:0.9rem">📍 Delhi, India</span></li>
            </ul>
          </div>
        </div>
        <div class="footer-bottom">
          © {{ new Date().getFullYear() }} Cleanatdoorstep. All rights reserved. | <router-link to="/terms" style="color:var(--text-muted)">Terms</router-link> · <router-link to="/privacy" style="color:var(--text-muted)">Privacy</router-link> · <router-link to="/delete-account" style="color:var(--text-muted)">Delete Account</router-link>
        </div>
      </div>
    </footer>
  </div>
</template>

<script>
export default {
  name: 'LandingLayout',
  data() {
    return {
      menuOpen: false,
      isDark: true,
    };
  },
  computed: {
    isLoggedIn() { return !!localStorage.getItem('auth_token'); },
    dashboardPath() {
      const u = JSON.parse(localStorage.getItem('auth_user') || '{}');
      const map = {
        customer: '/customer',
        washer: '/washer',
        outlet_manager: '/outlet-panel',
        franchisee: '/franchisee',
        admin: '/admin',
        super_admin: '/super-admin'
      };
      return map[u.role] || '/login';
    }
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
  },
  mounted() {
    this.loadTheme();
  },
};
</script>
