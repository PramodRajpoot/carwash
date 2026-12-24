<template>
  <div>
    <div style="margin-bottom: 1.5rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
      <div>
        <h3>Outlet Partners Dashboard</h3>
        <p class="text-muted" style="font-size: 0.85rem;">
          Monitor your outlet performance, bookings, billing, staff, inventory, and expenses.
          <span v-if="stats.center" class="badge badge-cyan" style="margin-left: 0.5rem;">
            🏪 {{ stats.center.center_name }} ({{ stats.center.city }})
          </span>
        </p>
      </div>
      <div class="flex gap-2">
        <router-link to="/outlet-panel/bookings" class="btn btn-primary btn-sm">+ Booking Management</router-link>
        <router-link to="/outlet-panel/reports" class="btn btn-outline btn-sm">📈 View Reports</router-link>
      </div>
    </div>

    <div v-if="loading" class="text-center text-muted" style="padding: 3rem;">
      Loading outlet dashboard...
    </div>

    <div v-else>
      <!-- Primary KPIs -->
      <div class="grid grid-4 gap-3" style="margin-bottom: 1.25rem;">
        <div class="stat-card">
          <div class="stat-icon" style="background: rgba(6, 182, 212, 0.15); color: var(--accent-cyan);">📅</div>
          <div class="stat-value">{{ stats.today_bookings || 0 }}</div>
          <div class="stat-label">Today's Bookings</div>
        </div>
        <div class="stat-card">
          <div class="stat-icon" style="background: rgba(245, 158, 11, 0.15); color: var(--accent-amber);">🧼</div>
          <div class="stat-value">{{ stats.active_bookings || 0 }}</div>
          <div class="stat-label">Active Washes</div>
        </div>
        <div class="stat-card">
          <div class="stat-icon" style="background: rgba(16, 185, 129, 0.15); color: var(--accent-emerald);">✅</div>
          <div class="stat-value">{{ stats.completed_bookings || 0 }}</div>
          <div class="stat-label">Completed Washes</div>
        </div>
        <div class="stat-card" style="border-top: 3px solid var(--accent-emerald);">
          <div class="stat-icon" style="background: rgba(16, 185, 129, 0.15); color: var(--accent-emerald);">📈</div>
          <div class="stat-value">₹{{ formatMoney(stats.total_revenue) }}</div>
          <div class="stat-label">Completed Revenue</div>
        </div>
      </div>

      <!-- Secondary KPIs -->
      <div class="grid grid-4 gap-3" style="margin-bottom: 1.75rem;">
        <div class="stat-card">
          <div class="stat-icon" style="background: rgba(6, 182, 212, 0.15); color: var(--accent-cyan);">💳</div>
          <div class="stat-value">₹{{ formatMoney(stats.collected_amount) }}</div>
          <div class="stat-label">Collected Amount</div>
        </div>
        <div class="stat-card">
          <div class="stat-icon" style="background: rgba(245, 158, 11, 0.15); color: var(--accent-amber);">🧾</div>
          <div class="stat-value" style="color: var(--accent-amber);">₹{{ formatMoney(stats.pending_dues) }}</div>
          <div class="stat-label">Pending Billing Dues</div>
        </div>
        <div class="stat-card">
          <div class="stat-icon" style="background: rgba(244, 63, 94, 0.15); color: var(--accent-rose);">💰</div>
          <div class="stat-value">₹{{ formatMoney(stats.total_expenses) }}</div>
          <div class="stat-label">Total Expenses</div>
        </div>
        <div class="stat-card">
          <div class="stat-icon" style="background: rgba(139, 92, 246, 0.15); color: var(--accent-violet);">📦</div>
          <div class="stat-value" :style="{ color: (stats.low_stock_count || 0) > 0 ? 'var(--accent-rose)' : 'var(--text-primary)' }">
            {{ stats.low_stock_count || 0 }}
          </div>
          <div class="stat-label">Low Stock Alerts ({{ stats.total_inventory_items || 0 }} items)</div>
        </div>
      </div>

      <!-- Quick Access Modules -->
      <div class="grid grid-4 gap-3" style="margin-bottom: 1.75rem;">
        <router-link to="/outlet-panel/bookings" class="glass-card" style="text-decoration: none; color: inherit;">
          <div style="font-size: 1.5rem; margin-bottom: 0.4rem;">📋</div>
          <h4 style="margin-bottom: 0.25rem;">Booking Management</h4>
          <p class="text-muted" style="font-size: 0.8rem;">{{ stats.total_bookings || 0 }} total outlet bookings</p>
        </router-link>
        <router-link to="/outlet-panel/customers" class="glass-card" style="text-decoration: none; color: inherit;">
          <div style="font-size: 1.5rem; margin-bottom: 0.4rem;">🤝</div>
          <h4 style="margin-bottom: 0.25rem;">Customer Management</h4>
          <p class="text-muted" style="font-size: 0.8rem;">{{ stats.outlet_customers_count || 0 }} outlet customers</p>
        </router-link>
        <router-link to="/outlet-panel/staff" class="glass-card" style="text-decoration: none; color: inherit;">
          <div style="font-size: 1.5rem; margin-bottom: 0.4rem;">👥</div>
          <h4 style="margin-bottom: 0.25rem;">Staff Management</h4>
          <p class="text-muted" style="font-size: 0.8rem;">{{ stats.active_staff_count || 0 }} active staff members</p>
        </router-link>
        <router-link to="/outlet-panel/billing" class="glass-card" style="text-decoration: none; color: inherit;">
          <div style="font-size: 1.5rem; margin-bottom: 0.4rem;">🧾</div>
          <h4 style="margin-bottom: 0.25rem;">Billing Management</h4>
          <p class="text-muted" style="font-size: 0.8rem;">Collect payments &amp; print invoices</p>
        </router-link>
      </div>

      <!-- Recent Outlet Bookings -->
      <div class="glass-card">
        <div class="flex justify-between items-center" style="margin-bottom: 1rem;">
          <h4>Recent Outlet Bookings</h4>
          <router-link to="/outlet-panel/bookings" class="btn btn-outline btn-sm">Manage All</router-link>
        </div>
        <div v-if="stats.recent_bookings && stats.recent_bookings.length" class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>ID</th>
                <th>Customer</th>
                <th>Vehicle</th>
                <th>Service</th>
                <th>Date &amp; Slot</th>
                <th>Total</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="b in stats.recent_bookings" :key="b.id">
                <td>#{{ b.id }}</td>
                <td>
                  <div style="font-weight: 600;">{{ b.customer?.name }}</div>
                  <div class="text-muted" style="font-size: 0.75rem;">{{ b.customer?.phone }}</div>
                </td>
                <td>{{ b.vehicle?.make_model || '-' }}</td>
                <td>{{ b.package?.name || 'Outlet Wash' }}</td>
                <td>
                  <div>{{ b.booking_date }}</div>
                  <div class="text-muted" style="font-size: 0.75rem;">{{ b.slot_time }}</div>
                </td>
                <td style="font-weight: 600;">₹{{ b.total_price }}</td>
                <td><span class="badge badge-cyan">{{ b.status }}</span></td>
              </tr>
            </tbody>
          </table>
        </div>
        <div v-else class="text-muted" style="padding: 1rem 0;">
          No outlet bookings recorded yet.
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import axios from 'axios';

export default {
  name: 'OutletManagerDashboard',
  data() {
    return {
      stats: {},
      loading: true,
    };
  },
  methods: {
    formatMoney(val) {
      return Number(val || 0).toLocaleString('en-IN', { maximumFractionDigits: 2 });
    },
    async loadDashboard() {
      this.loading = true;
      try {
        const { data } = await axios.get('/api/outlet-manager/dashboard');
        this.stats = data;
      } catch (e) {
        console.error('Failed to load outlet dashboard:', e);
      } finally {
        this.loading = false;
      }
    },
  },
  mounted() {
    this.loadDashboard();
  },
};
</script>
