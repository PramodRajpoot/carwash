<template>
  <div>
    <div class="dash-header flex justify-between items-center">
      <div>
        <h1>Gallery Management</h1>
        <p class="text-muted">Upload gallery images and choose where you want each image to appear.</p>
      </div>
    </div>

    <div class="grid gap-3" style="margin-bottom: 2rem;">
      <div class="glass-card">
        <h4 style="margin-bottom:1rem">Upload Gallery Image</h4>
        <form @submit.prevent="uploadImage" style="display:flex; flex-direction:column; gap:1rem;">
          <div class="grid gap-2" style="grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));">
            <div>
              <label class="text-muted" style="font-size: 0.78rem; font-weight: 600; display:block; margin-bottom: 0.35rem;">Image *</label>
              <input type="file" ref="galleryInput" @change="handleFileChange" accept="image/*" class="form-input" required />
            </div>
            <div>
              <label class="text-muted" style="font-size: 0.78rem; font-weight: 600; display:block; margin-bottom: 0.35rem;">Caption (Optional)</label>
              <input type="text" v-model="newCaption" class="form-input" placeholder="e.g. Ceramic Coating Bay" maxlength="255" />
            </div>
            <div>
              <label class="text-muted" style="font-size: 0.78rem; font-weight: 600; display:block; margin-bottom: 0.35rem;">Location (Optional)</label>
              <input type="text" v-model="newLocation" class="form-input" placeholder="e.g. Shahdara, Delhi" maxlength="255" />
            </div>
          </div>

          <div v-if="previewUrl" style="max-width: 240px;">
            <img :src="previewUrl" alt="Preview" style="width: 100%; height: 140px; object-fit: cover; border-radius: var(--radius-sm); border: 1px solid var(--border-color);" />
          </div>

          <div>
            <div class="text-muted" style="font-size: 0.82rem; font-weight: 600; margin-bottom: 0.45rem;">
              Where do you want to show this image? *
            </div>
            <div class="flex gap-3 items-center" style="flex-wrap: wrap;">
              <label
                v-for="pg in pageOptions"
                :key="'new-' + pg.key"
                class="gallery-page-pill"
                :class="{ 'is-checked': newPages.includes(pg.key) }"
              >
                <input type="checkbox" :value="pg.key" v-model="newPages" />
                <span>{{ pg.label }}</span>
              </label>
            </div>
            <p class="text-muted" style="font-size: 0.76rem; margin-top: 0.4rem; margin-bottom: 0;">
              Currently, the gallery section is displayed on the Outlet page only.
            </p>
          </div>

          <div v-if="uploadError" style="color: #ef4444; font-size: 0.85rem;">
            {{ uploadError }}
          </div>

          <div style="display:flex; justify-content:flex-end;">
            <button type="submit" class="btn btn-primary" :disabled="uploading">
              {{ uploading ? 'Uploading...' : '+ Upload Gallery Image' }}
            </button>
          </div>
        </form>
        <p class="text-muted" style="font-size: 0.8rem; margin-top: 0.75rem; margin-bottom: 0;">Supported formats: JPG, PNG, GIF, WEBP. Max size: 5MB. Caption and Location are optional.</p>
      </div>
    </div>

    <div class="glass-card">
      <h4 style="margin-bottom:1rem">Existing Gallery Images</h4>
      <div v-if="loading" class="text-center text-muted py-4">Loading gallery images...</div>
      <div v-else-if="images.length === 0" class="text-center text-muted py-4">No gallery images uploaded yet.</div>
      <div v-else class="grid grid-3 gap-3">
        <div v-for="item in images" :key="item.id" class="card" style="padding: 1rem; position: relative; display:flex; flex-direction:column; gap:0.85rem;">
          <img :src="item.image_path" :alt="item.caption || 'Gallery Image'" style="width:100%; height:170px; object-fit:cover; border-radius: var(--radius-sm);" />

          <div style="display:flex; flex-direction:column; gap:0.5rem;">
            <div>
              <label class="text-muted" style="font-size: 0.74rem; font-weight: 600;">Caption (Optional)</label>
              <input type="text" v-model="item.caption" @change="updateImage(item)" class="form-input" style="padding: 0.35rem 0.6rem; font-size: 0.85rem;" placeholder="Caption (Optional)" maxlength="255" />
            </div>
            <div>
              <label class="text-muted" style="font-size: 0.74rem; font-weight: 600;">Location (Optional)</label>
              <input type="text" v-model="item.location" @change="updateImage(item)" class="form-input" style="padding: 0.35rem 0.6rem; font-size: 0.85rem;" placeholder="Location (Optional)" maxlength="255" />
            </div>
          </div>

          <div style="border-top: 1px solid var(--border-color); padding-top: 0.75rem;">
            <div class="flex justify-between items-center" style="margin-bottom: 0.45rem;">
              <span class="text-muted" style="font-size: 0.78rem; font-weight: 600;">Show on Pages</span>
              <span v-if="savedId === item.id" style="font-size: 0.72rem; color: var(--accent-emerald); font-weight: 600;">✓ Saved</span>
            </div>
            <div class="flex gap-2" style="flex-wrap: wrap;">
              <label
                v-for="pg in pageOptions"
                :key="item.id + '-' + pg.key"
                class="gallery-page-pill"
                :class="{ 'is-checked': Array.isArray(item.pages) && item.pages.includes(pg.key) }"
              >
                <input
                  type="checkbox"
                  :checked="Array.isArray(item.pages) && item.pages.includes(pg.key)"
                  @change="togglePage(item, pg.key)"
                />
                <span>{{ pg.label }}</span>
              </label>
            </div>
            <p v-if="!item.pages || item.pages.length === 0" style="font-size: 0.74rem; color: var(--accent-amber); margin-top: 0.4rem; margin-bottom: 0;">
              No pages selected — this image is hidden on all pages.
            </p>
          </div>

          <div class="flex justify-between items-center" style="border-top: 1px solid var(--border-color); padding-top: 0.75rem;">
            <div>
              <label class="text-muted" style="font-size: 0.75rem;">Order</label>
              <input type="number" v-model.number="item.order" @change="updateImage(item)" class="form-input" style="width: 65px; padding: 0.25rem 0.5rem; height: 30px;" />
            </div>
            <div>
              <label style="display:flex; align-items:center; gap: 0.5rem; font-size: 0.85rem; cursor: pointer;">
                <input type="checkbox" v-model="item.is_active" @change="updateImage(item)" />
                Active
              </label>
            </div>
            <button @click="deleteImage(item.id)" class="btn btn-danger btn-sm" style="padding: 0.25rem 0.5rem;" title="Delete Image">
              🗑️
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import axios from 'axios';

const PAGE_OPTIONS = [
  { key: 'outlet', label: 'Outlet' },
  { key: 'home', label: 'Home' },
  { key: 'become_partner', label: 'Become Partner' },
];

export default {
  name: 'SuperAdminGallery',
  data() {
    return {
      images: [],
      loading: true,
      uploading: false,
      uploadError: '',
      selectedFile: null,
      previewUrl: '',
      newCaption: '',
      newLocation: '',
      pageOptions: PAGE_OPTIONS,
      newPages: ['outlet'],
      savedId: null,
      savedTimer: null,
    };
  },
  methods: {
    normalizeItem(item) {
      return {
        ...item,
        caption: item.caption || '',
        location: item.location || '',
        pages: Array.isArray(item.pages) ? item.pages : [],
      };
    },
    async fetchImages() {
      try {
        const { data } = await axios.get('/api/super-admin/gallery');
        this.images = Array.isArray(data) ? data.map(item => this.normalizeItem(item)) : [];
      } catch (error) {
        console.error('Failed to fetch gallery images:', error);
      } finally {
        this.loading = false;
      }
    },
    handleFileChange(event) {
      const file = event.target.files[0] || null;
      if (this.previewUrl) {
        URL.revokeObjectURL(this.previewUrl);
        this.previewUrl = '';
      }
      if (file && file.size > 5 * 1024 * 1024) {
        this.uploadError = 'Image size must be under 5MB.';
        event.target.value = '';
        this.selectedFile = null;
        return;
      }
      this.uploadError = '';
      this.selectedFile = file;
      if (file) {
        this.previewUrl = URL.createObjectURL(file);
      }
    },
    async uploadImage() {
      if (!this.selectedFile) return;
      if (!this.newPages.length) {
        this.uploadError = 'Please select where you want to show this image.';
        return;
      }

      this.uploadError = '';
      this.uploading = true;
      const formData = new FormData();
      formData.append('image', this.selectedFile);
      if (this.newCaption.trim()) {
        formData.append('caption', this.newCaption.trim());
      }
      if (this.newLocation.trim()) {
        formData.append('location', this.newLocation.trim());
      }
      this.newPages.forEach(pageKey => {
        formData.append('pages[]', pageKey);
      });

      try {
        await axios.post('/api/super-admin/gallery', formData, {
          headers: { 'Content-Type': 'multipart/form-data' },
        });
        this.selectedFile = null;
        if (this.previewUrl) {
          URL.revokeObjectURL(this.previewUrl);
          this.previewUrl = '';
        }
        if (this.$refs.galleryInput) this.$refs.galleryInput.value = '';
        this.newCaption = '';
        this.newLocation = '';
        this.newPages = ['outlet'];
        await this.fetchImages();
      } catch (error) {
        this.uploadError = error.response?.data?.message || 'Failed to upload gallery image.';
      } finally {
        this.uploading = false;
      }
    },
    async togglePage(item, pageKey) {
      const current = Array.isArray(item.pages) ? [...item.pages] : [];
      const idx = current.indexOf(pageKey);
      if (idx >= 0) {
        current.splice(idx, 1);
      } else {
        current.push(pageKey);
      }
      item.pages = current;
      await this.updateImage(item);
    },
    async updateImage(item) {
      try {
        const { data } = await axios.put(`/api/super-admin/gallery/${item.id}`, {
          caption: item.caption || '',
          location: item.location || '',
          order: item.order,
          is_active: item.is_active,
          pages: Array.isArray(item.pages) ? item.pages : [],
        });
        if (data?.gallery_image) {
          item.caption = data.gallery_image.caption || '';
          item.location = data.gallery_image.location || '';
          item.pages = Array.isArray(data.gallery_image.pages) ? data.gallery_image.pages : [];
        }
        this.savedId = item.id;
        if (this.savedTimer) clearTimeout(this.savedTimer);
        this.savedTimer = setTimeout(() => {
          this.savedId = null;
        }, 1800);
      } catch (error) {
        console.error('Failed to update gallery image:', error);
        alert(error.response?.data?.message || 'Failed to update gallery image');
      }
    },
    async deleteImage(id) {
      if (!confirm('Are you sure you want to delete this gallery image?')) return;
      try {
        await axios.delete(`/api/super-admin/gallery/${id}`);
        this.images = this.images.filter(img => img.id !== id);
      } catch (error) {
        console.error('Failed to delete gallery image:', error);
        alert('Failed to delete gallery image');
      }
    },
  },
  mounted() {
    this.fetchImages();
  },
  beforeUnmount() {
    if (this.savedTimer) clearTimeout(this.savedTimer);
    if (this.previewUrl) URL.revokeObjectURL(this.previewUrl);
  },
};
</script>

<style scoped>
.gallery-page-pill {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  padding: 0.3rem 0.65rem;
  border-radius: 999px;
  border: 1px solid var(--border-color);
  background: var(--bg-secondary);
  font-size: 0.78rem;
  font-weight: 500;
  color: var(--text-secondary);
  cursor: pointer;
  user-select: none;
  transition: all 0.15s ease;
}

.gallery-page-pill input {
  accent-color: var(--accent-cyan);
  cursor: pointer;
}

.gallery-page-pill.is-checked {
  border-color: var(--accent-cyan);
  background: rgba(6, 182, 212, 0.12);
  color: var(--text-primary);
  font-weight: 600;
}
</style>
