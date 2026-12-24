<template>
  <div>
    <div class="flex justify-between items-center" style="margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem;">
      <div>
        <h3>Outlet Expense Management</h3>
        <p class="text-muted" style="font-size: 0.85rem;">Track salaries, chemicals, utilities, rent, equipment maintenance, and operational costs.</p>
      </div>
      <button class="btn btn-primary btn-sm" @click="openAddModal">+ Log Expense</button>
    </div>

    <!-- Summary + Filters -->
    <div class="grid grid-3 gap-3" style="margin-bottom: 1.25rem;">
      <div class="stat-card">
        <div class="stat-icon" style="background: rgba(244, 63, 94, 0.15); color: var(--accent-rose);">💰</div>
        <div class="stat-value">₹{{ totalFilteredAmount.toLocaleString('en-IN') }}</div>
        <div class="stat-label">Total Filtered Expenses</div>
      </div>
      <div class="stat-card">
        <div class="stat-icon" style="background: rgba(6, 182, 212, 0.15); color: var(--accent-cyan);">🧾</div>
        <div class="stat-value">{{ expenses.length }}</div>
        <div class="stat-label">Expense Entries</div>
      </div>
      <div class="stat-card">
        <div class="stat-icon" style="background: rgba(139, 92, 246, 0.15); color: var(--accent-violet);">📊</div>
        <div class="stat-value">{{ topCategory }}</div>
        <div class="stat-label">Highest Spend Category</div>
      </div>
    </div>

    <div class="glass-card" style="margin-bottom: 1.25rem; display: flex; gap: 1rem; flex-wrap: wrap; align-items: flex-end;">
      <div class="form-group" style="margin-bottom: 0; min-width: 170px;">
        <label>Category</label>
        <select v-model="filters.category" class="form-select" @change="loadExpenses">
          <option value="">All Categories</option>
          <option value="salary">Salary / Wages</option>
          <option value="chemical">Chemicals &amp; Consumables</option>
          <option value="maintenance">Equipment Maintenance</option>
          <option value="utilities">Utilities (Water/Power)</option>
          <option value="rent">Outlet Rent</option>
          <option value="inventory">Inventory Purchase</option>
          <option value="other">Other Overhead</option>
        </select>
      </div>
      <div class="form-group" style="margin-bottom: 0;">
        <label>Start Date</label>
        <input v-model="filters.start_date" type="date" class="form-input" @change="loadExpenses" />
      </div>
      <div class="form-group" style="margin-bottom: 0;">
        <label>End Date</label>
        <input v-model="filters.end_date" type="date" class="form-input" @change="loadExpenses" />
      </div>
      <button v-if="filters.category || filters.start_date || filters.end_date" class="btn btn-ghost btn-sm" @click="clearFilters">✖ Clear</button>
    </div>

    <div v-if="loading" class="text-center text-muted" style="padding: 3rem;">Loading expenses...</div>

    <div v-else>
      <div v-if="expenses.length" class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Date</th>
              <th>Category</th>
              <th>Description</th>
              <th>Amount</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="e in paginatedExpenses" :key="e.id">
              <td>{{ e.expense_date }}</td>
              <td><span class="badge" :class="categoryBadge(e.category)">{{ e.category }}</span></td>
              <td>{{ e.description || 'No details provided' }}</td>
              <td style="font-weight: 600; color: var(--text-primary);">₹{{ Number(e.amount).toLocaleString('en-IN') }}</td>
              <td>
                <div class="flex gap-1">
                  <button class="btn btn-outline btn-sm" style="padding: 0.25rem 0.5rem;" @click="openEditModal(e)">✏️</button>
                  <button class="btn btn-ghost btn-sm text-danger" style="padding: 0.25rem 0.5rem;" @click="deleteExpense(e.id)">🗑️</button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div v-if="expenses.length > 0" class="flex justify-between items-center" style="margin-top: 1rem; padding: 0.5rem; flex-wrap: wrap; gap: 1rem;">
        <div style="display: flex; align-items: center; gap: 0.5rem;">
          <label style="font-size: 0.85rem; color: var(--text-muted);">Rows per page:</label>
          <select v-model="itemsPerPage" class="form-select" style="width: 80px; padding: 0.25rem 2rem 0.25rem 0.5rem; font-size: 0.85rem;" @change="currentPage = 1">
            <option :value="10">10</option>
            <option :value="20">20</option>
            <option :value="50">50</option>
          </select>
          <span class="text-muted" style="font-size: 0.85rem; margin-left: 0.5rem;">
            Showing {{ (currentPage - 1) * itemsPerPage + 1 }} to {{ Math.min(currentPage * itemsPerPage, expenses.length) }} of {{ expenses.length }}
          </span>
        </div>
        <div class="flex gap-1" v-if="totalPages > 1">
          <button class="btn btn-sm btn-outline" :disabled="currentPage === 1" @click="currentPage--">Prev</button>
          <button class="btn btn-sm btn-outline" :disabled="currentPage === totalPages" @click="currentPage++">Next</button>
        </div>
      </div>

      <div v-if="!expenses.length" class="empty-state">
        <div class="empty-icon">💰</div>
        <p>No logged expenses found for this outlet.</p>
      </div>
    </div>

    <!-- Add / Edit Expense Modal -->
    <div v-if="showModal" class="modal-overlay" @click.self="showModal = false">
      <div class="modal-content">
        <h3>{{ isEdit ? 'Update Outlet Expense' : 'Log Outlet Expense' }}</h3>
        <div v-if="error" class="alert alert-error">{{ error }}</div>

        <form @submit.prevent="saveExpense">
          <div class="form-group">
            <label>Expense Category *</label>
            <select v-model="form.category" class="form-select" required>
              <option value="salary">Salary / Wages</option>
              <option value="chemical">Chemicals &amp; Consumables</option>
              <option value="maintenance">Equipment Repair &amp; Spares</option>
              <option value="utilities">Utilities (Water / Electricity)</option>
              <option value="rent">Outlet Rent</option>
              <option value="inventory">Inventory Purchase</option>
              <option value="other">Other Overhead</option>
            </select>
          </div>

          <div class="grid grid-2 gap-2">
            <div class="form-group">
              <label>Amount (₹) *</label>
              <input v-model="form.amount" type="number" step="0.01" min="0.01" class="form-input" placeholder="e.g. 2500" required />
            </div>
            <div class="form-group">
              <label>Expense Date *</label>
              <input v-model="form.expense_date" type="date" class="form-input" required />
            </div>
          </div>

          <div class="form-group">
            <label>Description / Vendor Details</label>
            <textarea v-model="form.description" class="form-textarea" placeholder="Provide invoice reference or notes..."></textarea>
          </div>

          <div class="flex gap-2" style="margin-top: 1.25rem;">
            <button type="submit" class="btn btn-primary" :disabled="submitting">
              {{ submitting ? 'Saving...' : 'Save Expense' }}
            </button>
            <button type="button" class="btn btn-ghost" @click="showModal = false">Cancel</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script>
import axios from 'axios';
import Swal from 'sweetalert2';

export default {
  name: 'OutletManagerExpenses',
  data() {
    return {
      expenses: [],
      loading: true,
      showModal: false,
      isEdit: false,
      editingId: null,
      submitting: false,
      error: '',
      currentPage: 1,
      itemsPerPage: 10,
      filters: {
        category: '',
        start_date: '',
        end_date: '',
      },
      form: {
        category: 'chemical',
        amount: '',
        expense_date: new Date().toISOString().slice(0, 10),
        description: '',
      },
    };
  },
  computed: {
    totalFilteredAmount() {
      return this.expenses.reduce((sum, e) => sum + Number(e.amount || 0), 0);
    },
    topCategory() {
      if (!this.expenses.length) return '-';
      const map = {};
      this.expenses.forEach(e => {
        map[e.category] = (map[e.category] || 0) + Number(e.amount || 0);
      });
      return Object.entries(map).sort((a, b) => b[1] - a[1])[0][0].toUpperCase();
    },
    paginatedExpenses() {
      const start = (this.currentPage - 1) * this.itemsPerPage;
      return this.expenses.slice(start, start + this.itemsPerPage);
    },
    totalPages() {
      return Math.ceil(this.expenses.length / this.itemsPerPage) || 1;
    },
  },
  methods: {
    categoryBadge(c) {
      return {
        salary: 'badge-violet',
        chemical: 'badge-cyan',
        maintenance: 'badge-amber',
        utilities: 'badge-emerald',
        rent: 'badge-rose',
        inventory: 'badge-cyan',
        other: 'badge-amber',
      }[c] || 'badge-cyan';
    },
    async loadExpenses() {
      this.loading = true;
      try {
        const { data } = await axios.get('/api/outlet-manager/expenses', { params: this.filters });
        this.expenses = data;
        this.currentPage = 1;
      } catch (e) {
        console.error(e);
      } finally {
        this.loading = false;
      }
    },
    clearFilters() {
      this.filters = { category: '', start_date: '', end_date: '' };
      this.loadExpenses();
    },
    openAddModal() {
      this.isEdit = false;
      this.editingId = null;
      this.error = '';
      this.form = { category: 'chemical', amount: '', expense_date: new Date().toISOString().slice(0, 10), description: '' };
      this.showModal = true;
    },
    openEditModal(e) {
      this.isEdit = true;
      this.editingId = e.id;
      this.error = '';
      this.form = { category: e.category, amount: e.amount, expense_date: e.expense_date, description: e.description || '' };
      this.showModal = true;
    },
    async saveExpense() {
      this.submitting = true;
      this.error = '';
      try {
        if (this.isEdit) {
          await axios.put(`/api/outlet-manager/expenses/${this.editingId}`, this.form);
        } else {
          await axios.post('/api/outlet-manager/expenses', this.form);
        }
        this.showModal = false;
        await this.loadExpenses();
      } catch (e) {
        const errs = e.response?.data?.errors;
        this.error = errs ? Object.values(errs).flat()[0] : (e.response?.data?.message || 'Failed to save expense.');
      } finally {
        this.submitting = false;
      }
    },
    async deleteExpense(id) {
      const res = await Swal.fire({ title: 'Delete Expense?', icon: 'warning', showCancelButton: true, confirmButtonText: 'Delete' });
      if (!res.isConfirmed) return;
      await axios.delete(`/api/outlet-manager/expenses/${id}`);
      await this.loadExpenses();
    },
  },
  mounted() {
    this.loadExpenses();
  },
};
</script>
