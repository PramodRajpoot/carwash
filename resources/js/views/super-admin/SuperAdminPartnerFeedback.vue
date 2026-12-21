<template>
  <div>
    <div class="dash-header-compact">
      <div>
        <h1>Happy Customers Management</h1>
        <p class="text-muted">Manage the customer stories and choose which pages each happy customer video appears on.</p>
      </div>
    </div>

    <!-- Add New Feedback -->
    <div class="glass-card" style="margin-bottom: 2rem;">
      <h4 style="margin-bottom:1rem">Add Happy Customer</h4>
      <form @submit.prevent="addFeedback">
        <div class="flex gap-2 items-start flex-wrap">
          <div style="flex:1; min-width: 200px;">
            <label class="text-muted text-sm block mb-1">City *</label>
            <input type="text" v-model="newFeedback.city" class="form-input mb-2" placeholder="City (e.g. Delhi)" required />
            <label class="text-muted text-sm block mb-1">Quote *</label>
            <textarea v-model="newFeedback.quote" class="form-input" style="height: 60px; resize: none;" placeholder="Feedback Quote..." required></textarea>
          </div>
          <div style="flex:1; min-width: 200px;">
            <label class="text-muted text-sm block mb-1">Thumbnail Image (Optional)</label>
            <input type="file" ref="thumbnailInput" @change="handleThumbnailChange" accept="image/*" class="form-input mb-2" />
            <label class="text-muted text-sm block mb-1">Video (Optional, Max 50MB)</label>
            <input type="file" ref="videoInput" @change="handleVideoChange" accept="video/mp4,video/webm,video/ogg" class="form-input" />
          </div>
        </div>
        <div style="margin-top: 1rem;">
          <div class="text-muted text-sm" style="font-weight: 600; margin-bottom: 0.45rem;">Show on Pages:</div>
          <div class="flex gap-2 items-center" style="flex-wrap: wrap;">
            <label
              v-for="pg in pageOptions"
              :key="'new-' + pg.key"
              class="customer-page-pill"
              :class="{ 'is-checked': newFeedback.pages.includes(pg.key) }"
            >
              <input type="checkbox" :value="pg.key" v-model="newFeedback.pages" />
              <span>{{ pg.label }}</span>
            </label>
          </div>
          <p v-if="newFeedback.pages.length === 0" style="font-size: 0.75rem; color: var(--accent-amber); margin-top: 0.35rem; margin-bottom: 0;">
            No pages selected — this entry will be hidden until you enable at least one page.
          </p>
        </div>
        <div style="display: flex; justify-content: flex-end; margin-top: 1rem;">
          <button type="submit" class="btn btn-primary" :disabled="adding">
            {{ adding ? 'Adding...' : '+ Add Customer' }}
          </button>
        </div>
      </form>
    </div>

    <!-- Existing Feedback -->
    <div class="glass-card">
      <h4 style="margin-bottom:1rem">Happy Customer Entries</h4>
      <div v-if="loading" class="text-center text-muted py-4">Loading customer entries...</div>
      <div v-else-if="feedbacks.length === 0" class="text-center text-muted py-4">No happy customers found.</div>
      <div v-else style="overflow-x:auto;">
        <table class="feedback-table">
          <thead>
            <tr>
              <th>Media</th>
              <th>City</th>
              <th>Customer Quote</th>
              <th>Show on Pages</th>
              <th>Status</th>
              <th style="text-align:right;">Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="feedback in feedbacks" :key="feedback.id">
              <td>
                <div class="feedback-media">
                  <video v-if="feedback.video_path" controls :poster="feedback.thumbnail_path">
                    <source :src="feedback.video_path">
                  </video>
                  <img v-else-if="feedback.thumbnail_path" :src="feedback.thumbnail_path" />
                  <span v-else class="text-muted text-sm">No media</span>
                </div>
              </td>
              <td>
                <template v-if="editingId !== feedback.id">
                  <strong>{{ feedback.city }}</strong>
                </template>
                <input v-else type="text" v-model="editForm.city" class="form-input" />
              </td>
              <td>
                <template v-if="editingId !== feedback.id">
                  <span class="feedback-quote">"{{ feedback.quote }}"</span>
                </template>
                <div v-else>
                  <textarea v-model="editForm.quote" class="form-input" style="height:70px;resize:vertical;"></textarea>
                  <div class="edit-media-inputs">
                    <input type="file" @change="handleEditThumbnail" accept="image/*" class="form-input" />
                    <input type="file" @change="handleEditVideo" accept="video/mp4,video/webm,video/ogg" class="form-input" />
                  </div>
                </div>
              </td>
              <td>
                <div class="flex gap-1" style="flex-wrap:wrap;min-width:150px;">
                  <template v-if="editingId === feedback.id">
                    <label
                      v-for="pg in pageOptions"
                      :key="'edit-' + feedback.id + '-' + pg.key"
                      class="customer-page-pill"
                      :class="{ 'is-checked': editForm.pages.includes(pg.key) }"
                    >
                      <input type="checkbox" :value="pg.key" v-model="editForm.pages" />
                      <span>{{ pg.label }}</span>
                    </label>
                  </template>
                  <template v-else>
                    <label
                      v-for="pg in pageOptions"
                      :key="feedback.id + '-' + pg.key"
                      class="customer-page-pill"
                      :class="{ 'is-checked': Array.isArray(feedback.pages) && feedback.pages.includes(pg.key) }"
                    >
                      <input
                        type="checkbox"
                        :checked="Array.isArray(feedback.pages) && feedback.pages.includes(pg.key)"
                        @change="toggleFeedbackPage(feedback, pg.key)"
                      />
                      <span>{{ pg.label }}</span>
                    </label>
                  </template>
                </div>
                <span v-if="savedFeedbackId === feedback.id" style="display:inline-block;margin-top:0.35rem;font-size:0.72rem;color:var(--accent-emerald);font-weight:600;">✓ Saved</span>
                <p v-else-if="editingId !== feedback.id && (!feedback.pages || feedback.pages.length === 0)" style="font-size:0.72rem;color:var(--accent-amber);margin-top:0.35rem;margin-bottom:0;">
                  Hidden on all pages
                </p>
              </td>
              <td>
                <div class="flex items-center gap-2">
                  <label class="toggle-switch">
                    <input type="checkbox" v-model="feedback.is_active" @change="toggleActive(feedback)" />
                    <span class="toggle-slider"></span>
                  </label>
                  <span class="text-muted text-sm">{{ feedback.is_active ? 'Active' : 'Hidden' }}</span>
                </div>
              </td>
              <td>
                <div class="flex gap-2 justify-end">
                  <template v-if="editingId !== feedback.id">
                    <button @click="startEdit(feedback)" class="btn btn-outline btn-sm">✏️ Edit</button>
                  </template>
                  <template v-else>
                    <button @click="saveEdit(feedback.id)" class="btn btn-primary btn-sm" :disabled="saving">
                      {{ saving ? 'Saving...' : 'Save' }}
                    </button>
                    <button @click="cancelEdit" class="btn btn-outline btn-sm">Cancel</button>
                  </template>
                  <button @click="deleteFeedback(feedback.id)" class="btn btn-danger btn-sm">🗑️</button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>

<script>
import axios from 'axios';

const PAGE_OPTIONS = [
  { key: 'home', label: 'Home' },
  { key: 'outlet', label: 'Outlet' },
];

export default {
  name: 'SuperAdminPartnerFeedback',
  data() {
    return {
      feedbacks: [],
      loading: true,
      adding: false,
      saving: false,
      editingId: null,
      pageOptions: PAGE_OPTIONS,
      savedFeedbackId: null,
      savedTimer: null,
      newFeedback: {
        city: '',
        quote: '',
        thumbnail: null,
        video: null,
        pages: PAGE_OPTIONS.map(p => p.key)
      },
      editForm: {
        city: '',
        quote: '',
        thumbnail: null,
        video: null,
        pages: []
      }
    };
  },
  methods: {
    normalizeFeedback(item) {
      return {
        ...item,
        pages: Array.isArray(item.pages) ? item.pages : PAGE_OPTIONS.map(p => p.key),
      };
    },
    async fetchFeedbacks() {
      this.loading = true;
      try {
        const { data } = await axios.get('/api/super-admin/partner-feedback');
        this.feedbacks = Array.isArray(data) ? data.map(f => this.normalizeFeedback(f)) : [];
      } catch (error) {
        console.error('Failed to fetch feedback:', error);
      } finally {
        this.loading = false;
      }
    },

    // ── Create ──
    handleThumbnailChange(e) {
      const file = e.target.files.length ? e.target.files[0] : null;
      if (file && file.size > 2 * 1024 * 1024) {
        alert('Thumbnail size must be less than 2MB');
        e.target.value = '';
        this.newFeedback.thumbnail = null;
        return;
      }
      this.newFeedback.thumbnail = file;
    },
    handleVideoChange(e) {
      const file = e.target.files.length ? e.target.files[0] : null;
      if (file && file.size > 50 * 1024 * 1024) {
        alert('Video size must be less than 50MB');
        e.target.value = '';
        this.newFeedback.video = null;
        return;
      }
      this.newFeedback.video = file;
    },
    async addFeedback() {
      if (!this.newFeedback.city || !this.newFeedback.quote) return;
      this.adding = true;
      try {
        const formData = new FormData();
        formData.append('city', this.newFeedback.city);
        formData.append('quote', this.newFeedback.quote);
        formData.append('is_active', '1');
        formData.append('pages_provided', '1');
        this.newFeedback.pages.forEach(pageKey => formData.append('pages[]', pageKey));
        if (this.newFeedback.thumbnail) formData.append('thumbnail', this.newFeedback.thumbnail);
        if (this.newFeedback.video) formData.append('video', this.newFeedback.video);

        await axios.post('/api/super-admin/partner-feedback', formData);

        this.newFeedback = { city: '', quote: '', thumbnail: null, video: null, pages: PAGE_OPTIONS.map(p => p.key) };
        if (this.$refs.thumbnailInput) this.$refs.thumbnailInput.value = '';
        if (this.$refs.videoInput) this.$refs.videoInput.value = '';
        await this.fetchFeedbacks();
      } catch (error) {
        console.error('Failed to add feedback:', error);
        const msg = error.response?.data?.message || error.response?.data?.errors ? JSON.stringify(error.response.data.errors) : 'Failed to add feedback';
        alert(msg);
      } finally {
        this.adding = false;
      }
    },

    // ── Toggle Active ──
    async toggleActive(feedback) {
      try {
        await axios.put(`/api/super-admin/partner-feedback/${feedback.id}`, {
          is_active: feedback.is_active
        });
      } catch (error) {
        console.error('Failed to toggle status:', error);
        alert('Failed to update feedback status');
        this.fetchFeedbacks();
      }
    },

    // ── Toggle Page Visibility ──
    async toggleFeedbackPage(feedback, pageKey) {
      const current = Array.isArray(feedback.pages) ? [...feedback.pages] : [];
      const idx = current.indexOf(pageKey);
      if (idx >= 0) {
        current.splice(idx, 1);
      } else {
        current.push(pageKey);
      }
      feedback.pages = current;
      try {
        const { data } = await axios.put(`/api/super-admin/partner-feedback/${feedback.id}`, {
          pages: current
        });
        if (data && Array.isArray(data.pages)) {
          feedback.pages = data.pages;
        }
        this.savedFeedbackId = feedback.id;
        if (this.savedTimer) clearTimeout(this.savedTimer);
        this.savedTimer = setTimeout(() => {
          this.savedFeedbackId = null;
        }, 1800);
      } catch (error) {
        console.error('Failed to update page visibility:', error);
        alert('Failed to update page visibility');
        this.fetchFeedbacks();
      }
    },

    // ── Edit / Update ──
    startEdit(feedback) {
      this.editingId = feedback.id;
      this.editForm = {
        city: feedback.city,
        quote: feedback.quote,
        thumbnail: null,
        video: null,
        pages: Array.isArray(feedback.pages) ? [...feedback.pages] : PAGE_OPTIONS.map(p => p.key)
      };
    },
    cancelEdit() {
      this.editingId = null;
      this.editForm = { city: '', quote: '', thumbnail: null, video: null, pages: [] };
    },
    handleEditThumbnail(e) {
      const file = e.target.files.length ? e.target.files[0] : null;
      if (file && file.size > 2 * 1024 * 1024) {
        alert('Thumbnail size must be less than 2MB');
        e.target.value = '';
        this.editForm.thumbnail = null;
        return;
      }
      this.editForm.thumbnail = file;
    },
    handleEditVideo(e) {
      const file = e.target.files.length ? e.target.files[0] : null;
      if (file && file.size > 50 * 1024 * 1024) {
        alert('Video size must be less than 50MB');
        e.target.value = '';
        this.editForm.video = null;
        return;
      }
      this.editForm.video = file;
    },
    async saveEdit(id) {
      this.saving = true;
      try {
        const formData = new FormData();
        formData.append('_method', 'PUT');
        formData.append('city', this.editForm.city);
        formData.append('quote', this.editForm.quote);
        formData.append('pages_provided', '1');
        this.editForm.pages.forEach(pageKey => formData.append('pages[]', pageKey));
        if (this.editForm.thumbnail) formData.append('thumbnail', this.editForm.thumbnail);
        if (this.editForm.video) formData.append('video', this.editForm.video);

        await axios.post(`/api/super-admin/partner-feedback/${id}`, formData);

        this.cancelEdit();
        await this.fetchFeedbacks();
      } catch (error) {
        console.error('Failed to update feedback:', error);
        alert(error.response?.data?.message || 'Failed to update feedback');
      } finally {
        this.saving = false;
      }
    },

    // ── Delete ──
    async deleteFeedback(id) {
      if (!confirm('Are you sure you want to delete this feedback?')) return;
      try {
        await axios.delete(`/api/super-admin/partner-feedback/${id}`);
        this.feedbacks = this.feedbacks.filter(f => f.id !== id);
        if (this.editingId === id) this.cancelEdit();
      } catch (error) {
        console.error('Failed to delete feedback:', error);
        alert('Failed to delete feedback');
      }
    }
  },
  mounted() {
    this.fetchFeedbacks();
  },
  beforeUnmount() {
    if (this.savedTimer) clearTimeout(this.savedTimer);
  }
};
</script>

<style scoped>
.dash-header-compact {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 2rem;
}
.toggle-switch {
  position: relative;
  display: inline-block;
  width: 36px;
  height: 20px;
}
.toggle-switch input {
  opacity: 0;
  width: 0;
  height: 0;
}
.toggle-slider {
  position: absolute;
  cursor: pointer;
  top: 0; left: 0; right: 0; bottom: 0;
  background-color: var(--border-color);
  transition: .4s;
  border-radius: 34px;
}
.toggle-slider:before {
  position: absolute;
  content: "";
  height: 14px;
  width: 14px;
  left: 3px;
  bottom: 3px;
  background-color: white;
  transition: .4s;
  border-radius: 50%;
}
input:checked + .toggle-slider {
  background-color: var(--accent-emerald);
}
input:checked + .toggle-slider:before {
  transform: translateX(16px);
}
.feedback-table {
  width: 100%;
  border-collapse: collapse;
  margin-top: 1rem;
}
.feedback-table th, .feedback-table td {
  padding: 0.75rem;
  text-align: left;
  border: 1px solid var(--border-color);
}
.feedback-table th {
  background-color: var(--bg-secondary);
  color: var(--text-primary);
}
.feedback-media {
  display: flex;
  align-items: center;
  gap: 0.5rem;
}
.feedback-media video, .feedback-media img {
  max-width: 100px;
  border-radius: var(--radius-sm);
}
.feedback-quote {
  font-style: italic;
  color: var(--text-secondary);
}
.edit-media-inputs {
  margin-top: 0.5rem;
  display: flex;
  gap: 0.5rem;
}
.customer-page-pill {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  padding: 0.25rem 0.6rem;
  border-radius: 999px;
  border: 1px solid var(--border-color);
  background: var(--bg-secondary);
  font-size: 0.76rem;
  font-weight: 500;
  color: var(--text-secondary);
  cursor: pointer;
  user-select: none;
  transition: all 0.15s ease;
}
.customer-page-pill input {
  accent-color: var(--accent-cyan);
  cursor: pointer;
}
.customer-page-pill.is-checked {
  border-color: var(--accent-cyan);
  background: rgba(6, 182, 212, 0.12);
  color: var(--text-primary);
  font-weight: 600;
}

/* Responsive Styles */
@media (max-width: 768px) {
  .feedback-table th, .feedback-table td {
    padding: 0.5rem;
    font-size: 14px;
  }
  .feedback-media video, .feedback-media img {
    max-width: 80px;
  }
}
</style>
