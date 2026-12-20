<template>
  <div>
    <div class="dash-header flex justify-between items-center">
      <div>
        <h1>Hero Banners Management</h1>
        <p class="text-muted">Manage the dynamic slider banners and choose which pages each banner appears on.</p>
      </div>
    </div>

    <div class="grid gap-3" style="margin-bottom: 2rem;">
      <div class="glass-card">
        <h4 style="margin-bottom:1rem">Upload New Banner</h4>
        <form @submit.prevent="uploadBanner" style="display:flex; flex-direction:column; gap:1rem;">
          <div class="flex gap-2 items-center" style="flex-wrap:wrap;">
            <input type="file" ref="bannerInput" @change="handleFileChange" accept="image/*" class="form-input" style="flex:1; min-width:220px;" required />
            <button type="submit" class="btn btn-primary" :disabled="uploading">
              {{ uploading ? 'Uploading...' : 'Upload Banner' }}
            </button>
          </div>
          <div>
            <div class="text-muted" style="font-size: 0.8rem; font-weight: 600; margin-bottom: 0.45rem;">
              Show on Pages:
            </div>
            <div class="flex gap-3 items-center" style="flex-wrap: wrap;">
              <label
                v-for="pg in pageOptions"
                :key="'new-' + pg.key"
                class="banner-page-pill"
                :class="{ 'is-checked': newBannerPages.includes(pg.key) }"
              >
                <input type="checkbox" :value="pg.key" v-model="newBannerPages" />
                <span>{{ pg.label }}</span>
              </label>
            </div>
          </div>
        </form>
        <p class="text-muted" style="font-size: 0.8rem; margin-top: 0.75rem;">Recommended size: 800x800px. Max size: 5MB.</p>
      </div>
    </div>

    <div class="glass-card">
      <h4 style="margin-bottom:1rem">Existing Banners</h4>
      <div v-if="loading" class="text-center text-muted py-4">Loading banners...</div>
      <div v-else-if="banners.length === 0" class="text-center text-muted py-4">No banners found.</div>
      <div v-else class="grid grid-3 gap-3">
        <div v-for="banner in banners" :key="banner.id" class="card" style="padding: 1rem; position: relative; display:flex; flex-direction:column; gap:0.85rem;">
          <img :src="banner.image_path" alt="Banner" style="width:100%; height:150px; object-fit:cover; border-radius: var(--radius-sm);" />

          <!-- Page Visibility Multi-Select -->
          <div style="border-top: 1px solid var(--border-color); padding-top: 0.75rem;">
            <div class="flex justify-between items-center" style="margin-bottom: 0.45rem;">
              <span class="text-muted" style="font-size: 0.78rem; font-weight: 600;">Display on Pages</span>
              <span v-if="savedBannerId === banner.id" style="font-size: 0.72rem; color: var(--accent-emerald); font-weight: 600;">✓ Saved</span>
            </div>
            <div class="flex gap-2" style="flex-wrap: wrap;">
              <label
                v-for="pg in pageOptions"
                :key="banner.id + '-' + pg.key"
                class="banner-page-pill"
                :class="{ 'is-checked': Array.isArray(banner.pages) && banner.pages.includes(pg.key) }"
              >
                <input
                  type="checkbox"
                  :checked="Array.isArray(banner.pages) && banner.pages.includes(pg.key)"
                  @change="toggleBannerPage(banner, pg.key)"
                />
                <span>{{ pg.label }}</span>
              </label>
            </div>
            <p v-if="!banner.pages || banner.pages.length === 0" style="font-size: 0.74rem; color: var(--accent-amber); margin-top: 0.4rem; margin-bottom: 0;">
              No pages selected — this banner is hidden on all pages.
            </p>
          </div>

          <div class="flex justify-between items-center" style="border-top: 1px solid var(--border-color); padding-top: 0.75rem;">
            <div>
              <label class="text-muted" style="font-size: 0.75rem;">Order</label>
              <input type="number" v-model.number="banner.order" @change="updateBanner(banner)" class="form-input" style="width: 60px; padding: 0.25rem 0.5rem; height: 30px;" />
            </div>
            <div>
              <label style="display:flex; align-items:center; gap: 0.5rem; font-size: 0.85rem; cursor: pointer;">
                <input type="checkbox" v-model="banner.is_active" @change="updateBanner(banner)" />
                Active
              </label>
            </div>
            <button @click="deleteBanner(banner.id)" class="btn btn-danger btn-sm" style="padding: 0.25rem 0.5rem;" title="Delete Banner">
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
  { key: 'home', label: 'Home' },
  { key: 'outlet', label: 'Outlet' },
  { key: 'become_partner', label: 'Become Partner' },
];

export default {
  name: 'SuperAdminBanners',
  data() {
    return {
      banners: [],
      loading: true,
      uploading: false,
      selectedFile: null,
      pageOptions: PAGE_OPTIONS,
      newBannerPages: PAGE_OPTIONS.map(p => p.key),
      savedBannerId: null,
      savedTimer: null,
    };
  },
  methods: {
    normalizeBanner(banner) {
      return {
        ...banner,
        pages: Array.isArray(banner.pages)
          ? banner.pages
          : PAGE_OPTIONS.map(p => p.key),
      };
    },
    async fetchBanners() {
      try {
        const { data } = await axios.get('/api/super-admin/banners');
        this.banners = Array.isArray(data) ? data.map(b => this.normalizeBanner(b)) : [];
      } catch (error) {
        console.error('Failed to fetch banners:', error);
      } finally {
        this.loading = false;
      }
    },
    handleFileChange(event) {
      this.selectedFile = event.target.files[0];
    },
    async uploadBanner() {
      if (!this.selectedFile) return;
      this.uploading = true;
      const formData = new FormData();
      formData.append('image', this.selectedFile);
      formData.append('pages_provided', '1');
      this.newBannerPages.forEach(pageKey => {
        formData.append('pages[]', pageKey);
      });

      try {
        await axios.post('/api/super-admin/banners', formData, {
          headers: { 'Content-Type': 'multipart/form-data' }
        });
        this.selectedFile = null;
        this.$refs.bannerInput.value = '';
        this.newBannerPages = PAGE_OPTIONS.map(p => p.key);
        await this.fetchBanners();
      } catch (error) {
        alert(error.response?.data?.message || 'Failed to upload banner');
      } finally {
        this.uploading = false;
      }
    },
    async toggleBannerPage(banner, pageKey) {
      const current = Array.isArray(banner.pages) ? [...banner.pages] : [];
      const idx = current.indexOf(pageKey);
      if (idx >= 0) {
        current.splice(idx, 1);
      } else {
        current.push(pageKey);
      }
      banner.pages = current;
      await this.updateBanner(banner);
    },
    async updateBanner(banner) {
      try {
        const { data } = await axios.put(`/api/super-admin/banners/${banner.id}`, {
          order: banner.order,
          is_active: banner.is_active,
          pages: Array.isArray(banner.pages) ? banner.pages : [],
        });
        if (data?.banner) {
          banner.pages = Array.isArray(data.banner.pages) ? data.banner.pages : [];
        }
        this.savedBannerId = banner.id;
        if (this.savedTimer) clearTimeout(this.savedTimer);
        this.savedTimer = setTimeout(() => {
          this.savedBannerId = null;
        }, 1800);
      } catch (error) {
        console.error('Failed to update banner:', error);
        alert('Failed to update banner settings');
      }
    },
    async deleteBanner(id) {
      if (!confirm('Are you sure you want to delete this banner?')) return;
      try {
        await axios.delete(`/api/super-admin/banners/${id}`);
        this.banners = this.banners.filter(b => b.id !== id);
      } catch (error) {
        console.error('Failed to delete banner:', error);
        alert('Failed to delete banner');
      }
    }
  },
  mounted() {
    this.fetchBanners();
  },
  beforeUnmount() {
    if (this.savedTimer) clearTimeout(this.savedTimer);
  },
};
</script>

<style scoped>
.banner-page-pill {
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

.banner-page-pill input {
  accent-color: var(--accent-cyan);
  cursor: pointer;
}

.banner-page-pill.is-checked {
  border-color: var(--accent-cyan);
  background: rgba(6, 182, 212, 0.12);
  color: var(--text-primary);
  font-weight: 600;
}
</style>
