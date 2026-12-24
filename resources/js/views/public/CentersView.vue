<template>
  <div>
    <section class="section">
      <div class="container">
        <div class="section-title"><h2>Doorstep <span class="text-gradient">Centers</span></h2><p>Find a Cleanatdoorstep center near you.</p></div>
        <div v-if="loading" class="text-center text-muted" style="padding:3rem">Loading centers...</div>
        <div v-else>
          <div class="grid grid-3 gap-3">
            <div v-for="c in centers" :key="c.id" class="glass-card">
              <div style="font-size:2.5rem;margin-bottom:0.75rem">📍</div>
              <h4>{{ c.center_name }}</h4>
              <div class="flex items-center gap-1" style="margin-top:0.75rem" v-if="c.city">
                <span class="badge badge-cyan">{{ c.city }}</span>
              </div>
            </div>
          </div>
          <div v-if="centers.length === 0" class="empty-state"><div class="empty-icon">🗺️</div><p>No active centers found.</p></div>
        </div>
        <div class="text-center" style="margin-top:3rem">
          <p class="text-muted" style="margin-bottom:1rem">Want to open a center in your city?</p>
          <router-link to="/become-partner" class="btn btn-primary">Become a Franchise Partner</router-link>
        </div>

        <div style="margin-top:4rem">
          <div class="section-title"><h2>Outlet <span class="text-gradient">Center</span></h2><p>Find a Cleanatdoorstep outlet center near you.</p></div>
          <div v-if="loading" class="text-center text-muted" style="padding:3rem">Loading outlet centers...</div>
          <div v-else>
            <div class="grid grid-3 gap-3">
              <div v-for="o in outletCenters" :key="o.id" class="glass-card">
                <div style="font-size:2.5rem;margin-bottom:0.75rem">📍</div>
                <h4>{{ o.outlet_location }}</h4>
                <div class="flex items-center gap-1" style="margin-top:0.75rem" v-if="o.outlet_address">
                  <span class="badge badge-cyan">{{ o.outlet_address }}</span>
                </div>
              </div>
            </div>
            <div v-if="outletCenters.length === 0" class="empty-state"><div class="empty-icon">🗺️</div><p>No active outlet centers found.</p></div>
          </div>
        </div>
      </div>
    </section>
  </div>
</template>
<script>
import axios from 'axios';
export default {
  name: 'CentersView',
  data() { return { centers: [], outletCenters: [], loading: true }; },
  async mounted() {
    try {
      const [centersRes, outletRes] = await Promise.all([
        axios.get('/api/centers'),
        axios.get('/api/outlet-centers'),
      ]);
      this.centers = centersRes.data;
      this.outletCenters = outletRes.data;
    } catch (e) { console.error(e); }
    this.loading = false;
  },
};
</script>
