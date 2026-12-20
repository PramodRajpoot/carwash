<template>
  <div>
    <div class="flex justify-between items-center" style="margin-bottom: 2rem; flex-wrap: wrap; gap: 1rem;">
      <div>
        <h3>Platform Financial Performance</h3>
        <p class="text-muted" style="font-size: 0.85rem;">Global gross volume, online/offline received amounts, order numbers, and franchisee center royalty collections analysis.</p>
      </div>

      <!-- Filters Form -->
      <div class="flex gap-2 items-end" style="flex-wrap: wrap;">
        <div class="form-group" style="margin-bottom:0; width: 180px;">
          <label style="margin-bottom:0.25rem;">Franchisee Center</label>
          <select v-model="filter.franchisee_id" class="form-select" @change="onFilterChange">
            <option value="">-- All Centers --</option>
            <option v-for="c in centers" :key="c.id" :value="c.id">{{ c.center_name }}</option>
          </select>
        </div>
        <div class="form-group" style="margin-bottom:0; width: 170px;">
          <label style="margin-bottom:0.25rem;">Payment Mode</label>
          <select v-model="filter.payment_mode" class="form-select" @change="onFilterChange">
            <option value="">-- All Payments --</option>
            <option value="online">Online Received</option>
            <option value="offline">Offline Received</option>
          </select>
        </div>
        <div class="form-group" style="margin-bottom:0; width: 140px;">
          <label style="margin-bottom:0.25rem;">Start Date</label>
          <input v-model="filter.start_date" type="date" class="form-input" @change="onFilterChange" />
        </div>
        <div class="form-group" style="margin-bottom:0; width: 140px;">
          <label style="margin-bottom:0.25rem;">End Date</label>
          <input v-model="filter.end_date" type="date" class="form-input" @change="onFilterChange" />
        </div>
      </div>
    </div>

    <div v-if="loading" class="text-center text-muted" style="padding: 3rem;">
      Calculating aggregate sheets...
    </div>

    <div v-else>
      <!-- Main Metrics -->
      <div class="grid grid-3 gap-3" style="margin-bottom: 1.25rem;">
        <div class="stat-card">
          <div class="stat-icon" style="background: rgba(16, 185, 129, 0.15); color: var(--accent-emerald);">📈</div>
          <div class="stat-value">₹{{ formatMoney(report.total_revenue) }}</div>
          <div class="stat-label">{{ revenueLabel }}</div>
        </div>
        <div class="stat-card">
          <div class="stat-icon" style="background: rgba(6, 182, 212, 0.15); color: var(--accent-cyan);">📋</div>
          <div class="stat-value">{{ report.total_bookings || 0 }}</div>
          <div class="stat-label">Completed Washes</div>
        </div>
        <div class="stat-card" style="border-top: 3px solid var(--accent-emerald);">
          <div class="stat-icon" style="background: rgba(139, 92, 246, 0.15); color: var(--accent-violet);">💎</div>
          <div class="stat-value" style="color: var(--accent-emerald);">
            ₹{{ Math.round(report.total_royalty_earnings || 0) }}
          </div>
          <div class="stat-label">Royalty Accrued Collection</div>
        </div>
      </div>

      <!-- Online vs Offline Received Summary -->
      <div class="grid grid-2 gap-3" style="margin-bottom: 2rem;">
        <div v-if="filter.payment_mode !== 'offline'" class="stat-card" style="border-top: 3px solid var(--accent-cyan);">
          <div class="stat-icon" style="background: rgba(6, 182, 212, 0.15); color: var(--accent-cyan);">💳</div>
          <div class="stat-value" style="color: var(--accent-cyan);">₹{{ formatMoney(report.online_received) }}</div>
          <div class="stat-label">Online Amount Received</div>
        </div>
        <div v-if="filter.payment_mode !== 'online'" class="stat-card" style="border-top: 3px solid var(--accent-amber);">
          <div class="stat-icon" style="background: rgba(245, 158, 11, 0.15); color: var(--accent-amber);">💵</div>
          <div class="stat-value" style="color: var(--accent-amber);">₹{{ formatMoney(report.offline_received) }}</div>
          <div class="stat-label">Offline Amount Received</div>
        </div>
      </div>

      <!-- Center breakdowns table -->
      <div class="glass-card">
        <h4 style="margin-bottom: 1rem;">Franchisee Performance Sheets</h4>
        <div v-if="report.franchisee_breakdown && report.franchisee_breakdown.length" class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Center Hub</th>
                <th>Location City</th>
                <th>Washes Handled</th>
                <th>Online Received</th>
                <th>Offline Received</th>
                <th>Gross Turnover</th>
                <th>Royalty Amount</th>
                <th>Accrued Royalties</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="fb in paginatedBreakdown" :key="fb.franchisee_id ?? 'system'">
                <td style="font-weight: 600; color: var(--text-primary);">
                  {{ fb.franchisee?.center_name || 'System Hub' }}
                </td>
                <td>{{ fb.franchisee?.city || '-' }}</td>
                <td>{{ fb.count }} washes completed</td>
                <td style="font-weight: 600; color: var(--accent-cyan);">₹{{ formatMoney(fb.online_received) }}</td>
                <td style="font-weight: 600; color: var(--accent-amber);">₹{{ formatMoney(fb.offline_received) }}</td>
                <td style="font-weight:600; color: var(--text-primary);">₹{{ formatMoney(fb.revenue) }}</td>
                <td>₹{{ (fb.franchisee?.royalty_percentage || 0).toLocaleString() }}</td>
                <td style="font-weight: 700; color: var(--accent-emerald);">₹{{ Math.round(fb.royalty) }}</td>
              </tr>
            </tbody>
          </table>
          <div v-if="report.franchisee_breakdown && report.franchisee_breakdown.length > 0" class="flex justify-between items-center" style="margin-top: 1rem; padding: 0.5rem; flex-wrap: wrap; gap: 1rem;">
            <div style="display: flex; align-items: center; gap: 0.5rem;">
              <label style="font-size: 0.85rem; color: var(--text-muted);">Rows per page:</label>
              <select v-model="itemsPerPage" class="form-select" style="width: 80px; padding: 0.25rem 2rem 0.25rem 0.5rem; font-size: 0.85rem;" @change="currentPage = 1">
                <option :value="10">10</option>
                <option :value="20">20</option>
                <option :value="50">50</option>
                <option :value="75">75</option>
                <option :value="100">100</option>
                <option :value="200">200</option>
              </select>
              <span class="text-muted" style="font-size: 0.85rem; margin-left: 0.5rem;">
                Showing {{ (currentPage - 1) * itemsPerPage + 1 }} to {{ Math.min(currentPage * itemsPerPage, report.franchisee_breakdown.length) }} of {{ report.franchisee_breakdown.length }}
              </span>
            </div>
            <div class="flex gap-1" v-if="totalPages > 1">
              <button class="btn btn-sm btn-outline" :disabled="currentPage === 1" @click="currentPage--">Prev</button>
              <button class="btn btn-sm btn-outline" :disabled="currentPage === totalPages" @click="currentPage++">Next</button>
            </div>
          </div>
        </div>
        <div v-else class="text-muted" style="padding: 1.5rem 0; text-align: center;">
          No center transaction metrics match the active filter criteria.
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import axios from 'axios';
export default {
  name: 'AdminReports',
  data() {
    return {
      report: {},
      centers: [],
      loading: true,
      filter: {
        franchisee_id: '',
        payment_mode: '',
        start_date: new Date(new Date().getFullYear(), new Date().getMonth(), 1).toISOString().substr(0, 10),
        end_date: new Date().toISOString().substr(0, 10)
      },
      currentPage: 1,
      itemsPerPage: 10
    };
  },
  computed: {
    revenueLabel() {
      if (this.filter.payment_mode === 'online') return 'Online Revenue Received';
      if (this.filter.payment_mode === 'offline') return 'Offline Revenue Received';
      return 'Platform Gross Revenue';
    },
    paginatedBreakdown() {
      if (!this.report.franchisee_breakdown) return [];
      const start = (this.currentPage - 1) * this.itemsPerPage;
      return this.report.franchisee_breakdown.slice(start, start + this.itemsPerPage);
    },
    totalPages() {
      if (!this.report.franchisee_breakdown) return 1;
      return Math.ceil(this.report.franchisee_breakdown.length / this.itemsPerPage) || 1;
    }
  },
  methods: {
    formatMoney(value) {
      const num = Number(value || 0);
      return num.toLocaleString('en-IN', { maximumFractionDigits: 2 });
    },
    onFilterChange() {
      this.currentPage = 1;
      this.loadReport();
    },
    async loadReport() {
      this.loading = true;
      try {
        const { data } = await axios.get('/api/admin/reports', { params: this.filter });
        this.report = data;
      } catch (e) {
        console.error(e);
      }
      this.loading = false;
    },
    async loadCenters() {
      try {
        const { data } = await axios.get('/api/centers');
        this.centers = data;
      } catch (e) {
        console.error(e);
      }
    }
  },
  async mounted() {
    await this.loadCenters();
    this.loadReport();
  }
};
</script>
