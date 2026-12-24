<template>
  <div>
    <!-- Outlet Page Hero Slider -->
    <ResponsiveBannerSlider :banners="banners" :active-index="currentBannerIndex" label="Cleanatdoorstep outlet banners" @select="currentBannerIndex = $event" />

    <!-- Happy Customers -->
    <section class="section" style="background:var(--bg-secondary)" v-if="happyCustomers && happyCustomers.length > 0">
      <div class="container">
        <div class="section-title">
          <h2>Our <span class="text-gradient">Happy Customers</span></h2>
          <p>Hear Directly from Our Happy Customers</p>
        </div>

        <div class="cards-slider-container">
          <div ref="customerSlider" class="cards-slider-track" @scroll="onCustomerSliderScroll">
            <div
              v-for="(feedback, i) in happyCustomers"
              :key="feedback.id || i"
              class="card feedback-card happy-customer-card slider-card"
              @click="openVideoLightbox(feedback, 'customer')"
            >
              <div class="feedback-thumb">
                <img v-if="feedback.thumbnail_path" :src="formatMediaUrl(feedback.thumbnail_path)" class="feedback-thumb-img" loading="lazy" />
                <div v-else class="feedback-thumb-placeholder"></div>
                <div class="play-btn-overlay" v-if="feedback.video_path">
                  <div class="play-btn-circle">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="white"><polygon points="5,3 19,12 5,21"/></svg>
                  </div>
                </div>
              </div>
              <div style="padding:1.5rem">
                <h4 style="font-size:1.1rem;margin-bottom:0.25rem">{{ feedback.city ? feedback.city + ' Customer' : 'Happy Customer' }}</h4>
                <p class="text-muted" style="font-size:0.85rem">"{{ feedback.quote }}"</p>
              </div>
            </div>
          </div>
        </div>

        <div class="slider-dots" v-if="happyCustomers.length > 1">
          <span
            v-for="(_, dotIdx) in happyCustomers"
            :key="dotIdx"
            class="slider-dot"
            :class="{ active: customerActiveDot === dotIdx }"
            @click="scrollToCustomerCard(dotIdx)"
          ></span>
        </div>
      </div>
    </section>

    <!-- Why Cleanatdoorstep Outlet Section -->
    <section class="section" style="background: var(--bg-primary); padding: 4rem 0;">
      <div class="container">
        <div class="section-title text-center" style="margin-bottom: 3rem;">
          <span style="display: block; margin-bottom: 0.5rem; text-align: center; color: var(--accent-cyan); font-size: 0.8rem; font-weight: 700; letter-spacing: 1px; text-transform: uppercase;">CLEANATDOORSTEP OUTLET</span>
          <h2 style="font-size:2.5rem;font-weight:800;color:var(--text-primary);">A Dedicated Car Care Studio Built for Scale</h2>
          <p class="text-muted" style="margin-top:0.5rem; font-size:1.1rem;">Launch a high-footfall detailing &amp; wash outlet backed by India's fast-growing car care brand.</p>
        </div>

        <div class="grid grid-4 gap-3">
          <!-- Card 1 -->
          <div class="card" style="padding: 1.5rem; border-radius: 12px; border: 1px solid var(--border-color); box-shadow: var(--shadow-sm); background: var(--bg-card);">
            <div style="width: 48px; height: 48px; border-radius: 12px; background: linear-gradient(135deg, #0070c0 0%, #00b4ff 100%); color: #ffffff; display: flex; align-items: center; justify-content: center; margin-bottom: 1.25rem;">
              <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>
            </div>
            <h4 style="margin: 0 0 0.5rem 0; font-size: 1.1rem; font-weight: 700; color: var(--text-primary);">Walk-In Studio Format</h4>
            <p style="margin: 0; font-size: 0.9rem; color: var(--text-muted); line-height: 1.5;">Attract daily walk-ins and app-booked customers at a dedicated wash &amp; detailing bay.</p>
          </div>

          <!-- Card 2 -->
          <div class="card" style="padding: 1.5rem; border-radius: 12px; border: 1px solid var(--border-color); box-shadow: var(--shadow-sm); background: var(--bg-card);">
            <div style="width: 48px; height: 48px; border-radius: 12px; background: linear-gradient(135deg, #0070c0 0%, #00b4ff 100%); color: #ffffff; display: flex; align-items: center; justify-content: center; margin-bottom: 1.25rem;">
              <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="7" width="20" height="14" rx="2" ry="2"></rect><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"></path></svg>
            </div>
            <h4 style="margin: 0 0 0.5rem 0; font-size: 1.1rem; font-weight: 700; color: var(--text-primary);">Turnkey Bay Setup</h4>
            <p style="margin: 0; font-size: 0.9rem; color: var(--text-muted); line-height: 1.5;">Bay layout, machinery, steam units, foam systems, branding and SOPs — end to end.</p>
          </div>

          <!-- Card 3 -->
          <div class="card" style="padding: 1.5rem; border-radius: 12px; border: 1px solid var(--border-color); box-shadow: var(--shadow-sm); background: var(--bg-card);">
            <div style="width: 48px; height: 48px; border-radius: 12px; background: linear-gradient(135deg, #0070c0 0%, #00b4ff 100%); color: #ffffff; display: flex; align-items: center; justify-content: center; margin-bottom: 1.25rem;">
              <span style="font-weight: 700; font-size: 1.4rem;">₹</span>
            </div>
            <h4 style="margin: 0 0 0.5rem 0; font-size: 1.1rem; font-weight: 700; color: var(--text-primary);">High-Margin Detailing</h4>
            <p style="margin: 0; font-size: 0.9rem; color: var(--text-muted); line-height: 1.5;">Ceramic coating, PPF, rubbing &amp; polishing, deep interior spa and express washes.</p>
          </div>

          <!-- Card 4 -->
          <div class="card" style="padding: 1.5rem; border-radius: 12px; border: 1px solid var(--border-color); box-shadow: var(--shadow-sm); background: var(--bg-card);">
            <div style="width: 48px; height: 48px; border-radius: 12px; background: linear-gradient(135deg, #0070c0 0%, #00b4ff 100%); color: #ffffff; display: flex; align-items: center; justify-content: center; margin-bottom: 1.25rem;">
              <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4.5 16.5c-1.5 1.26-2 5-2 5s3.74-.5 5-2c.71-.84.7-2.13-.09-2.91a2.18 2.18 0 0 0-2.91-.09z"></path><path d="M12 15l-3-3a22 22 0 0 1 2-3.95A12.88 12.88 0 0 1 22 2c0 2.72-.78 7.5-6 11a22.35 22.35 0 0 1-4 2z"></path><path d="M9 12H4s.55-3.03 2-4c1.62-1.08 5 0 5 0"></path><path d="M12 15v5s3.03-.55 4-2c1.08-1.62 0-5 0-5"></path></svg>
            </div>
            <h4 style="margin: 0 0 0.5rem 0; font-size: 1.1rem; font-weight: 700; color: var(--text-primary);">Trusted Brand Power</h4>
            <p style="margin: 0; font-size: 0.9rem; color: var(--text-muted); line-height: 1.5;">Tap into Cleanatdoorstep's growing customer base, app leads &amp; central marketing.</p>
          </div>
        </div>
      </div>
    </section>

    <!-- Dynamic Outlet Services (shown when Outlet packages exist) -->
    <section v-if="outletPackages.length > 0" id="outlet-services" class="section" style="padding: 3.5rem 0 1rem 0;">
      <div class="container">
        <div class="section-title text-center" style="margin-bottom: 1.5rem;">
          <span style="display: block; margin-bottom: 0.5rem; text-align: center; color: var(--accent-cyan); font-size: 0.8rem; font-weight: 700; letter-spacing: 1px; text-transform: uppercase;">AT OUR STUDIOS</span>
          <h2 style="font-size:2.25rem;font-weight:800;color:var(--text-primary);">Featured <span class="text-gradient">Outlet Services</span></h2>
          <p class="text-muted" style="margin-top:0.5rem;">Specialized studio detailing &amp; treatment packages available at our outlets.</p>
        </div>

        <!-- Vehicle Category Filter Pills -->
        <div class="flex gap-2 justify-center" style="margin-bottom: 2rem; flex-wrap: wrap;">
          <button
            v-for="sub in outletSubFilters"
            :key="sub.value"
            type="button"
            class="btn btn-sm"
            :class="activeSubFilter === sub.value ? 'btn-primary' : 'btn-outline'"
            @click="activeSubFilter = sub.value"
          >
            {{ sub.label }}
          </button>
        </div>

        <div v-if="filteredOutletPackages.length > 0" class="grid grid-3 gap-3">
          <div
            v-for="pkg in paginatedOutletPackages"
            :key="pkg.id"
            class="glass-card"
            style="display: flex; flex-direction: column; justify-content: space-between; padding: 1.25rem;"
          >
            <div>
              <div class="flex justify-between items-center" style="margin-bottom: 0.5rem; flex-wrap: wrap; gap: 0.35rem;">
                <span class="badge badge-cyan">🚗 {{ formatServiceType(pkg) }}</span>
                <span class="badge badge-amber">🏪 Outlet</span>
              </div>
              <h4 style="margin-bottom: 0.4rem;">{{ pkg.name }}</h4>
              <div v-if="getFeatures(pkg.description).length > 0" class="features-box">
                <div v-for="(item, idx) in getFeatures(pkg.description)" :key="idx" class="feature-item-row">
                  <svg class="feature-check-icon" width="14" height="14" viewBox="0 0 20 20" fill="#10B981">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                  </svg>
                  <span class="feature-item-text">{{ item }}</span>
                </div>
              </div>
              <p v-else-if="pkg.description" class="text-muted" style="font-size: 0.85rem; line-height: 1.5; margin-bottom: 0.35rem;">
                {{ pkg.description }}
              </p>
            </div>

            <div style="margin-top: 0.5rem;">
              <div class="flex justify-between items-center" style="border-top: 1px solid var(--border-color); padding-top: 0.65rem; gap: 0.5rem;">
                <div>
                  <div v-if="pkg.show_starting_at" class="starting-at-label">STARTING AT</div>
                  <div style="display: flex; align-items: baseline; flex-wrap: wrap; gap: 0.25rem;">
                    <span style="font-size: 1.4rem; font-weight: 700; color: var(--accent-cyan); line-height: 1.15;">₹{{ pkg.price }}</span>
                    <span class="price-gst-label">/ +18% GST</span>
                  </div>
                </div>
                <button type="button" @click="showOutletCallModal(pkg)" class="btn btn-primary btn-sm" style="font-weight: 600; flex-shrink: 0;">
                  Book Outlet →
                </button>
              </div>
            </div>
          </div>
        </div>

        <div v-else class="empty-state" style="padding: 2.5rem 0;">
          <div class="empty-icon">📦</div>
          <p>No outlet services found for this selection.</p>
        </div>

        <!-- Pagination for Outlet Services -->
        <div v-if="totalOutletPages > 1" class="flex justify-between items-center pagination-container" style="margin-top: 1.75rem; padding: 1rem 0; border-top: 1px solid var(--border-color); flex-wrap: wrap; gap: 1rem;">
          <div class="text-muted" style="font-size: 0.85rem;">
            Showing {{ (currentPage - 1) * perPage + 1 }} to {{ Math.min(currentPage * perPage, filteredOutletPackages.length) }} of {{ filteredOutletPackages.length }} services
          </div>

          <div class="flex gap-1 items-center" style="flex-wrap: wrap;">
            <button
              type="button"
              class="btn btn-sm btn-outline"
              :disabled="currentPage === 1"
              @click="goToOutletPage(currentPage - 1)"
              style="padding: 0.35rem 0.75rem;"
            >
              ← Prev
            </button>

            <template v-for="page in totalOutletPages" :key="page">
              <button
                v-if="page === 1 || page === totalOutletPages || (page >= currentPage - 1 && page <= currentPage + 1)"
                type="button"
                class="btn btn-sm"
                :class="currentPage === page ? 'btn-primary' : 'btn-outline'"
                @click="goToOutletPage(page)"
                style="min-width: 34px; padding: 0.35rem 0.6rem; font-weight: 600;"
              >
                {{ page }}
              </button>
              <span
                v-else-if="page === currentPage - 2 || page === currentPage + 2"
                class="text-muted"
                style="padding: 0 0.25rem;"
              >
                ...
              </span>
            </template>

            <button
              type="button"
              class="btn btn-sm btn-outline"
              :disabled="currentPage === totalOutletPages"
              @click="goToOutletPage(currentPage + 1)"
              style="padding: 0.35rem 0.75rem;"
            >
              Next →
            </button>
          </div>
        </div>
      </div>
    </section>

    <!-- Outlet Gallery Section -->
    <section v-if="galleryImages.length > 0" id="outlet-gallery" class="section" style="background: var(--bg-secondary); padding: 4rem 0;">
      <div class="container">
        <div class="section-title text-center" style="margin-bottom: 2.5rem;">
          <span style="display: block; margin-bottom: 0.5rem; text-align: center; color: var(--accent-cyan); font-size: 0.8rem; font-weight: 700; letter-spacing: 1px; text-transform: uppercase;">OUR GALLERY</span>
          <h2 style="font-size:2.25rem;font-weight:800;color:var(--text-primary);">Outlet <span class="text-gradient">Gallery</span></h2>
          <p class="text-muted" style="margin-top:0.5rem;">Explore our detailing studios, equipment, and finished rides.</p>
        </div>

        <div class="grid grid-3 gap-3">
          <div
            v-for="item in galleryImages"
            :key="item.id"
            class="card gallery-card"
            @click="openGalleryLightbox(item)"
          >
            <div class="gallery-thumb">
              <img :src="formatMediaUrl(item.image_path)" :alt="item.caption || 'Outlet Gallery'" class="gallery-thumb-img" loading="lazy" />
            </div>
            <div v-if="item.caption || item.location" class="gallery-meta">
              <h4 v-if="item.caption" class="gallery-caption">{{ item.caption }}</h4>
              <p v-if="item.location" class="gallery-location">
                <span>📍</span>
                <span>{{ item.location }}</span>
              </p>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- 6 Steps Section -->
    <section class="section" style="padding: 4rem 0;">
      <div class="container">
        <div class="section-title text-center" style="margin-bottom: 3.5rem;">
          <span style="display: block; margin-bottom: 0.5rem; text-align: center; color: var(--accent-cyan); font-size: 0.8rem; font-weight: 700; letter-spacing: 1px; text-transform: uppercase;">HOW IT WORKS</span>
          <h2 style="font-size:2.5rem;font-weight:800;color:var(--text-primary);">Launch Your Outlet in 6 Steps</h2>
        </div>

        <div class="grid grid-3 gap-3">
          <!-- Step 1 -->
          <div class="card" style="padding: 1.5rem; padding-top: 2rem; border-radius: 12px; border: 1px solid var(--border-color); box-shadow: var(--shadow-sm); background: var(--bg-card); position: relative; margin-top: 0.5rem;">
            <div style="position: absolute; top: -16px; left: 1.5rem; width: 32px; height: 32px; background: var(--gradient-btn); box-shadow: 0 4px 10px rgba(0, 180, 255, 0.35); color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 0.9rem;">1</div>
            <h4 style="margin: 0 0 0.5rem 0; font-size: 1.1rem; font-weight: 700; color: var(--text-primary);">Submit Outlet Enquiry</h4>
            <p style="margin: 0; font-size: 0.9rem; color: var(--text-muted); line-height: 1.5;">Share your city, contact details, and preferred outlet space.</p>
          </div>

          <!-- Step 2 -->
          <div class="card" style="padding: 1.5rem; padding-top: 2rem; border-radius: 12px; border: 1px solid var(--border-color); box-shadow: var(--shadow-sm); background: var(--bg-card); position: relative; margin-top: 0.5rem;">
            <div style="position: absolute; top: -16px; left: 1.5rem; width: 32px; height: 32px; background: var(--gradient-btn); box-shadow: 0 4px 10px rgba(0, 180, 255, 0.35); color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 0.9rem;">2</div>
            <h4 style="margin: 0 0 0.5rem 0; font-size: 1.1rem; font-weight: 700; color: var(--text-primary);">Consultation &amp; Format</h4>
            <p style="margin: 0; font-size: 0.9rem; color: var(--text-muted); line-height: 1.5;">Our outlet expansion team discusses studio formats and projected ROI.</p>
          </div>

          <!-- Step 3 -->
          <div class="card" style="padding: 1.5rem; padding-top: 2rem; border-radius: 12px; border: 1px solid var(--border-color); box-shadow: var(--shadow-sm); background: var(--bg-card); position: relative; margin-top: 0.5rem;">
            <div style="position: absolute; top: -16px; left: 1.5rem; width: 32px; height: 32px; background: var(--gradient-btn); box-shadow: 0 4px 10px rgba(0, 180, 255, 0.35); color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 0.9rem;">3</div>
            <h4 style="margin: 0 0 0.5rem 0; font-size: 1.1rem; font-weight: 700; color: var(--text-primary);">Site &amp; Bay Review</h4>
            <p style="margin: 0; font-size: 0.9rem; color: var(--text-muted); line-height: 1.5;">We evaluate frontage, vehicle access, drainage, water and power setup.</p>
          </div>

          <!-- Step 4 -->
          <div class="card" style="padding: 1.5rem; padding-top: 2rem; border-radius: 12px; border: 1px solid var(--border-color); box-shadow: var(--shadow-sm); background: var(--bg-card); position: relative; margin-top: 0.5rem;">
            <div style="position: absolute; top: -16px; left: 1.5rem; width: 32px; height: 32px; background: var(--gradient-btn); box-shadow: 0 4px 10px rgba(0, 180, 255, 0.35); color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 0.9rem;">4</div>
            <h4 style="margin: 0 0 0.5rem 0; font-size: 1.1rem; font-weight: 700; color: var(--text-primary);">Agreement &amp; Onboarding</h4>
            <p style="margin: 0; font-size: 0.9rem; color: var(--text-muted); line-height: 1.5;">Sign the outlet agreement and lock in your territory rights.</p>
          </div>

          <!-- Step 5 -->
          <div class="card" style="padding: 1.5rem; padding-top: 2rem; border-radius: 12px; border: 1px solid var(--border-color); box-shadow: var(--shadow-sm); background: var(--bg-card); position: relative; margin-top: 0.5rem;">
            <div style="position: absolute; top: -16px; left: 1.5rem; width: 32px; height: 32px; background: var(--gradient-btn); box-shadow: 0 4px 10px rgba(0, 180, 255, 0.35); color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 0.9rem;">5</div>
            <h4 style="margin: 0 0 0.5rem 0; font-size: 1.1rem; font-weight: 700; color: var(--text-primary);">Bay Setup &amp; Training</h4>
            <p style="margin: 0; font-size: 0.9rem; color: var(--text-muted); line-height: 1.5;">Complete equipment installation, branding and staff detailing training.</p>
          </div>

          <!-- Step 6 -->
          <div class="card" style="padding: 1.5rem; padding-top: 2rem; border-radius: 12px; border: 1px solid var(--border-color); box-shadow: var(--shadow-sm); background: var(--bg-card); position: relative; margin-top: 0.5rem;">
            <div style="position: absolute; top: -16px; left: 1.5rem; width: 32px; height: 32px; background: var(--gradient-btn); box-shadow: 0 4px 10px rgba(0, 180, 255, 0.35); color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 0.9rem;">6</div>
            <h4 style="margin: 0 0 0.5rem 0; font-size: 1.1rem; font-weight: 700; color: var(--text-primary);">Outlet Launch</h4>
            <p style="margin: 0; font-size: 0.9rem; color: var(--text-muted); line-height: 1.5;">Open your doors to walk-in customers and app bookings.</p>
          </div>
        </div>
      </div>
    </section>

    <!-- Outlet Enquiry Form Section -->
    <section class="section" id="outlet-enquiry">
      <div class="container" style="max-width:700px">
        <div class="section-title">
          <h2>Open a <span class="text-gradient">Cleanatdoorstep Outlet</span></h2>
          <p>Bring India's fastest-growing car wash &amp; detailing studio to your neighborhood.</p>
        </div>

        <div class="glass-card">
          <!-- Success State -->
          <div v-if="submitted" style="text-align:center;padding:2rem 1rem">
            <div style="font-size:4rem;margin-bottom:1rem">🏪</div>
            <h3 style="margin-bottom:0.5rem;color:var(--accent-emerald)">Outlet Enquiry Submitted!</h3>
            <p class="text-muted" style="line-height:1.7;margin-bottom:1.5rem">
              Thank you <strong>{{ form.name }}</strong>! Your outlet enquiry has been received.<br>
              Our outlet expansion team will contact you at <strong>{{ form.phone }}</strong> within <strong>48 hours</strong>.
            </p>
            <div style="background:var(--bg-secondary);border-radius:var(--radius-md);padding:1rem;font-size:0.85rem;color:var(--text-muted);margin-bottom:1.5rem">
              📧 A confirmation has been recorded for <strong>{{ form.email }}</strong>
            </div>
            <button class="btn btn-outline" @click="submitted = false; form = emptyForm()">Submit Another Enquiry</button>
          </div>

          <!-- Form -->
          <form v-else @submit.prevent="submit">
            <div class="grid grid-2 gap-2" style="margin-bottom:0.75rem">
              <div>
                <label class="text-muted" style="font-size:0.85rem;display:block;margin-bottom:0.25rem">Full Name *</label>
                <input v-model="form.name" type="text" class="form-input" placeholder="Rajesh Kumar" required />
              </div>
              <div>
                <label class="text-muted" style="font-size:0.85rem;display:block;margin-bottom:0.25rem">Email *</label>
                <input v-model="form.email" type="email" class="form-input" placeholder="rajesh@email.com" required />
              </div>
              <div>
                <label class="text-muted" style="font-size:0.85rem;display:block;margin-bottom:0.25rem">Phone *</label>
                <input v-model="form.phone" type="tel" class="form-input" placeholder="9876543210" required />
              </div>
              <div>
                <label class="text-muted" style="font-size:0.85rem;display:block;margin-bottom:0.25rem">City *</label>
                <input v-model="form.city" type="text" class="form-input" placeholder="Mumbai, Delhi, Pune…" required />
              </div>
            </div>

            <div class="grid grid-2 gap-2" style="margin-bottom:0.75rem">
              <div>
                <label class="text-muted" style="font-size:0.85rem;display:block;margin-bottom:0.25rem">Investment Budget</label>
                <select v-model="form.budget" class="form-input">
                  <option value="">Select Budget Range</option>
                  <option>₹5-10 Lakhs</option>
                  <option>₹10-20 Lakhs</option>
                  <option>₹20-35 Lakhs</option>
                  <option>₹35+ Lakhs</option>
                </select>
              </div>
              <div>
                <label class="text-muted" style="font-size:0.85rem;display:block;margin-bottom:0.25rem">Available Outlet Space</label>
                <select v-model="form.space" class="form-input">
                  <option value="">Select Space Size</option>
                  <option>Under 500 sq ft</option>
                  <option>500 - 1,000 sq ft</option>
                  <option>1,000 - 2,000 sq ft</option>
                  <option>2,000+ sq ft</option>
                </select>
              </div>
            </div>

            <div style="margin-bottom:1rem">
              <label class="text-muted" style="font-size:0.85rem;display:block;margin-bottom:0.25rem">Location &amp; Outlet Details</label>
              <textarea v-model="form.message" class="form-input" rows="4" placeholder="Tell us about your proposed outlet location, parking availability, or existing automotive business…" style="resize:vertical"></textarea>
            </div>

            <div v-if="error" style="color:#ef4444;font-size:0.85rem;margin-bottom:0.75rem;padding:0.75rem;background:rgba(239,68,68,0.08);border-radius:var(--radius-sm)">
              ⚠️ {{ error }}
            </div>

            <button type="submit" class="btn btn-primary w-full" :disabled="submitting" style="font-size:1rem;padding:0.85rem">
              {{ submitting ? 'Submitting Enquiry…' : '🏪 Submit Outlet Enquiry' }}
            </button>
          </form>
        </div>
      </div>
    </section>

    <!-- What We Provide Section -->
    <section class="section" style="background: var(--bg-secondary); padding: 4rem 0;">
      <div class="container">
        <div class="section-title text-center" style="margin-bottom: 3rem;">
          <span style="display: block; margin-bottom: 0.5rem; text-align: center; color: var(--accent-cyan); font-size: 0.8rem; font-weight: 700; letter-spacing: 1px; text-transform: uppercase;">WHAT WE PROVIDE</span>
          <h2 style="font-size:2.5rem;font-weight:800;color:var(--text-primary);">End-to-End Outlet Support</h2>
        </div>

        <div class="grid grid-3 gap-3">
          <div v-for="(item, idx) in supportItems" :key="idx" class="card" style="padding: 1.25rem; border-radius: 12px; border: 1px solid var(--border-color); box-shadow: var(--shadow-sm); background: var(--bg-card); display: flex; align-items: flex-start; gap: 1rem;">
            <svg style="color: #10b981; flex-shrink: 0; margin-top: 0.1rem;" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
            <div>
              <h4 style="margin: 0 0 0.25rem 0; font-size: 1rem; font-weight: 700; color: var(--text-primary);">{{ item.title }}</h4>
              <p style="margin: 0; font-size: 0.85rem; color: var(--text-muted); line-height: 1.4;">{{ item.description }}</p>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Partners' Valuable Feedback -->
    <section v-if="partnerFeedback.length" class="section" style="background:var(--bg-primary);padding:4rem 0">
      <div class="container">
        <div class="section-header-centered">
          <div class="section-title text-center" style="margin-bottom:0;">
            <span style="display:block;margin-bottom:0.5rem;text-align:center;color:var(--accent-cyan);font-size:0.8rem;font-weight:700;letter-spacing:1px;text-transform:uppercase">PARTNER TESTIMONIALS</span>
            <h2 style="font-size:2.5rem;font-weight:800;color:var(--text-primary);">Our Partners' <span class="text-gradient">Valuable Feedback</span></h2>
            <p class="text-muted" style="margin-top:0.5rem;">Hear directly from our franchise partners.</p>
          </div>
          <div class="slider-nav-btns" v-if="partnerFeedback.length > 1">
            <button class="slider-arrow-btn" @click="scrollSlider(-1)" aria-label="Previous Partner Feedback">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"></polyline></svg>
            </button>
            <button class="slider-arrow-btn" @click="scrollSlider(1)" aria-label="Next Partner Feedback">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"></polyline></svg>
            </button>
          </div>
        </div>

        <div class="cards-slider-container">
          <div ref="feedbackSlider" class="cards-slider-track" @scroll="onSliderScroll">
            <div
              v-for="feedback in partnerFeedback"
              :key="feedback.id"
              class="card feedback-card slider-card"
              style="padding:0;overflow:hidden;cursor:pointer"
              @click="openVideoLightbox(feedback, 'partner')"
            >
              <div class="feedback-thumb">
                <img v-if="feedback.thumbnail_path" :src="formatMediaUrl(feedback.thumbnail_path)" class="feedback-thumb-img" loading="lazy" />
                <div v-else class="feedback-thumb-placeholder"></div>
                <div class="play-btn-overlay" v-if="feedback.video_path">
                  <div class="play-btn-circle">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="white"><polygon points="5,3 19,12 5,21"/></svg>
                  </div>
                </div>
              </div>
              <div style="padding:1.25rem">
                <h4>{{ feedback.name || 'Cleanatdoorstep Partner' }}</h4>
                <p v-if="feedback.city" class="text-muted text-sm">{{ feedback.city }}</p>
                <p class="text-muted" style="font-style:italic">"{{ feedback.quote }}"</p>
              </div>
            </div>
          </div>
        </div>

        <div class="slider-dots" v-if="partnerFeedback.length > 1">
          <span
            v-for="(_, dotIdx) in partnerFeedback"
            :key="dotIdx"
            class="slider-dot"
            :class="{ active: currentFeedbackIndex === dotIdx }"
            @click="scrollToCard(dotIdx)"
          ></span>
        </div>
      </div>
    </section>

    <!-- Video Lightbox Modal -->
    <transition name="lightbox">
      <div v-if="lightboxOpen" class="video-lightbox-overlay" @click.self="closeLightbox">
        <div class="lightbox-particle lightbox-particle-1"></div>
        <div class="lightbox-particle lightbox-particle-2"></div>
        <div class="lightbox-particle lightbox-particle-3"></div>

        <div class="video-lightbox-content">
          <div class="lightbox-glow"></div>

          <button class="lightbox-close-btn" @click="closeLightbox" aria-label="Close video">
            <svg width="14" height="14" viewBox="0 0 14 14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="1" y1="1" x2="13" y2="13"/><line x1="13" y1="1" x2="1" y2="13"/></svg>
          </button>

          <div class="lightbox-video-wrapper">
            <video
              v-if="lightboxFeedback && lightboxFeedback.video_path"
              :key="lightboxFeedback.id ? String(lightboxFeedback.id) + (lightboxFeedback.video_path || '') : lightboxFeedback.video_path"
              ref="lightboxVideo"
              :src="formatMediaUrl(lightboxFeedback.video_path)"
              :poster="formatMediaUrl(lightboxFeedback.thumbnail_path)"
              controls
              autoplay
              playsinline
              preload="auto"
              class="lightbox-video"
            >
              <source :src="formatMediaUrl(lightboxFeedback.video_path)" type="video/mp4">
              Your browser does not support the video tag.
            </video>
            <div v-else class="lightbox-no-video">
              <img v-if="lightboxFeedback && lightboxFeedback.thumbnail_path" :src="formatMediaUrl(lightboxFeedback.thumbnail_path)" style="width:100%;height:100%;object-fit:cover;" />
              <p v-else class="text-muted" style="text-align:center;padding:3rem;">No video available</p>
            </div>
          </div>

          <div v-if="lightboxFeedback" class="lightbox-info">
            <div class="lightbox-info-inner">
              <div v-if="lightboxFeedback.city" class="lightbox-partner-badge">
                <span class="lightbox-badge-icon">📍</span>
                <span>{{ lightboxFeedback.city }}</span>
              </div>
              <h4 class="lightbox-title">{{ lightboxFeedback.name || (lightboxFeedback.city ? lightboxFeedback.city + (lightboxSource === 'customer' ? ' Customer' : ' Partner') : (lightboxSource === 'customer' ? 'Customer Feedback' : 'Partner Feedback')) }}</h4>
              <p class="lightbox-quote">"{{ lightboxFeedback.quote }}"</p>
            </div>
          </div>
        </div>
      </div>
    </transition>

    <!-- Gallery Image Lightbox Modal -->
    <transition name="lightbox">
      <div v-if="galleryLightboxOpen && galleryLightboxItem" class="video-lightbox-overlay" @click.self="closeGalleryLightbox">
        <div class="video-lightbox-content gallery-lightbox-content">
          <button class="lightbox-close-btn" @click="closeGalleryLightbox" aria-label="Close image">
            <svg width="14" height="14" viewBox="0 0 14 14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="1" y1="1" x2="13" y2="13"/><line x1="13" y1="1" x2="1" y2="13"/></svg>
          </button>

          <div class="gallery-lightbox-img-wrap">
            <img :src="formatMediaUrl(galleryLightboxItem.image_path)" :alt="galleryLightboxItem.caption || 'Outlet Gallery'" class="gallery-lightbox-img" />
          </div>

          <div v-if="galleryLightboxItem.caption || galleryLightboxItem.location" class="lightbox-info">
            <div class="lightbox-info-inner">
              <div v-if="galleryLightboxItem.location" class="lightbox-partner-badge">
                <span class="lightbox-badge-icon">📍</span>
                <span>{{ galleryLightboxItem.location }}</span>
              </div>
              <h4 v-if="galleryLightboxItem.caption" class="lightbox-title">{{ galleryLightboxItem.caption }}</h4>
            </div>
          </div>
        </div>
      </div>
    </transition>
  </div>
</template>

<script>
import ResponsiveBannerSlider from '@/components/ResponsiveBannerSlider.vue';
import axios from 'axios';
import Swal from 'sweetalert2';
import {
  isOutletService as checkOutletService,
  formatVehicleType,
  resolveServiceTypeName,
  buildSubFilters,
  matchesSubFilter,
  getPackageFeatures,
} from '@/utils/serviceFilters';

export default {
  name: 'OutletView',
  components: { ResponsiveBannerSlider },
  data() {
    return {
      submitted: false,
      submitting: false,
      error: '',
      form: this.emptyForm(),
      banners: [],
      currentBannerIndex: 0,
      packages: [],
      categories: [],
      serviceTypes: [],
      activeSubFilter: 'all',
      currentPage: 1,
      perPage: 6,
      happyCustomers: [],
      customerActiveDot: 0,
      customerSliderTimer: null,
      galleryImages: [],
      galleryLightboxOpen: false,
      galleryLightboxItem: null,
      partnerFeedback: [],
      currentFeedbackIndex: 0,
      lightboxOpen: false,
      lightboxFeedback: null,
      lightboxSource: 'partner',
      supportItems: [
        { title: 'Outlet Bay Layout & Design', description: 'Complete architectural guidance for wash & detailing bays.' },
        { title: 'Studio Machinery & Tools', description: 'Company-approved pressure washers, steam units & polishers.' },
        { title: 'Detailing Chemicals & Coatings', description: 'Consistent supply of ceramic coatings, foams & car care solutions.' },
        { title: 'Staff Hiring Assistance', description: 'Support in recruiting skilled washers and detailing technicians.' },
        { title: 'Technical & SOP Training', description: 'Hands-on training for you and your outlet team.' },
        { title: 'App & Booking Integration', description: 'Manage outlet slots, walk-ins & digital bookings seamlessly.' },
        { title: 'Branding & Facade Kits', description: 'Signage, uniforms, boards and in-outlet branding materials.' },
        { title: 'Local & Digital Lead Generation', description: 'Targeted campaigns and app visibility for your outlet.' },
        { title: 'Ongoing Business Guidance', description: 'Regular performance reviews and growth strategy support.' },
      ],
    };
  },
  watch: {
    '$route.query': {
      handler() {
        this.applyRouteQuery();
      },
      deep: true,
    },
    activeSubFilter() {
      this.currentPage = 1;
    },
    outletSubFilters(newFilters) {
      if (this.activeSubFilter !== 'all') {
        const exists = newFilters.some(
          f => (f.value || '').toLowerCase() === this.activeSubFilter.toLowerCase()
        );
        if (!exists) {
          this.activeSubFilter = 'all';
        }
      }
    },
    totalOutletPages(newTotal) {
      if (this.currentPage > newTotal) {
        this.currentPage = newTotal;
      }
    },
  },
  computed: {
    outletPackages() {
      return this.packages
        .filter(p => !p.is_addon && this.isOutletService(p))
        .sort((a, b) => Number(b.id) - Number(a.id));
    },
    outletSubFilters() {
      return buildSubFilters(this.outletPackages, this.serviceTypes, 'All Vehicles', formatVehicleType);
    },
    filteredOutletPackages() {
      return this.outletPackages.filter(p => matchesSubFilter(p, this.activeSubFilter));
    },
    totalOutletPages() {
      return Math.ceil(this.filteredOutletPackages.length / this.perPage) || 1;
    },
    paginatedOutletPackages() {
      const start = (this.currentPage - 1) * this.perPage;
      return this.filteredOutletPackages.slice(start, start + this.perPage);
    },
  },
  methods: {
    formatMediaUrl(url) {
      if (!url || typeof url !== 'string') return '';
      if (
        url.startsWith('http://carwash.local') ||
        url.startsWith('https://carwash.local') ||
        url.startsWith('http://localhost') ||
        url.startsWith('https://localhost')
      ) {
        try {
          const parsed = new URL(url);
          return parsed.pathname;
        } catch (e) {}
      }
      if (!url.startsWith('http://') && !url.startsWith('https://') && !url.startsWith('/')) {
        return '/' + url;
      }
      return url;
    },
    emptyForm() {
      return { name: '', email: '', phone: '', city: '', budget: '', space: '', message: '', latitude: null, longitude: null };
    },
    isOutletService(pkg) {
      return checkOutletService(pkg, this.categories);
    },
    formatServiceType(pkg) {
      if (!pkg) return '';
      return resolveServiceTypeName(pkg.vehicle_type || 'Vehicle', this.serviceTypes, formatVehicleType);
    },
    formatVehicleType(vt) {
      return formatVehicleType(vt);
    },
    getFeatures(desc) {
      return getPackageFeatures(desc);
    },
    applyRouteQuery() {
      if (this.$route.query.vehicle) {
        const veh = String(this.$route.query.vehicle).toLowerCase();
        const match = this.outletSubFilters.find(f => (f.value || '').toLowerCase() === veh);
        this.activeSubFilter = match ? match.value : 'all';
      } else {
        this.activeSubFilter = 'all';
      }
    },
    escapeHtml(str) {
      return String(str || '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
    },
    showOutletCallModal(pkg) {
      const safeName = this.escapeHtml(pkg?.name || 'Outlet Service');
      const priceText = pkg?.price !== undefined && pkg?.price !== null ? `₹${pkg.price} / +18% GST` : '';
      Swal.fire({
        title: 'Book Outlet Service',
        html: `
          <div style="text-align: center; font-size: 0.95rem; line-height: 1.6;">
            <p style="margin-bottom: 0.85rem;">
              For <strong>${safeName}</strong>${priceText ? ` (<strong>${priceText}</strong>)` : ''}, please call us to book your outlet slot:
            </p>
            <a href="tel:+919910226873" style="display: inline-block; padding: 0.65rem 1.25rem; border-radius: 9999px; background: rgba(14, 165, 233, 0.12); border: 1px solid rgba(14, 165, 233, 0.35); color: #0ea5e9; font-weight: 800; font-size: 1.15rem; text-decoration: none;">
              📞 +91 99102 26873
            </a>
          </div>
        `,
        icon: 'info',
        showCancelButton: true,
        confirmButtonColor: '#0099ff',
        cancelButtonColor: '#6b7280',
        confirmButtonText: '📞 Call +91 99102 26873',
        cancelButtonText: 'Close',
      }).then((result) => {
        if (result.isConfirmed) {
          window.location.href = 'tel:+919910226873';
        }
      });
    },
    async submit() {
      this.error = '';
      this.submitting = true;

      const parts = ['[Outlet Inquiry]'];
      if (this.form.space) parts.push(`Space: ${this.form.space}`);
      if (this.form.message && this.form.message.trim()) parts.push(this.form.message.trim());

      const payload = {
        name: this.form.name,
        email: this.form.email,
        phone: this.form.phone,
        city: this.form.city,
        budget: this.form.budget,
        message: parts.join(' | ').slice(0, 2000),
        latitude: this.form.latitude,
        longitude: this.form.longitude,
      };

      const doSubmit = async () => {
        try {
          await axios.post('/api/partner/apply', payload);
          this.submitted = true;
        } catch (e) {
          const msg = e.response?.data?.message;
          this.error = msg || 'Submission failed. Please try again.';
        } finally {
          this.submitting = false;
        }
      };

      if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(
          (position) => {
            payload.latitude = position.coords.latitude;
            payload.longitude = position.coords.longitude;
            doSubmit();
          },
          () => {
            doSubmit();
          },
          { timeout: 5000 }
        );
      } else {
        doSubmit();
      }
    },
    scrollSlider(direction) {
      const container = this.$refs.feedbackSlider;
      if (!container) return;
      const card = container.querySelector('.slider-card');
      const cardWidth = card ? card.offsetWidth + 24 : 340;
      container.scrollBy({ left: direction * cardWidth, behavior: 'smooth' });
    },
    scrollToCard(index) {
      const container = this.$refs.feedbackSlider;
      if (!container) return;
      const cards = container.querySelectorAll('.slider-card');
      if (cards[index]) {
        cards[index].scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'start' });
      }
    },
    onSliderScroll() {
      const container = this.$refs.feedbackSlider;
      if (!container) return;
      const card = container.querySelector('.slider-card');
      const cardWidth = card ? card.offsetWidth + 24 : 340;
      this.currentFeedbackIndex = Math.max(0, Math.min(this.partnerFeedback.length - 1, Math.round(container.scrollLeft / cardWidth)));
    },
    scrollToCustomerCard(index) {
      const container = this.$refs.customerSlider;
      if (!container) return;
      const cards = container.querySelectorAll('.slider-card');
      if (cards[index]) {
        cards[index].scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'start' });
      }
    },
    onCustomerSliderScroll() {
      const container = this.$refs.customerSlider;
      if (!container) return;
      const card = container.querySelector('.slider-card');
      const cardWidth = card ? card.offsetWidth + 24 : 340;
      this.customerActiveDot = Math.max(0, Math.min(this.happyCustomers.length - 1, Math.round(container.scrollLeft / cardWidth)));
    },
    startCustomerSlider() {
      if (this.customerSliderTimer) clearInterval(this.customerSliderTimer);
      this.customerSliderTimer = setInterval(() => {
        if (this.lightboxOpen) return;
        if (!this.happyCustomers || this.happyCustomers.length <= 3) return;
        const container = this.$refs.customerSlider;
        if (!container) return;
        const maxScroll = container.scrollWidth - container.clientWidth;
        if (container.scrollLeft >= maxScroll - 15) {
          container.scrollTo({ left: 0, behavior: 'smooth' });
        } else {
          const card = container.querySelector('.slider-card');
          const cardWidth = card ? card.offsetWidth + 24 : 340;
          container.scrollBy({ left: cardWidth, behavior: 'smooth' });
        }
      }, 5000);
    },
    openVideoLightbox(feedback, source = 'partner') {
      this.lightboxSource = source;
      this.lightboxFeedback = feedback;
      this.lightboxOpen = true;
      document.body.style.overflow = 'hidden';
      this.$nextTick(() => {
        if (this.$refs.lightboxVideo) {
          try {
            this.$refs.lightboxVideo.load();
            const p = this.$refs.lightboxVideo.play();
            if (p && typeof p.catch === 'function') {
              p.catch(() => {});
            }
          } catch (e) {}
        }
      });
    },
    goToOutletPage(page) {
      if (page < 1 || page > this.totalOutletPages) return;
      this.currentPage = page;
      this.$nextTick(() => {
        const el = document.getElementById('outlet-services');
        if (el) {
          el.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
      });
    },
    closeLightbox() {
      if (this.$refs.lightboxVideo) {
        try {
          this.$refs.lightboxVideo.pause();
        } catch (e) {}
      }
      this.lightboxOpen = false;
      this.lightboxFeedback = null;
      this.lightboxSource = 'partner';
      document.body.style.overflow = '';
    },
    openGalleryLightbox(item) {
      this.galleryLightboxItem = item;
      this.galleryLightboxOpen = true;
      document.body.style.overflow = 'hidden';
    },
    closeGalleryLightbox() {
      this.galleryLightboxOpen = false;
      this.galleryLightboxItem = null;
      document.body.style.overflow = '';
    },
  },
  async mounted() {
    this.applyRouteQuery();
    this.startCustomerSlider();

    const [bannerRes, happyRes, galleryRes, feedbackRes, pkRes, catRes, stRes] = await Promise.allSettled([
      axios.get('/api/banners', { params: { page: 'outlet' } }),
      axios.get('/api/partner-feedback', { params: { page: 'outlet' } }),
      axios.get('/api/gallery', { params: { page: 'outlet' } }),
      axios.get('/api/partner-valuable-feedback', { params: { page: 'outlet' } }),
      axios.get('/api/packages'),
      axios.get('/api/categories'),
      axios.get('/api/service-types'),
    ]);
    if (bannerRes.status === 'fulfilled') this.banners = bannerRes.value.data || [];
    if (happyRes.status === 'fulfilled') this.happyCustomers = happyRes.value.data || [];
    if (galleryRes.status === 'fulfilled') this.galleryImages = galleryRes.value.data || [];
    if (feedbackRes.status === 'fulfilled') this.partnerFeedback = feedbackRes.value.data || [];
    if (pkRes.status === 'fulfilled') this.packages = pkRes.value.data || [];
    if (catRes.status === 'fulfilled') this.categories = catRes.value.data || [];
    if (stRes.status === 'fulfilled') this.serviceTypes = stRes.value.data || [];

    this.applyRouteQuery();
  },
  beforeUnmount() {
    if (this.customerSliderTimer) clearInterval(this.customerSliderTimer);
    document.body.style.overflow = '';
  },
};
</script>

<style scoped>
.section-header-centered {
  position: relative;
  margin-bottom: 2.5rem;
  text-align: center;
}

.section-header-centered .slider-nav-btns {
  position: absolute;
  right: 0;
  bottom: 0;
}

@media (max-width: 768px) {
  .section-header-centered .slider-nav-btns {
    position: static;
    justify-content: center;
    margin-top: 1.25rem;
  }
}

.slider-nav-btns {
  display: flex;
  gap: 0.6rem;
}

.slider-arrow-btn {
  width: 44px;
  height: 44px;
  border-radius: 50%;
  border: 1px solid var(--border-color);
  background: var(--bg-card);
  color: var(--text-primary);
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  transition: all 0.25s ease;
  box-shadow: var(--shadow-sm);
}

.slider-arrow-btn:hover {
  background: var(--accent-cyan);
  color: #0b1120;
  border-color: var(--accent-cyan);
  transform: translateY(-2px);
  box-shadow: 0 6px 18px rgba(6, 182, 212, 0.35);
}

.cards-slider-container {
  position: relative;
  width: 100%;
  overflow: hidden;
}

.cards-slider-track {
  display: flex;
  gap: 1.5rem;
  overflow-x: auto;
  scroll-behavior: smooth;
  scroll-snap-type: x mandatory;
  -webkit-overflow-scrolling: touch;
  scrollbar-width: none;
  padding: 0.5rem 0.25rem 1rem 0.25rem;
}

.cards-slider-track::-webkit-scrollbar {
  display: none;
}

.slider-card {
  flex: 0 0 calc((100% - 3rem) / 3);
  min-width: 300px;
  max-width: 380px;
  scroll-snap-align: start;
  padding: 0 !important;
  overflow: hidden;
  display: flex;
  flex-direction: column;
}

@media (max-width: 992px) {
  .slider-card {
    flex: 0 0 calc((100% - 1.5rem) / 2);
    min-width: 280px;
  }
}

@media (max-width: 640px) {
  .slider-card {
    flex: 0 0 100%;
    min-width: 100%;
    max-width: 100%;
  }
}

.slider-dots {
  display: flex;
  justify-content: center;
  align-items: center;
  gap: 0.5rem;
  margin-top: 1.5rem;
}

.slider-dot {
  width: 8px;
  height: 8px;
  border-radius: 4px;
  background: var(--border-color);
  cursor: pointer;
  transition: all 0.3s ease;
}

.slider-dot.active {
  width: 24px;
  background: var(--accent-cyan);
}

.features-box {
  background: rgba(255, 255, 255, 0.03);
  border: 1px solid rgba(255, 255, 255, 0.08);
  border-radius: 12px;
  padding: 8px 10px;
  margin-bottom: 0.35rem;
}

:global([data-theme="light"]) .features-box {
  background: #f8fafc;
  border-color: #f1f5f9;
}

.feature-item-row {
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 2px 0;
}

.feature-check-icon {
  flex-shrink: 0;
}

.feature-item-text {
  font-size: 0.8rem;
  color: var(--text-secondary);
  line-height: 1.3;
}

.feedback-card {
  cursor: pointer;
  transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.feedback-card:hover {
  transform: translateY(-4px);
  box-shadow: 0 12px 40px rgba(6, 182, 212, 0.15);
}

.happy-customer-card .feedback-thumb {
  height: 200px;
}

.gallery-card {
  padding: 0 !important;
  overflow: hidden;
  cursor: pointer;
  display: flex;
  flex-direction: column;
  transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.gallery-card:hover {
  transform: translateY(-4px);
  box-shadow: 0 12px 40px rgba(6, 182, 212, 0.15);
}

.gallery-thumb {
  height: 230px;
  background: var(--bg-card-hover);
  overflow: hidden;
}

.gallery-thumb-img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  transition: transform 0.4s ease;
}

.gallery-card:hover .gallery-thumb-img {
  transform: scale(1.05);
}

.gallery-meta {
  padding: 1rem 1.25rem;
}

.gallery-caption {
  margin: 0 0 0.25rem 0;
  font-size: 1rem;
  font-weight: 700;
  color: var(--text-primary);
}

.gallery-location {
  margin: 0;
  font-size: 0.84rem;
  color: var(--text-muted);
  display: flex;
  align-items: center;
  gap: 0.35rem;
}

.gallery-lightbox-img-wrap {
  width: 100%;
  max-height: 75vh;
  background: #000;
  display: flex;
  align-items: center;
  justify-content: center;
}

.gallery-lightbox-img {
  max-width: 100%;
  max-height: 75vh;
  object-fit: contain;
}

.feedback-thumb {
  height: 220px;
  background: var(--bg-card-hover);
  display: flex;
  align-items: center;
  justify-content: center;
  position: relative;
  overflow: hidden;
}

.feedback-thumb-img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  transition: transform 0.4s ease;
}

.feedback-card:hover .feedback-thumb-img {
  transform: scale(1.05);
}

.feedback-thumb-placeholder {
  width: 100%;
  height: 100%;
  background: linear-gradient(135deg, var(--bg-secondary) 0%, var(--bg-card-hover) 100%);
}

.play-btn-overlay {
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  display: flex;
  align-items: center;
  justify-content: center;
  background: rgba(0, 0, 0, 0.25);
  transition: background 0.3s ease;
  z-index: 2;
}

.feedback-card:hover .play-btn-overlay {
  background: rgba(0, 0, 0, 0.45);
}

.play-btn-circle {
  width: 60px;
  height: 60px;
  border-radius: 50%;
  background: rgba(6, 182, 212, 0.85);
  display: flex;
  align-items: center;
  justify-content: center;
  padding-left: 4px;
  transition: transform 0.3s ease, background 0.3s ease, box-shadow 0.3s ease;
  box-shadow: 0 4px 20px rgba(6, 182, 212, 0.3);
}

.feedback-card:hover .play-btn-circle {
  transform: scale(1.15);
  background: rgba(6, 182, 212, 1);
  box-shadow: 0 6px 30px rgba(6, 182, 212, 0.5);
}

.video-lightbox-overlay {
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100vh;
  background: radial-gradient(ellipse at center, rgba(6, 28, 44, 0.92) 0%, rgba(0, 0, 0, 0.95) 100%);
  backdrop-filter: blur(20px) saturate(1.2);
  -webkit-backdrop-filter: blur(20px) saturate(1.2);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 9999;
  padding: 2rem;
  overflow: hidden;
}

.lightbox-particle {
  position: absolute;
  border-radius: 50%;
  pointer-events: none;
  filter: blur(60px);
  opacity: 0.35;
}

.lightbox-particle-1 {
  width: 300px;
  height: 300px;
  background: rgba(6, 182, 212, 0.4);
  top: -80px;
  left: -60px;
}

.lightbox-particle-2 {
  width: 200px;
  height: 200px;
  background: rgba(139, 92, 246, 0.35);
  bottom: -40px;
  right: -40px;
}

.lightbox-particle-3 {
  width: 150px;
  height: 150px;
  background: rgba(16, 185, 129, 0.3);
  top: 50%;
  right: 10%;
}

.video-lightbox-content {
  position: relative;
  width: 100%;
  max-width: 900px;
  border-radius: 20px;
  overflow: hidden;
  background: #0c1222;
  box-shadow: 0 30px 100px rgba(0, 0, 0, 0.7), 0 0 80px rgba(6, 182, 212, 0.08), inset 0 1px 0 rgba(255, 255, 255, 0.06);
  border: 1px solid rgba(255, 255, 255, 0.08);
  z-index: 1;
}

.lightbox-glow {
  position: absolute;
  top: -2px;
  left: -2px;
  right: -2px;
  bottom: -2px;
  border-radius: 22px;
  background: conic-gradient(from 0deg, rgba(6, 182, 212, 0.5), rgba(139, 92, 246, 0.4), rgba(16, 185, 129, 0.4), rgba(245, 158, 11, 0.3), rgba(6, 182, 212, 0.5));
  z-index: -1;
  opacity: 0.6;
  filter: blur(4px);
}

.lightbox-close-btn {
  position: absolute;
  top: 16px;
  right: 16px;
  width: 40px;
  height: 40px;
  border-radius: 12px;
  background: rgba(255, 255, 255, 0.08);
  backdrop-filter: blur(10px);
  color: rgba(255, 255, 255, 0.7);
  display: flex;
  align-items: center;
  justify-content: center;
  border: 1px solid rgba(255, 255, 255, 0.12);
  cursor: pointer;
  z-index: 10;
  transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
}

.lightbox-close-btn:hover {
  background: rgba(239, 68, 68, 0.7);
  color: #fff;
  border-color: rgba(239, 68, 68, 0.5);
  transform: rotate(90deg) scale(1.1);
}

.lightbox-video-wrapper {
  width: 100%;
  aspect-ratio: 16 / 9;
  background: #000;
  position: relative;
}

.lightbox-video {
  width: 100%;
  height: 100%;
  object-fit: contain;
}

.lightbox-no-video {
  width: 100%;
  height: 100%;
  display: flex;
  align-items: center;
  justify-content: center;
}

.lightbox-info {
  position: relative;
  background: linear-gradient(180deg, #0e1629 0%, #0c1222 100%);
  border-top: 1px solid rgba(255, 255, 255, 0.08);
}

.lightbox-info-inner {
  padding: 1.25rem 1.75rem 1.5rem;
}

.lightbox-partner-badge {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  background: linear-gradient(135deg, rgba(0, 180, 255, 0.15) 0%, rgba(0, 112, 192, 0.1) 100%);
  border: 1px solid rgba(0, 180, 255, 0.25);
  border-radius: 20px;
  padding: 0.3rem 0.85rem;
  font-size: 0.78rem;
  font-weight: 600;
  color: var(--accent-cyan);
  margin-bottom: 0.75rem;
}

.lightbox-title {
  font-size: 1.2rem;
  font-weight: 700;
  margin-bottom: 0.35rem;
  color: #fff;
}

.lightbox-quote {
  font-size: 0.92rem;
  color: rgba(255, 255, 255, 0.5);
  font-style: italic;
  line-height: 1.5;
}

.pagination-container .btn {
  transition: all 0.2s ease;
}

@media (max-width: 768px) {
  .video-lightbox-overlay {
    padding: 1rem;
  }
  .video-lightbox-content {
    max-width: 100%;
    border-radius: 14px;
  }
  .lightbox-info-inner {
    padding: 1rem 1.25rem 1.25rem;
  }
}
</style>
