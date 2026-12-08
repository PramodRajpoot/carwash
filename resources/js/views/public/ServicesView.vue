<template>
  <div>
    <!-- Hero / Header -->
    <section class="section" style="padding-bottom: 1rem;">
      <div class="container text-center">
        <div class="section-title" style="margin-bottom: 1.5rem;">
          <h2>Our <span class="text-gradient">Services</span></h2>
          <p>Professional doorstep vehicle detailing & home cleaning services tailored for you.</p>
        </div>

        <!-- Primary Category Tabs -->
        <div class="flex gap-2 justify-center" style="margin-bottom: 1.25rem; flex-wrap: wrap;">
          <button
            type="button"
            class="btn"
            :class="activeCategory === 'all' ? 'btn-primary' : 'btn-outline'"
            style="border-radius: 9999px; padding: 0.5rem 1.25rem; font-weight: 600; display: inline-flex; align-items: center; gap: 0.4rem;"
            @click="setCategory('all')"
          >
            <span>✨ All Services</span>
            <span class="badge" style="background: rgba(255,255,255,0.2); font-size: 0.75rem; margin-left: 2px;">{{ counts.all }}</span>
          </button>
          <button
            type="button"
            class="btn"
            :class="activeCategory === 'carwash' ? 'btn-primary' : 'btn-outline'"
            style="border-radius: 9999px; padding: 0.5rem 1.25rem; font-weight: 600; display: inline-flex; align-items: center; gap: 0.4rem;"
            @click="setCategory('carwash')"
          >
            <span>🚗 Carwash</span>
            <span class="badge" style="background: rgba(255,255,255,0.2); font-size: 0.75rem; margin-left: 2px;">{{ counts.carwash }}</span>
          </button>
          <button
            type="button"
            class="btn"
            :class="activeCategory === 'home_cleaning' ? 'btn-primary' : 'btn-outline'"
            style="border-radius: 9999px; padding: 0.5rem 1.25rem; font-weight: 600; display: inline-flex; align-items: center; gap: 0.4rem;"
            @click="setCategory('home_cleaning')"
          >
            <span>🏠 Home Cleaning</span>
            <span class="badge" style="background: rgba(255,255,255,0.2); font-size: 0.75rem; margin-left: 2px;">{{ counts.home_cleaning }}</span>
          </button>
          <button
            type="button"
            class="btn"
            :class="activeCategory === 'outlet' ? 'btn-primary' : 'btn-outline'"
            style="border-radius: 9999px; padding: 0.5rem 1.25rem; font-weight: 600; display: inline-flex; align-items: center; gap: 0.4rem;"
            @click="setCategory('outlet')"
          >
            <span>🏪 Outlet Services</span>
            <span class="badge" style="background: rgba(255,255,255,0.2); font-size: 0.75rem; margin-left: 2px;">{{ counts.outlet }}</span>
          </button>
        </div>

        <!-- Dynamic Sub-filter Pills -->
        <div class="flex gap-2 justify-center" style="margin-bottom: 1.5rem; flex-wrap: wrap;">
          <button
            v-for="sub in currentSubFilters"
            :key="sub.value"
            type="button"
            class="btn btn-sm"
            :class="activeSubFilter === sub.value ? 'btn-primary' : 'btn-outline'"
            @click="activeSubFilter = sub.value"
          >
            {{ sub.label }}
          </button>
        </div>

        <!-- Search Input -->
        <div style="max-width: 460px; margin: 0 auto 2rem auto; position: relative;">
          <input
            v-model="searchQuery"
            type="text"
            class="form-input"
            placeholder="🔍 Search services (e.g. Sofa, Detailing, Foam, Wax)..."
            style="width: 100%; border-radius: 9999px; padding: 0.65rem 1.25rem;"
          />
        </div>
      </div>
    </section>

    <!-- One-Time Services -->
    <section class="section" id="services" style="padding-top: 0;">
      <div class="container">
        <div class="flex justify-between items-center" style="margin-bottom: 1.5rem; border-bottom: 1px solid var(--border-color); padding-bottom: 0.75rem;">
          <h3 style="margin: 0; display: flex; align-items: center; gap: 0.5rem;">
            <span>⚡</span>
            <span>One-Time Services</span>
            <span class="text-muted" style="font-size: 0.85rem; font-weight: normal;">({{ filteredServices.length }})</span>
          </h3>
        </div>

        <div v-if="loading" class="text-center text-muted" style="padding: 3rem;">Loading services...</div>
        
        <div v-else class="grid grid-3 gap-3">
          <div
            v-for="pkg in paginatedServices"
            :key="pkg.id"
            class="glass-card"
            style="display: flex; flex-direction: column; justify-content: space-between; padding: 1.25rem;"
          >
            <div>
              <div class="flex justify-between items-center" style="margin-bottom: 0.5rem; flex-wrap: wrap; gap: 0.35rem;">
                <!-- Category/Vehicle Badge -->
                <span v-if="isHomeCleaning(pkg)" class="badge badge-emerald" style="display: inline-flex; align-items: center; gap: 3px;">
                  🏠 {{ formatServiceType(pkg) }}
                </span>
                <span v-else class="badge badge-cyan">
                  🚗 {{ formatServiceType(pkg) }}
                </span>

                <span v-if="isOutletService(pkg)" class="badge badge-amber">🏪 Outlet</span>
                <span v-else class="badge badge-violet">One-Time</span>
                <span v-if="pkg.custom_badge && pkg.custom_badge.toLowerCase() !== 'outlet'" class="badge" style="background: var(--accent-rose); color: white;">{{ pkg.custom_badge }}</span>

                <!-- Wishlist Heart Button -->
                <button
                  type="button"
                  @click.stop="toggleWishlist(pkg)"
                  style="background: none; border: none; cursor: pointer; font-size: 1.2rem; margin-left: auto; padding: 2px 4px; transition: transform 0.2s;"
                  :title="isWishlisted(pkg.id) ? 'Remove from wishlist' : 'Add to wishlist'"
                >
                  {{ isWishlisted(pkg.id) ? '❤️' : '🤍' }}
                </button>
              </div>

              <h4 style="margin-bottom: 0.4rem;">{{ pkg.name }}</h4>

              <!-- Features Points List (Matching Mobile App - Open by Default) -->
              <div v-if="getFeatures(pkg.description).length > 0" class="features-box">
                <div
                  v-for="(item, idx) in getFeatures(pkg.description)"
                  :key="idx"
                  class="feature-item-row"
                >
                  <svg class="feature-check-icon" width="14" height="14" viewBox="0 0 20 20" fill="#10B981">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                  </svg>
                  <span class="feature-item-text">{{ item }}</span>
                </div>
              </div>
              <p v-else-if="pkg.description" class="text-muted" style="font-size: 0.85rem; line-height: 1.5; margin-bottom: 0.35rem;">
                {{ pkg.description }}
              </p>
            </div>

            <div style="margin-top: 0.35rem;">
              <div class="flex justify-between items-center" style="border-top: 1px solid var(--border-color); padding-top: 0.5rem;">
                <div>
                  <span style="font-size: 1.45rem; font-weight: 700; color: var(--accent-cyan);">₹{{ pkg.price }}</span>
                </div>
                <button type="button" @click="bookService(pkg)" class="btn btn-primary btn-sm" style="font-weight: 600;">
                  Book Now →
                </button>
              </div>
              <div v-if="pkg.max_bookings > 1" class="text-muted" style="font-size: 0.75rem; margin-top: 0.25rem;">
                Includes {{ pkg.max_bookings }} {{ isHomeCleaning(pkg) ? 'services' : 'washes' }}
              </div>
            </div>
          </div>
        </div>

        <!-- Pagination for One-Time Services -->
        <div v-if="totalPages > 1" class="flex justify-between items-center pagination-container" style="margin-top: 1.75rem; padding: 1rem 0; border-top: 1px solid var(--border-color); flex-wrap: wrap; gap: 1rem;">
          <div class="text-muted" style="font-size: 0.85rem;">
            Showing {{ (currentPage - 1) * perPage + 1 }} to {{ Math.min(currentPage * perPage, filteredServices.length) }} of {{ filteredServices.length }} services
          </div>

          <div class="flex gap-1 items-center" style="flex-wrap: wrap;">
            <button
              type="button"
              class="btn btn-sm btn-outline"
              :disabled="currentPage === 1"
              @click="goToPage(currentPage - 1)"
              style="padding: 0.35rem 0.75rem;"
            >
              ← Prev
            </button>

            <template v-for="page in totalPages" :key="page">
              <button
                v-if="page === 1 || page === totalPages || (page >= currentPage - 1 && page <= currentPage + 1)"
                type="button"
                class="btn btn-sm"
                :class="currentPage === page ? 'btn-primary' : 'btn-outline'"
                @click="goToPage(page)"
                style="min-width: 34px; padding: 0.35rem 0.6rem; font-weight: 600;"
              >
                {{ page }}
              </button>
              <span
                v-else-if="page === currentPage - 2 || page === currentPage + 2"
                class="text-muted"
                style="padding: 0 0.25rem;"
              >
                ...
              </span>
            </template>

            <button
              type="button"
              class="btn btn-sm btn-outline"
              :disabled="currentPage === totalPages"
              @click="goToPage(currentPage + 1)"
              style="padding: 0.35rem 0.75rem;"
            >
              Next →
            </button>
          </div>
        </div>

        <div v-if="!loading && filteredServices.length === 0" class="empty-state" style="padding: 2.5rem 0;">
          <div class="empty-icon">📦</div>
          <p>No services found for this selection.</p>
        </div>
      </div>
    </section>

    <!-- Subscription Plans Section -->
    <section v-if="activeCategory !== 'outlet' || filteredMonthlyPackages.length > 0" class="section" id="monthly-packages" style="padding-top: 1.5rem; padding-bottom: 3rem;">
      <div class="container">
        <div class="flex justify-between items-center" style="margin-bottom: 1.5rem; border-bottom: 1px solid var(--border-color); padding-bottom: 0.75rem;">
          <h3 style="margin: 0; display: flex; align-items: center; gap: 0.5rem;">
            <span>🗓️</span>
            <span>Subscription Packages</span>
            <span class="text-muted" style="font-size: 0.85rem; font-weight: normal;">({{ filteredMonthlyPackages.length }})</span>
          </h3>
        </div>

        <div v-if="loading" class="text-center text-muted" style="padding: 3rem;">Loading packages...</div>

        <div v-else class="grid grid-3 gap-3">
          <div
            v-for="pkg in filteredMonthlyPackages"
            :key="pkg.id"
            class="glass-card"
            style="border: 1px solid rgba(139, 92, 246, 0.25); display: flex; flex-direction: column; justify-content: space-between; padding: 1.25rem;"
          >
            <div>
              <div class="flex justify-between items-center" style="margin-bottom: 0.5rem; flex-wrap: wrap; gap: 0.35rem;">
                <!-- Category/Vehicle Badge -->
                <span v-if="isHomeCleaning(pkg)" class="badge badge-emerald" style="display: inline-flex; align-items: center; gap: 3px;">
                  🏠 {{ formatServiceType(pkg) }}
                </span>
                <span v-else class="badge badge-cyan">
                  🚗 {{ formatServiceType(pkg) }}
                </span>

                <span class="badge badge-emerald">Subscription Pass</span>
                <span v-if="pkg.custom_badge" class="badge" style="background: var(--accent-rose); color: white;">{{ pkg.custom_badge }}</span>

                <!-- Wishlist Heart Button -->
                <button
                  type="button"
                  @click.stop="toggleWishlist(pkg)"
                  style="background: none; border: none; cursor: pointer; font-size: 1.2rem; margin-left: auto; padding: 2px 4px; transition: transform 0.2s;"
                  :title="isWishlisted(pkg.id) ? 'Remove from wishlist' : 'Add to wishlist'"
                >
                  {{ isWishlisted(pkg.id) ? '❤️' : '🤍' }}
                </button>
              </div>

              <h4 style="margin-bottom: 0.4rem;">{{ pkg.name }}</h4>

              <!-- Features Points List (Matching Mobile App - Open by Default) -->
              <div v-if="getFeatures(pkg.description).length > 0" class="features-box">
                <div
                  v-for="(item, idx) in getFeatures(pkg.description)"
                  :key="idx"
                  class="feature-item-row"
                >
                  <svg class="feature-check-icon" width="14" height="14" viewBox="0 0 20 20" fill="#10B981">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                  </svg>
                  <span class="feature-item-text">{{ item }}</span>
                </div>
              </div>
              <p v-else-if="pkg.description" class="text-muted" style="font-size: 0.85rem; line-height: 1.5; margin-bottom: 0.35rem;">
                {{ pkg.description }}
              </p>
            </div>

            <div style="margin-top: 0.35rem;">
              <div class="flex justify-between items-center" style="border-top: 1px solid var(--border-color); padding-top: 0.5rem;">
                <div>
                  <span style="font-size: 1.45rem; font-weight: 700; color: var(--accent-cyan);">₹{{ pkg.price }}</span>
                  <span class="text-muted" style="font-size: 0.8rem;"> / mo</span>
                </div>
                <button type="button" @click="subscribePlan(pkg)" class="btn btn-primary btn-sm" style="font-weight: 600;">
                  Subscribe →
                </button>
              </div>
              <div v-if="pkg.max_bookings > 1" class="text-muted" style="font-size: 0.75rem; margin-top: 0.25rem;">
                Includes {{ pkg.max_bookings }} {{ isHomeCleaning(pkg) ? 'services' : 'washes' }} per month
              </div>
            </div>
          </div>
        </div>

        <div v-if="!loading && filteredMonthlyPackages.length === 0" class="empty-state" style="padding: 2.5rem 0;">
          <div class="empty-icon">📦</div>
          <p>No subscription packages found for this selection.</p>
        </div>
      </div>
    </section>
  </div>
</template>

<script>
import axios from 'axios';
import Swal from 'sweetalert2';

export default {
  name: 'ServicesView',
  data() {
    return {
      packages: [],
      categories: [],
      serviceTypes: [],
      wishlistIds: [],
      loading: true,
      activeCategory: 'all', // 'all', 'carwash', 'home_cleaning', 'outlet'
      activeSubFilter: 'all',
      searchQuery: '',
      currentPage: 1,
      perPage: 6,
    };
  },
  watch: {
    activeCategory() {
      this.currentPage = 1;
    },
    activeSubFilter() {
      this.currentPage = 1;
    },
    searchQuery() {
      this.currentPage = 1;
    },
    currentSubFilters(newFilters) {
      if (this.activeSubFilter !== 'all') {
        const exists = newFilters.some(f => (f.value || '').toLowerCase() === this.activeSubFilter.toLowerCase());
        if (!exists) {
          this.activeSubFilter = 'all';
        }
      }
    },
  },
  computed: {
    // All active one-time main services (excluding addons and subscription passes)
    oneTimeServices() {
      return this.packages.filter(
        p =>
          !p.is_addon &&
          !p.is_subscription &&
          (Number(p.frequency_days || 0) < 30 || Number(p.max_bookings || 1) <= 1)
      );
    },

    // Dynamic home cleaning service type sub-filters (only types having one-time services)
    homeSubFilters() {
      const homePkgs = this.oneTimeServices.filter(p => this.isHomeCleaning(p));
      return this.buildSubFilters(homePkgs, 'All Types', code => this.formatHomeType(code));
    },

    // Dynamic carwash / vehicle service type sub-filters (only types having one-time services)
    carwashSubFilters() {
      const carPkgs = this.oneTimeServices.filter(p => !this.isHomeCleaning(p) && !this.isOutletService(p));
      return this.buildSubFilters(carPkgs, 'All Vehicles', code => this.formatVehicleType(code));
    },

    // Dynamic outlet service type sub-filters (only types having one-time outlet services)
    outletSubFilters() {
      const outletPkgs = this.oneTimeServices.filter(p => this.isOutletService(p));
      return this.buildSubFilters(outletPkgs, 'All Vehicles', code => this.formatVehicleType(code));
    },

    currentSubFilters() {
      if (this.activeCategory === 'home_cleaning') {
        return this.homeSubFilters;
      }
      if (this.activeCategory === 'outlet') {
        return this.outletSubFilters;
      }
      if (this.activeCategory === 'carwash') {
        return this.carwashSubFilters;
      }
      const seen = new Set();
      const combined = [{ label: 'All Vehicles', value: 'all' }];
      [...this.carwashSubFilters, ...this.outletSubFilters, ...this.homeSubFilters].forEach(item => {
        if (item.value !== 'all' && !seen.has(item.value.toLowerCase())) {
          seen.add(item.value.toLowerCase());
          combined.push(item);
        }
      });
      return combined;
    },

    counts() {
      const main = this.oneTimeServices;
      return {
        all: main.length,
        carwash: main.filter(p => !this.isHomeCleaning(p) && !this.isOutletService(p)).length,
        home_cleaning: main.filter(p => this.isHomeCleaning(p)).length,
        outlet: main.filter(p => this.isOutletService(p)).length,
      };
    },

    filteredServices() {
      return this.filterList(this.oneTimeServices);
    },

    totalPages() {
      return Math.ceil(this.filteredServices.length / this.perPage) || 1;
    },

    paginatedServices() {
      const start = (this.currentPage - 1) * this.perPage;
      return this.filteredServices.slice(start, start + this.perPage);
    },

    filteredMonthlyPackages() {
      const monthly = this.packages.filter(
        p =>
          !p.is_addon &&
          (p.is_subscription ||
            Number(p.frequency_days || 0) >= 30 ||
            Number(p.max_bookings || 1) > 1)
      );
      return this.filterList(monthly);
    },
  },
  methods: {
    buildSubFilters(pkgs, allLabel, fallbackFormatter) {
      const list = [{ label: allLabel, value: 'all' }];
      const addedCodes = new Set();

      if (Array.isArray(this.serviceTypes)) {
        this.serviceTypes.forEach(st => {
          if (st.status === 'active' || !st.status) {
            const code = (st.code || '').toLowerCase();
            if (code && code !== 'all') {
              const count = pkgs.filter(p => (p.vehicle_type || '').toLowerCase() === code).length;
              if (count > 0 && !addedCodes.has(code)) {
                addedCodes.add(code);
                list.push({
                  label: st.name,
                  value: st.code,
                  count,
                });
              }
            }
          }
        });
      }

      pkgs.forEach(p => {
        const code = (p.vehicle_type || '').toLowerCase();
        if (code && code !== 'all' && code !== 'home' && !addedCodes.has(code)) {
          addedCodes.add(code);
          const count = pkgs.filter(pkg => (pkg.vehicle_type || '').toLowerCase() === code).length;
          if (count > 0) {
            list.push({
              label: fallbackFormatter(code),
              value: code,
              count,
            });
          }
        }
      });

      return list;
    },

    isOutletService(pkg) {
      if (!pkg) return false;
      const cName = (pkg.category?.name || pkg.category_name || '').trim().toLowerCase();
      if (cName === 'outlet' || cName.includes('outlet')) return true;
      const outletCategory = Array.isArray(this.categories)
        ? this.categories.find(c => (c.name || '').trim().toLowerCase() === 'outlet')
        : null;
      return !!(outletCategory && Number(pkg.category_id) === Number(outletCategory.id));
    },

    isHomeCleaning(pkg) {
      if (!pkg) return false;
      if (this.isOutletService(pkg)) return false;
      const cName = (pkg.category?.name || pkg.category_name || '').toLowerCase();
      if (cName.includes('car') || cName.includes('wash')) return false;
      if (cName.includes('home')) return true;
      const vt = (pkg.vehicle_type || '').toLowerCase();
      const name = (pkg.name || '').toLowerCase();
      return (
        vt.includes('sofa') ||
        vt === 'home' ||
        name.includes('sofa') ||
        name.includes('home clean')
      );
    },

    formatServiceType(pkg) {
      if (!pkg) return '';
      if (this.isHomeCleaning(pkg)) {
        if (pkg.vehicle_type && pkg.vehicle_type !== 'all' && pkg.vehicle_type !== 'home') {
          return this.formatHomeType(pkg.vehicle_type);
        }
        return pkg.category?.name || 'Home Cleaning';
      }
      const code = (pkg.vehicle_type || '').toLowerCase();
      const matched = Array.isArray(this.serviceTypes)
        ? this.serviceTypes.find(st => (st.code || '').toLowerCase() === code)
        : null;
      return matched ? matched.name : this.formatVehicleType(pkg.vehicle_type || 'Vehicle');
    },

    formatVehicleType(vt) {
      if (!vt) return '';
      return vt.replace(/[_-]+/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
    },

    formatHomeType(vt) {
      if (!vt) return '';
      return vt.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
    },

    setCategory(cat) {
      if (cat === 'home_cleaning') {
        Swal.fire({
          title: 'Coming Soon',
          text: 'Home Cleaning service is coming soon!',
          icon: 'info',
          confirmButtonColor: '#0099ff'
        });
        return;
      }
      this.activeCategory = cat;
      this.activeSubFilter = 'all';
    },

    filterList(list) {
      return list.filter(p => {
        // Category check
        const isHome = this.isHomeCleaning(p);
        const isOutlet = this.isOutletService(p);
        if (this.activeCategory === 'carwash' && (isHome || isOutlet)) return false;
        if (this.activeCategory === 'home_cleaning' && !isHome) return false;
        if (this.activeCategory === 'outlet' && !isOutlet) return false;

        // Sub-filter check
        if (this.activeSubFilter !== 'all') {
          const target = (this.activeSubFilter || '').toLowerCase();
          const pvt = (p.vehicle_type || '').toLowerCase();
          if (pvt !== target && pvt !== 'all') {
            return false;
          }
        }

        // Search Query check
        if (this.searchQuery && this.searchQuery.trim()) {
          const q = this.searchQuery.trim().toLowerCase();
          const nameMatch = (p.name || '').toLowerCase().includes(q);
          const descMatch = (p.description || '').toLowerCase().includes(q);
          const typeMatch = (p.vehicle_type || '').toLowerCase().includes(q);
          const catMatch = (p.category?.name || '').toLowerCase().includes(q);
          if (!nameMatch && !descMatch && !typeMatch && !catMatch) {
            return false;
          }
        }

        return true;
      });
    },

    isWishlisted(pkgId) {
      return this.wishlistIds.includes(pkgId);
    },

    async toggleWishlist(pkg) {
      const token = localStorage.getItem('auth_token');
      if (!token) {
        this.$router.push('/login');
        return;
      }

      if (this.isWishlisted(pkg.id)) {
        this.wishlistIds = this.wishlistIds.filter(id => id !== pkg.id);
        try {
          await axios.delete(`/api/customer/wishlist/${pkg.id}`);
        } catch (e) {
          this.wishlistIds.push(pkg.id);
        }
      } else {
        this.wishlistIds.push(pkg.id);
        try {
          await axios.post('/api/customer/wishlist', { package_id: pkg.id });
        } catch (e) {
          this.wishlistIds = this.wishlistIds.filter(id => id !== pkg.id);
          if (e.response && e.response.status === 401) {
            this.$router.push('/login');
          }
        }
      }
    },

    escapeHtml(str) {
      return String(str || '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
    },

    showOutletCallModal(pkg) {
      const safeName = this.escapeHtml(pkg?.name || 'Outlet Service');
      const priceText = pkg?.price !== undefined && pkg?.price !== null ? `₹${pkg.price}` : '';
      Swal.fire({
        title: 'Book Outlet Service',
        html: `
          <div style="text-align: center; font-size: 0.95rem; line-height: 1.6;">
            <p style="margin-bottom: 0.85rem;">
              For <strong>${safeName}</strong>${priceText ? ` (<strong>${priceText}</strong>)` : ''}, please call us to book your outlet slot:
            </p>
            <a href="tel:+919910226873" style="display: inline-block; padding: 0.65rem 1.25rem; border-radius: 9999px; background: rgba(14, 165, 233, 0.12); border: 1px solid rgba(14, 165, 233, 0.35); color: #0ea5e9; font-weight: 800; font-size: 1.15rem; text-decoration: none;">
              📞 +91 99102 26873
            </a>
          </div>
        `,
        icon: 'info',
        showCancelButton: true,
        confirmButtonColor: '#0099ff',
        cancelButtonColor: '#6b7280',
        confirmButtonText: '📞 Call +91 99102 26873',
        cancelButtonText: 'Close',
      }).then((result) => {
        if (result.isConfirmed) {
          window.location.href = 'tel:+919910226873';
        }
      });
    },

    bookService(pkg) {
      if (this.isOutletService(pkg)) {
        this.showOutletCallModal(pkg);
        return;
      }
      const isHome = this.isHomeCleaning(pkg);
      if (isHome) {
        Swal.fire({
          title: 'Coming Soon',
          text: 'Home Cleaning service is coming soon!',
          icon: 'info',
          confirmButtonColor: '#0099ff'
        });
        return;
      }
      const catParam = isHome ? 'home_cleaning' : 'carwash';
      const token = localStorage.getItem('auth_token');

      if (token) {
        this.$router.push({
          path: '/customer/bookings',
          query: {
            package_id: pkg.id,
            category: catParam,
            book: 'true',
          },
        });
      } else {
        const redirectUrl = `/customer/bookings?package_id=${pkg.id}&category=${catParam}&book=true`;
        this.$router.push({
          path: '/login',
          query: { redirect: redirectUrl },
        });
      }
    },

    subscribePlan(pkg) {
      if (this.isOutletService(pkg)) {
        this.showOutletCallModal(pkg);
        return;
      }
      const isHome = this.isHomeCleaning(pkg);
      if (isHome) {
        Swal.fire({
          title: 'Coming Soon',
          text: 'Home Cleaning service is coming soon!',
          icon: 'info',
          confirmButtonColor: '#0099ff'
        });
        return;
      }
      const token = localStorage.getItem('auth_token');
      if (token) {
        this.$router.push({
          path: '/customer/subscriptions',
          query: {
            package_id: pkg.id,
          },
        });
      } else {
        const redirectUrl = `/customer/subscriptions?package_id=${pkg.id}`;
        this.$router.push({
          path: '/login',
          query: { redirect: redirectUrl },
        });
      }
    },

    getFeatures(desc) {
      if (!desc) return [];
      let lines = desc.split(/\r?\n|•/);
      if (lines.length <= 1 && desc.includes(',')) {
        lines = desc.split(',');
      }
      return lines
        .map(l => l.trim().replace(/^[-*•]\s*/, ''))
        .filter(l => l.length > 0);
    },

    goToPage(page) {
      if (page < 1 || page > this.totalPages) return;
      this.currentPage = page;
      this.$nextTick(() => {
        const el = document.getElementById('services');
        if (el) {
          el.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
      });
    },
  },

  async mounted() {
    // Read route query parameters
    if (this.$route.query.category) {
      const cat = String(this.$route.query.category).toLowerCase();
      if (cat.includes('home')) {
        Swal.fire({
          title: 'Coming Soon',
          text: 'Home Cleaning service is coming soon!',
          icon: 'info',
          confirmButtonColor: '#0099ff'
        });
        this.activeCategory = 'all';
      } else if (cat.includes('outlet')) {
        this.activeCategory = 'outlet';
      } else if (cat.includes('car')) {
        this.activeCategory = 'carwash';
      }
    }
    if (this.$route.query.search) {
      this.searchQuery = String(this.$route.query.search);
    }

    try {
      const [pkRes, catRes, stRes] = await Promise.allSettled([
        axios.get('/api/packages'),
        axios.get('/api/categories'),
        axios.get('/api/service-types'),
      ]);

      if (pkRes.status === 'fulfilled') {
        this.packages = pkRes.value.data || [];
      }
      if (catRes.status === 'fulfilled') {
        this.categories = catRes.value.data || [];
      }
      if (stRes.status === 'fulfilled') {
        this.serviceTypes = stRes.value.data || [];
      }
    } catch (e) {
      console.error('Error fetching services:', e);
    }

    try {
      const { data: wish } = await axios.get('/api/customer/wishlist');
      if (Array.isArray(wish)) {
        this.wishlistIds = wish.map(w => w.package_id || w.package?.id).filter(Boolean);
      }
    } catch (_) {}

    this.loading = false;
  },
};
</script>

<style scoped>
.features-box {
  background: rgba(255, 255, 255, 0.03);
  border: 1px solid rgba(255, 255, 255, 0.08);
  border-radius: 12px;
  padding: 8px 10px;
  margin-bottom: 0.35rem;
  transition: all 0.2s ease;
}

:global([data-theme="light"]) .features-box {
  background: #f8fafc;
  border-color: #f1f5f9;
}

.feature-item-row {
  display: flex;
  align-items: flex-start;
  gap: 7px;
  margin-bottom: 3px;
}

.feature-item-row:last-child {
  margin-bottom: 0;
}

.feature-check-icon {
  flex-shrink: 0;
  margin-top: 3px;
}

.feature-item-text {
  flex: 1;
  font-size: 0.82rem;
  line-height: 1.4;
  color: var(--text-secondary);
}

:global([data-theme="light"]) .feature-item-text {
  color: #334155;
}

.pagination-container .btn {
  transition: all 0.2s ease;
}
</style>
