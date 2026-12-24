<template>
  <div>
    <div class="flex justify-between items-center" style="margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem;">
      <div>
        <h3>Outlet Reports &amp; Custom Analytics</h3>
        <p class="text-muted" style="font-size: 0.85rem;">Analyze outlet revenue, collections, pending dues, expenses, and net profit using custom filters.</p>
      </div>
      <div class="flex gap-2">
        <button class="btn btn-outline btn-sm" @click="applyPreset('today')">Today</button>
        <button class="btn btn-outline btn-sm" @click="applyPreset('week')">This Week</button>
        <button class="btn btn-outline btn-sm" @click="applyPreset('month')">This Month</button>
        <button class="btn btn-outline btn-sm" @click="applyPreset('all')">All Time</button>
        <button class="btn btn-primary btn-sm" @click="exportCsv" :disabled="!report.bookings?.length">⬇ Export CSV</button>
      </div>
    </div>

    <!-- Custom Filter Bar -->
    <div class="glass-card" style="margin-bottom: 1.5rem;">
      <div class="grid grid-3 gap-2" style="margin-bottom: 0.75rem;">
        <div class="form-group" style="margin-bottom: 0;">
          <label>Start Date</label>
          <input v-model="filters.start_date" type="date" class="form-input" @change="loadReport" />
        </div>
        <div class="form-group" style="margin-bottom: 0;">
          <label>End Date</label>
          <input v-model="filters.end_date" type="date" class="form-input" @change="loadReport" />
        </div>
        <div class="form-group" style="margin-bottom: 0;">
          <label>Booking Status</label>
          <select v-model="filters.status" class="form-select" @change="loadReport">
            <option value="">All Statuses</option>
            <option value="pending">Pending</option>
            <option value="assigned">Assigned</option>
            <option value="ongoing">Ongoing</option>
            <option value="completed">Completed</option>
            <option value="cancelled">Cancelled</option>
          </select>
        </div>
      </div>

      <div class="grid grid-3 gap-2">
        <div class="form-group" style="margin-bottom: 0;">
          <label>Payment Status</label>
          <select v-model="filters.payment_status" class="form-select" @change="loadReport">
            <option value="">All Payment Statuses</option>
            <option value="paid">Paid</option>
            <option value="partially_paid">Partially Paid</option>
            <option value="unpaid">Unpaid</option>
          </select>
        </div>
        <div class="form-group" style="margin-bottom: 0;">
          <label>Payment Mode</label>
          <select v-model="filters.payment_mode" class="form-select" @change="loadReport">
            <option value="">All Modes</option>
            <option value="online">Online / UPI / Card</option>
            <option value="offline">Cash / Manual / Offline</option>
          </select>
        </div>
        <div class="form-group" style="margin-bottom: 0;">
          <label>Expense Category</label>
          <select v-model="filters.expense_category" class="form-select" @change="loadReport">
            <option value="">All Expense Categories</option>
            <option value="salary">Salary / Wages</option>
            <option value="chemical">Chemicals</option>
            <option value="maintenance">Maintenance</option>
            <option value="utilities">Utilities</option>
            <option value="rent">Rent</option>
            <option value="inventory">Inventory</option>
            <option value="other">Other</option>
          </select>
        </div>
      </div>
    </div>

    <div v-if="loading" class="text-center text-muted" style="padding: 3rem;">Generating outlet report...</div>

    <div v-else>
      <!-- Summary KPIs -->
      <div class="grid grid-4 gap-3" style="margin-bottom: 1.25rem;">
        <div class="stat-card">
          <div class="stat-icon" style="background: rgba(16, 185, 129, 0.15); color: var(--accent-emerald);">📈</div>
          <div class="stat-value">₹{{ formatMoney(report.total_revenue) }}</div>
          <div class="stat-label">Completed Revenue ({{ report.completed_bookings || 0 }} washes)</div>
        </div>
        <div class="stat-card">
          <div class="stat-icon" style="background: rgba(6, 182, 212, 0.15); color: var(--accent-cyan);">💳</div>
          <div class="stat-value">₹{{ formatMoney(report.collected_amount) }}</div>
          <div class="stat-label">Amount Collected</div>
        </div>
        <div class="stat-card">
          <div class="stat-icon" style="background: rgba(244, 63, 94, 0.15); color: var(--accent-rose);">📉</div>
          <div class="stat-value">₹{{ formatMoney(report.total_expenses) }}</div>
          <div class="stat-label">Filtered Expenses</div>
        </div>
        <div class="stat-card" style="border-top: 3px solid var(--accent-emerald);">
          <div class="stat-icon" style="background: rgba(139, 92, 246, 0.15); color: var(--accent-violet);">💎</div>
          <div class="stat-value" :style="{ color: (report.net_profit || 0) >= 0 ? 'var(--accent-emerald)' : 'var(--accent-rose)' }">
            ₹{{ formatMoney(report.net_profit) }}
          </div>
          <div class="stat-label">Net Cash Profit (Collected - Expenses)</div>
        </div>
      </div>

      <div class="grid grid-3 gap-3" style="margin-bottom: 1.5rem;">
        <div class="stat-card">
          <div class="stat-value" style="color: var(--accent-cyan);">₹{{ formatMoney(report.online_received) }}</div>
          <div class="stat-label">Online / UPI / Card Received</div>
        </div>
        <div class="stat-card">
          <div class="stat-value" style="color: var(--accent-amber);">₹{{ formatMoney(report.offline_received) }}</div>
          <div class="stat-label">Cash / Offline Received</div>
        </div>
        <div class="stat-card">
          <div class="stat-value" style="color: var(--accent-rose);">₹{{ formatMoney(report.pending_dues) }}</div>
          <div class="stat-label">Pending Dues ({{ report.total_bookings || 0 }} bookings)</div>
        </div>
      </div>

      <!-- Breakdowns -->
      <div class="grid grid-2 gap-3" style="margin-bottom: 1.5rem;">
        <div class="glass-card">
          <h4 style="margin-bottom: 0.75rem;">Service Breakdown</h4>
          <div v-if="report.service_breakdown?.length" class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>Service</th>
                  <th>Washes</th>
                  <th>Billed</th>
                  <th>Collected</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="s in report.service_breakdown" :key="s.service_name">
                  <td style="font-weight: 600;">{{ s.service_name }}</td>
                  <td>{{ s.count }}</td>
                  <td>₹{{ formatMoney(s.revenue) }}</td>
                  <td style="color: var(--accent-emerald); font-weight: 600;">₹{{ formatMoney(s.collected) }}</td>
                </tr>
              </tbody>
            </table>
          </div>
          <div v-else class="text-muted">No matching service data.</div>
        </div>

        <div class="glass-card">
          <h4 style="margin-bottom: 0.75rem;">Expense Breakdown</h4>
          <div v-if="report.expense_breakdown?.length" class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>Category</th>
                  <th>Entries</th>
                  <th>Total</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="e in report.expense_breakdown" :key="e.category">
                  <td><span class="badge badge-amber">{{ e.category }}</span></td>
                  <td>{{ e.count }}</td>
                  <td style="font-weight: 600;">₹{{ formatMoney(e.total) }}</td>
                </tr>
              </tbody>
            </table>
          </div>
          <div v-else class="text-muted">No matching expenses.</div>
        </div>
      </div>

      <!-- Filtered Bookings Table -->
      <div class="glass-card">
        <h4 style="margin-bottom: 0.75rem;">Filtered Outlet Bookings ({{ report.bookings?.length || 0 }})</h4>
        <div v-if="report.bookings?.length" class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>ID</th>
                <th>Date</th>
                <th>Customer</th>
                <th>Service</th>
                <th>Total</th>
                <th>Collected</th>
                <th>Payment</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="b in report.bookings" :key="b.id">
                <td>#{{ b.id }}</td>
                <td>{{ b.booking_date }}</td>
                <td>{{ b.customer?.name }}</td>
                <td>{{ b.package?.name || 'Outlet Wash' }}</td>
                <td>₹{{ formatMoney(b.total_price) }}</td>
                <td style="color: var(--accent-emerald); font-weight: 600;">₹{{ formatMoney(b.advance_paid) }}</td>
                <td><span class="badge badge-amber">{{ b.payment_status }}</span></td>
                <td><span class="badge badge-cyan">{{ b.status }}</span></td>
              </tr>
            </tbody>
          </table>
        </div>
        <div v-else class="text-muted">No bookings match the selected filters.</div>
      </div>
    </div>
  </div>
</template>

<script>
import axios from 'axios';

export default {
  name: 'OutletManagerReports',
  data() {
    const now = new Date();
    const firstDay = new Date(now.getFullYear(), now.getMonth(), 1).toISOString().slice(0, 10);
    const today = now.toISOString().slice(0, 10);
    return {
      report: {},
      loading: true,
      filters: {
        start_date: firstDay,
        end_date: today,
        status: '',
        payment_status: '',
        payment_mode: '',
        expense_category: '',
      },
    };
  },
  methods: {
    formatMoney(v) {
      return Number(v || 0).toLocaleString('en-IN', { maximumFractionDigits: 2 });
    },
    applyPreset(preset) {
      const now = new Date();
      const today = now.toISOString().slice(0, 10);
      if (preset === 'today') {
        this.filters.start_date = today;
        this.filters.end_date = today;
      } else if (preset === 'week') {
        const d = new Date(now);
        const day = d.getDay();
        const diff = d.getDate() - day + (day === 0 ? -6 : 1);
        const monday = new Date(d.setDate(diff)).toISOString().slice(0, 10);
        this.filters.start_date = monday;
        this.filters.end_date = today;
      } else if (preset === 'month') {
        this.filters.start_date = new Date(now.getFullYear(), now.getMonth(), 1).toISOString().slice(0, 10);
        this.filters.end_date = today;
      } else {
        this.filters.start_date = '';
        this.filters.end_date = '';
      }
      this.loadReport();
    },
    async loadReport() {
      this.loading = true;
      try {
        const { data } = await axios.get('/api/outlet-manager/reports', { params: this.filters });
        this.report = data;
      } catch (e) {
        console.error(e);
      } finally {
        this.loading = false;
      }
    },
    exportCsv() {
      const rows = [
        ['Order ID', 'Date', 'Customer', 'Phone', 'Service', 'Total Price', 'Collected', 'Due', 'Payment Status', 'Status'],
        ...(this.report.bookings || []).map(b => [
          b.id,
          b.booking_date,
          `"${(b.customer?.name || '').replace(/"/g, '""')}"`,
          b.customer?.phone || '',
          `"${(b.package?.name || 'Outlet Wash').replace(/"/g, '""')}"`,
          b.total_price,
          b.advance_paid,
          b.rest_amount,
          b.payment_status,
          b.status,
        ]),
      ];
      const csv = rows.map(r => r.join(',')).join('\n');
      const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
      const url = URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = `outlet-report-${this.filters.start_date || 'all'}-to-${this.filters.end_date || 'all'}.csv`;
      a.click();
      URL.revokeObjectURL(url);
    },
  },
  mounted() {
    this.loadReport();
  },
};
</script>
