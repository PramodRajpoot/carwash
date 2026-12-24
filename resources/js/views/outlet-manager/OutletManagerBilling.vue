<template>
  <div>
    <div style="margin-bottom: 1.5rem;">
      <h3>Outlet Billing &amp; Invoice Management</h3>
      <p class="text-muted" style="font-size: 0.85rem;">Track billed invoices, collect pending balances, record payment modes, and print GST invoices.</p>
    </div>

    <!-- Billing KPIs -->
    <div class="grid grid-4 gap-3" style="margin-bottom: 1.25rem;">
      <div class="stat-card">
        <div class="stat-icon" style="background: rgba(6, 182, 212, 0.15); color: var(--accent-cyan);">🧾</div>
        <div class="stat-value">₹{{ formatMoney(summary.total_billed) }}</div>
        <div class="stat-label">Total Billed ({{ bills.length }} bills)</div>
      </div>
      <div class="stat-card">
        <div class="stat-icon" style="background: rgba(16, 185, 129, 0.15); color: var(--accent-emerald);">✅</div>
        <div class="stat-value" style="color: var(--accent-emerald);">₹{{ formatMoney(summary.total_collected) }}</div>
        <div class="stat-label">Collected ({{ summary.paid_count || 0 }} paid)</div>
      </div>
      <div class="stat-card">
        <div class="stat-icon" style="background: rgba(245, 158, 11, 0.15); color: var(--accent-amber);">⏳</div>
        <div class="stat-value" style="color: var(--accent-amber);">₹{{ formatMoney(summary.total_pending) }}</div>
        <div class="stat-label">Pending Balance ({{ (summary.partial_count || 0) + (summary.unpaid_count || 0) }} bills)</div>
      </div>
      <div class="stat-card">
        <div class="stat-icon" style="background: rgba(139, 92, 246, 0.15); color: var(--accent-violet);">🏛️</div>
        <div class="stat-value">₹{{ formatMoney(summary.gst_collected) }}</div>
        <div class="stat-label">GST on Paid Invoices</div>
      </div>
    </div>

    <!-- Filters -->
    <div class="glass-card" style="margin-bottom: 1.25rem; display: flex; gap: 1rem; flex-wrap: wrap; align-items: flex-end;">
      <div class="form-group" style="flex: 1; min-width: 220px; margin-bottom: 0;">
        <label>Search</label>
        <input v-model="search" class="form-input" placeholder="Invoice #, customer name, phone, plate..." />
      </div>
      <div class="form-group" style="margin-bottom: 0; min-width: 160px;">
        <label>Payment Status</label>
        <select v-model="filters.payment_status" class="form-select" @change="loadBilling">
          <option value="">All Statuses</option>
          <option value="paid">Paid</option>
          <option value="partially_paid">Partially Paid</option>
          <option value="unpaid">Unpaid</option>
        </select>
      </div>
      <div class="form-group" style="margin-bottom: 0;">
        <label>Start Date</label>
        <input v-model="filters.start_date" type="date" class="form-input" @change="loadBilling" />
      </div>
      <div class="form-group" style="margin-bottom: 0;">
        <label>End Date</label>
        <input v-model="filters.end_date" type="date" class="form-input" @change="loadBilling" />
      </div>
    </div>

    <div v-if="loading" class="text-center text-muted" style="padding: 3rem;">Loading billing records...</div>

    <div v-else>
      <div v-if="filteredBills.length" class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Bill / Order</th>
              <th>Customer &amp; Vehicle</th>
              <th>Service</th>
              <th>Bill Date</th>
              <th>Total</th>
              <th>Paid</th>
              <th>Balance Due</th>
              <th>Mode</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="b in filteredBills" :key="b.id">
              <td>#{{ b.id }}</td>
              <td>
                <div style="font-weight: 600;">{{ b.customer?.name }}</div>
                <div class="text-muted" style="font-size: 0.75rem;">{{ b.customer?.phone || '-' }} • {{ b.vehicle?.make_model || '-' }}</div>
              </td>
              <td>{{ b.package?.name || 'Outlet Wash' }}</td>
              <td>{{ b.booking_date }}</td>
              <td style="font-weight: 600;">₹{{ formatMoney(b.total_price) }}</td>
              <td style="color: var(--accent-emerald); font-weight: 600;">₹{{ formatMoney(b.advance_paid) }}</td>
              <td :style="{ color: b.rest_amount > 0 ? 'var(--accent-amber)' : 'var(--text-muted)', fontWeight: 600 }">
                ₹{{ formatMoney(b.rest_amount) }}
              </td>
              <td><span class="badge badge-cyan">{{ b.payment_method || 'manual' }}</span></td>
              <td>
                <span class="badge" :class="b.payment_status === 'paid' ? 'badge-emerald' : (b.payment_status === 'partially_paid' ? 'badge-amber' : 'badge-rose')">
                  {{ b.payment_status }}
                </span>
              </td>
              <td>
                <div class="flex gap-1">
                  <button v-if="b.payment_status !== 'paid'" class="btn btn-primary btn-sm" @click="openCollectModal(b)">Collect</button>
                  <button class="btn btn-outline btn-sm" @click="downloadInvoice(b)">Invoice</button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <div v-else class="empty-state">
        <div class="empty-icon">🧾</div>
        <p>No bills match your filter criteria.</p>
      </div>
    </div>

    <!-- Collect Payment Modal -->
    <div v-if="collectBill" class="modal-overlay" @click.self="collectBill = null">
      <div class="modal-content" style="max-width: 460px;">
        <h3>Collect Payment — Bill #{{ collectBill.id }}</h3>
        <div class="glass-card" style="padding: 0.75rem; margin-bottom: 1rem;">
          <div><strong>Customer:</strong> {{ collectBill.customer?.name }}</div>
          <div style="margin-top: 0.25rem;">
            Total: <strong>₹{{ formatMoney(collectBill.total_price) }}</strong> |
            Paid: <strong style="color: var(--accent-emerald);">₹{{ formatMoney(collectBill.advance_paid) }}</strong> |
            Due: <strong style="color: var(--accent-amber);">₹{{ formatMoney(collectBill.rest_amount) }}</strong>
          </div>
        </div>
        <div v-if="error" class="alert alert-error">{{ error }}</div>

        <form @submit.prevent="submitCollect">
          <div class="form-group">
            <label>Amount to Collect (₹) *</label>
            <input v-model.number="collectForm.amount" type="number" step="0.01" min="0.01" :max="collectBill.rest_amount" class="form-input" required />
          </div>
          <div class="form-group">
            <label>Payment Mode *</label>
            <select v-model="collectForm.payment_method" class="form-select" required>
              <option value="cash">Cash</option>
              <option value="upi">UPI</option>
              <option value="card">Card</option>
              <option value="online">Online</option>
              <option value="manual">Manual</option>
            </select>
          </div>
          <div class="flex gap-2" style="margin-top: 1.25rem;">
            <button type="submit" class="btn btn-primary" :disabled="submitting">Record Payment</button>
            <button type="button" class="btn btn-outline" :disabled="submitting" @click="markFullPaid">Mark Full Paid</button>
            <button type="button" class="btn btn-ghost" @click="collectBill = null">Cancel</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script>
import axios from 'axios';

export default {
  name: 'OutletManagerBilling',
  data() {
    return {
      summary: {},
      bills: [],
      loading: true,
      search: '',
      filters: { payment_status: '', start_date: '', end_date: '' },
      collectBill: null,
      collectForm: { amount: 0, payment_method: 'cash' },
      submitting: false,
      error: '',
    };
  },
  computed: {
    filteredBills() {
      const q = this.search.trim().toLowerCase();
      if (!q) return this.bills;
      return this.bills.filter(b =>
        String(b.id).includes(q) ||
        (b.customer?.name || '').toLowerCase().includes(q) ||
        (b.customer?.phone || '').toLowerCase().includes(q) ||
        (b.vehicle?.plate_number || '').toLowerCase().includes(q)
      );
    },
  },
  methods: {
    formatMoney(v) {
      return Number(v || 0).toLocaleString('en-IN', { maximumFractionDigits: 2 });
    },
    async loadBilling() {
      this.loading = true;
      try {
        const { data } = await axios.get('/api/outlet-manager/billing', { params: this.filters });
        this.summary = data.summary || {};
        this.bills = data.bills || [];
      } catch (e) {
        console.error(e);
      } finally {
        this.loading = false;
      }
    },
    openCollectModal(b) {
      this.collectBill = b;
      this.error = '';
      this.collectForm = {
        amount: Number(b.rest_amount || b.total_price || 0),
        payment_method: 'cash',
      };
    },
    async submitCollect() {
      this.submitting = true;
      this.error = '';
      try {
        await axios.post(`/api/outlet-manager/billing/${this.collectBill.id}/collect`, this.collectForm);
        this.collectBill = null;
        await this.loadBilling();
      } catch (e) {
        this.error = e.response?.data?.message || 'Failed to record payment.';
      } finally {
        this.submitting = false;
      }
    },
    async markFullPaid() {
      this.submitting = true;
      this.error = '';
      try {
        await axios.post(`/api/outlet-manager/billing/${this.collectBill.id}/collect`, {
          mark_paid: true,
          payment_method: this.collectForm.payment_method,
        });
        this.collectBill = null;
        await this.loadBilling();
      } catch (e) {
        this.error = e.response?.data?.message || 'Failed to mark paid.';
      } finally {
        this.submitting = false;
      }
    },
    async downloadInvoice(b) {
      try {
        const res = await axios.get(`/api/outlet-manager/orders/${b.id}/invoice`, { responseType: 'text' });
        const win = window.open('', '_blank');
        if (win) {
          win.document.write(res.data);
          win.document.close();
        }
      } catch (e) {
        console.error(e);
      }
    },
  },
  mounted() {
    this.loadBilling();
  },
};
</script>
