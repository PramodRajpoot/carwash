<template>
  <div>
    <div class="flex justify-between items-center" style="margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem;">
      <div>
        <h3>Outlet Inventory Management</h3>
        <p class="text-muted" style="font-size: 0.85rem;">Manage shampoos, waxes, microfiber cloths, equipment, restocking, and low-stock alerts.</p>
      </div>
      <button class="btn btn-primary btn-sm" @click="openAddModal">+ Add Inventory Item</button>
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-3 gap-3" style="margin-bottom: 1.25rem;">
      <div class="stat-card">
        <div class="stat-icon" style="background: rgba(6, 182, 212, 0.15); color: var(--accent-cyan);">📦</div>
        <div class="stat-value">{{ items.length }}</div>
        <div class="stat-label">Total Stock Items</div>
      </div>
      <div class="stat-card">
        <div class="stat-icon" style="background: rgba(244, 63, 94, 0.15); color: var(--accent-rose);">⚠️</div>
        <div class="stat-value" :style="{ color: lowStockCount > 0 ? 'var(--accent-rose)' : 'var(--accent-emerald)' }">
          {{ lowStockCount }}
        </div>
        <div class="stat-label">Low Stock Alerts</div>
      </div>
      <div class="stat-card">
        <div class="stat-icon" style="background: rgba(16, 185, 129, 0.15); color: var(--accent-emerald);">💰</div>
        <div class="stat-value">₹{{ totalStockValue.toLocaleString('en-IN', { maximumFractionDigits: 2 }) }}</div>
        <div class="stat-label">Estimated Stock Value</div>
      </div>
    </div>

    <!-- Filters -->
    <div class="glass-card" style="margin-bottom: 1.25rem; display: flex; gap: 1rem; flex-wrap: wrap; align-items: center;">
      <input v-model="filters.search" class="form-input" style="flex: 1; min-width: 220px;" placeholder="Search item name, SKU, or supplier..." @input="loadInventory" />
      <select v-model="filters.category" class="form-select" style="width: 180px;" @change="loadInventory">
        <option value="">All Categories</option>
        <option value="chemicals">Chemicals</option>
        <option value="consumables">Consumables</option>
        <option value="equipment">Equipment</option>
        <option value="accessories">Accessories</option>
        <option value="other">Other</option>
      </select>
      <label style="display: flex; align-items: center; gap: 0.4rem; font-size: 0.85rem; cursor: pointer;">
        <input type="checkbox" v-model="filters.low_stock" @change="loadInventory" />
        Low Stock Only
      </label>
    </div>

    <div v-if="loading" class="text-center text-muted" style="padding: 3rem;">Loading inventory...</div>

    <div v-else>
      <div v-if="items.length" class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Item</th>
              <th>Category</th>
              <th>Stock Qty</th>
              <th>Min Level</th>
              <th>Unit Cost</th>
              <th>Supplier</th>
              <th>Last Restocked</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="item in items" :key="item.id">
              <td>
                <div style="font-weight: 600; color: var(--text-primary);">{{ item.item_name }}</div>
                <div v-if="item.sku" class="text-muted" style="font-size: 0.75rem;">SKU: {{ item.sku }}</div>
              </td>
              <td><span class="badge badge-cyan">{{ item.category }}</span></td>
              <td>
                <span class="badge" :class="item.quantity <= item.min_stock_level ? 'badge-rose' : 'badge-emerald'">
                  {{ item.quantity }} {{ item.unit }}
                </span>
              </td>
              <td>{{ item.min_stock_level }} {{ item.unit }}</td>
              <td>₹{{ Number(item.unit_cost || 0).toLocaleString('en-IN') }}</td>
              <td>{{ item.supplier_name || '-' }}</td>
              <td>{{ item.last_restocked_at || '-' }}</td>
              <td>
                <div class="flex gap-1">
                  <button class="btn btn-outline btn-sm" @click="openAdjustModal(item, 'in')" title="Restock">+ Stock</button>
                  <button class="btn btn-outline btn-sm" @click="openAdjustModal(item, 'out')" title="Consume">- Use</button>
                  <button class="btn btn-outline btn-sm" @click="openEditModal(item)">✏️</button>
                  <button class="btn btn-ghost btn-sm text-danger" @click="deleteItem(item.id)">🗑️</button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <div v-else class="empty-state">
        <div class="empty-icon">📦</div>
        <p>No inventory items found for this outlet.</p>
      </div>
    </div>

    <!-- Add / Edit Item Modal -->
    <div v-if="showModal" class="modal-overlay" @click.self="showModal = false">
      <div class="modal-content" style="max-width: 580px;">
        <h3>{{ isEdit ? 'Update Inventory Item' : 'Add Inventory Item' }}</h3>
        <div v-if="error" class="alert alert-error">{{ error }}</div>

        <form @submit.prevent="saveItem">
          <div class="grid grid-2 gap-2">
            <div class="form-group">
              <label>Item Name *</label>
              <input v-model="form.item_name" class="form-input" placeholder="e.g. Snow Foam Shampoo" required />
            </div>
            <div class="form-group">
              <label>SKU / Code</label>
              <input v-model="form.sku" class="form-input" placeholder="e.g. CHM-001" />
            </div>
          </div>

          <div class="grid grid-3 gap-2">
            <div class="form-group">
              <label>Category *</label>
              <select v-model="form.category" class="form-select" required>
                <option value="chemicals">Chemicals</option>
                <option value="consumables">Consumables</option>
                <option value="equipment">Equipment</option>
                <option value="accessories">Accessories</option>
                <option value="other">Other</option>
              </select>
            </div>
            <div class="form-group">
              <label>Quantity *</label>
              <input v-model.number="form.quantity" type="number" step="0.01" min="0" class="form-input" required />
            </div>
            <div class="form-group">
              <label>Unit *</label>
              <select v-model="form.unit" class="form-select" required>
                <option value="pcs">pcs</option>
                <option value="liters">liters</option>
                <option value="bottles">bottles</option>
                <option value="kg">kg</option>
                <option value="packs">packs</option>
              </select>
            </div>
          </div>

          <div class="grid grid-3 gap-2">
            <div class="form-group">
              <label>Min Stock Alert</label>
              <input v-model.number="form.min_stock_level" type="number" step="0.01" min="0" class="form-input" />
            </div>
            <div class="form-group">
              <label>Unit Cost (₹)</label>
              <input v-model.number="form.unit_cost" type="number" step="0.01" min="0" class="form-input" />
            </div>
            <div class="form-group">
              <label>Supplier</label>
              <input v-model="form.supplier_name" class="form-input" placeholder="Supplier name" />
            </div>
          </div>

          <div class="form-group">
            <label>Notes</label>
            <textarea v-model="form.notes" class="form-textarea" placeholder="Storage or usage notes..."></textarea>
          </div>

          <div class="flex gap-2" style="margin-top: 1.25rem;">
            <button type="submit" class="btn btn-primary" :disabled="submitting">
              {{ submitting ? 'Saving...' : 'Save Item' }}
            </button>
            <button type="button" class="btn btn-ghost" @click="showModal = false">Cancel</button>
          </div>
        </form>
      </div>
    </div>

    <!-- Adjust Stock Modal -->
    <div v-if="adjustItem" class="modal-overlay" @click.self="adjustItem = null">
      <div class="modal-content" style="max-width: 440px;">
        <h3>{{ adjustForm.type === 'in' ? 'Restock Item' : 'Record Stock Usage' }}</h3>
        <p class="text-muted" style="font-size: 0.85rem; margin-bottom: 1rem;">
          {{ adjustItem.item_name }} (Current: {{ adjustItem.quantity }} {{ adjustItem.unit }})
        </p>
        <div v-if="adjustError" class="alert alert-error">{{ adjustError }}</div>

        <form @submit.prevent="submitAdjust">
          <div class="form-group">
            <label>Quantity ({{ adjustItem.unit }}) *</label>
            <input v-model.number="adjustForm.amount" type="number" step="0.01" min="0.01" class="form-input" required />
          </div>
          <div class="form-group">
            <label>Note</label>
            <input v-model="adjustForm.notes" class="form-input" placeholder="Reason / invoice note" />
          </div>
          <div class="flex gap-2" style="margin-top: 1rem;">
            <button type="submit" class="btn btn-primary" :disabled="submitting">Confirm</button>
            <button type="button" class="btn btn-ghost" @click="adjustItem = null">Cancel</button>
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
  name: 'OutletManagerInventory',
  data() {
    return {
      items: [],
      loading: true,
      filters: { search: '', category: '', low_stock: false },
      showModal: false,
      isEdit: false,
      editingId: null,
      submitting: false,
      error: '',
      form: {
        item_name: '',
        sku: '',
        category: 'chemicals',
        quantity: 0,
        unit: 'liters',
        min_stock_level: 5,
        unit_cost: 0,
        supplier_name: '',
        notes: '',
      },
      adjustItem: null,
      adjustError: '',
      adjustForm: { type: 'in', amount: 1, notes: '' },
    };
  },
  computed: {
    lowStockCount() {
      return this.items.filter(i => Number(i.quantity) <= Number(i.min_stock_level)).length;
    },
    totalStockValue() {
      return this.items.reduce((sum, i) => sum + Number(i.quantity || 0) * Number(i.unit_cost || 0), 0);
    },
  },
  methods: {
    async loadInventory() {
      this.loading = true;
      try {
        const params = {
          search: this.filters.search || undefined,
          category: this.filters.category || undefined,
          low_stock: this.filters.low_stock ? 1 : undefined,
        };
        const { data } = await axios.get('/api/outlet-manager/inventory', { params });
        this.items = data;
      } catch (e) {
        console.error(e);
      } finally {
        this.loading = false;
      }
    },
    openAddModal() {
      this.isEdit = false;
      this.editingId = null;
      this.error = '';
      this.form = { item_name: '', sku: '', category: 'chemicals', quantity: 0, unit: 'liters', min_stock_level: 5, unit_cost: 0, supplier_name: '', notes: '' };
      this.showModal = true;
    },
    openEditModal(item) {
      this.isEdit = true;
      this.editingId = item.id;
      this.error = '';
      this.form = {
        item_name: item.item_name,
        sku: item.sku || '',
        category: item.category,
        quantity: item.quantity,
        unit: item.unit,
        min_stock_level: item.min_stock_level,
        unit_cost: item.unit_cost,
        supplier_name: item.supplier_name || '',
        notes: item.notes || '',
      };
      this.showModal = true;
    },
    async saveItem() {
      this.submitting = true;
      this.error = '';
      try {
        if (this.isEdit) {
          await axios.put(`/api/outlet-manager/inventory/${this.editingId}`, this.form);
        } else {
          await axios.post('/api/outlet-manager/inventory', this.form);
        }
        this.showModal = false;
        await this.loadInventory();
      } catch (e) {
        const errs = e.response?.data?.errors;
        this.error = errs ? Object.values(errs).flat()[0] : (e.response?.data?.message || 'Failed to save item.');
      } finally {
        this.submitting = false;
      }
    },
    openAdjustModal(item, type) {
      this.adjustItem = item;
      this.adjustError = '';
      this.adjustForm = { type, amount: 1, notes: '' };
    },
    async submitAdjust() {
      this.submitting = true;
      this.adjustError = '';
      try {
        await axios.post(`/api/outlet-manager/inventory/${this.adjustItem.id}/adjust`, this.adjustForm);
        this.adjustItem = null;
        await this.loadInventory();
      } catch (e) {
        this.adjustError = e.response?.data?.message || 'Failed to adjust stock.';
      } finally {
        this.submitting = false;
      }
    },
    async deleteItem(id) {
      const res = await Swal.fire({ title: 'Delete Inventory Item?', icon: 'warning', showCancelButton: true, confirmButtonText: 'Delete' });
      if (!res.isConfirmed) return;
      await axios.delete(`/api/outlet-manager/inventory/${id}`);
      await this.loadInventory();
    },
  },
  mounted() {
    this.loadInventory();
  },
};
</script>
