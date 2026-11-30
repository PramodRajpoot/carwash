<template>
  <div class="contact-page">
    <section class="contact-hero" aria-labelledby="contact-title">
      <div class="contact-hero-visual" aria-hidden="true"><img src="/images/banners/1782934775_hero.png" alt="" width="1024" height="1024" fetchpriority="high" /></div>
      <div class="contact-container">
        <div class="contact-hero-copy">
          <span class="contact-eyebrow">Get in Touch</span>
          <h1 id="contact-title">Contact <span>Us</span></h1>
          <p class="contact-hero-description">We would love to hear from you. Reach out with questions, service support or partnership enquiries.</p>
          <div class="contact-trust-grid">
            <div v-for="item in trustItems" :key="item.title" class="contact-trust-item"><span class="contact-trust-icon"><ContactIcon :name="item.icon" /></span><div><strong>{{ item.title }}</strong><span>{{ item.detail }}</span></div></div>
          </div>
        </div>
      </div>
    </section>

    <div class="contact-container contact-body">
      <section class="contact-main-grid" aria-label="Contact details and enquiry form">
        <div class="contact-panel contact-information">
          <div class="contact-panel-heading"><h2>Contact <span>Information</span></h2><p>Get in touch with the right team.</p></div>
          <div v-if="loading" class="contact-loading" role="status"><span class="contact-spinner"></span><span>Loading contact details...</span></div>
          <div v-else class="contact-details-list">
            <div v-for="item in contactItems" :key="item.label" class="contact-detail-row"><span class="contact-detail-icon"><ContactIcon :name="item.icon" /></span><div class="contact-detail-copy"><h3>{{ item.label }}</h3><a v-if="item.href" :href="item.href">{{ item.value }}</a><p v-else>{{ item.value }}</p></div></div>
          </div>
        </div>

        <div class="contact-panel contact-message">
          <div class="contact-panel-heading"><h2>Send us a <span>Message</span></h2><p>Fill in the details and tell us how we can help.</p></div>
          <div v-if="sent" class="contact-notice" role="status"><ContactIcon name="headset" /><h3>We're here to help</h3><p>For assistance, call <a :href="phoneHref">{{ contactDetails.phone }}</a> or email <a :href="'mailto:' + contactDetails.email">{{ contactDetails.email }}</a>.</p><button type="button" class="contact-outline-button" @click="sent = false">Back to form</button></div>
          <form v-else class="contact-form" @submit.prevent="send">
            <div class="contact-fields-grid">
              <div class="contact-field"><label class="contact-visually-hidden" for="contact-name">Your name (required)</label><ContactIcon name="user" /><input id="contact-name" v-model="form.name" type="text" name="name" placeholder="Your Name *" autocomplete="name" required /></div>
              <div class="contact-field"><label class="contact-visually-hidden" for="contact-email">Email address (required)</label><ContactIcon name="mail" /><input id="contact-email" v-model="form.email" type="email" name="email" placeholder="Email Address *" autocomplete="email" required /></div>
              <div class="contact-field"><label class="contact-visually-hidden" for="contact-phone">Mobile number (required)</label><ContactIcon name="phone" /><input id="contact-phone" v-model="form.phone" type="tel" name="phone" placeholder="Mobile Number *" autocomplete="tel" inputmode="tel" required /></div>
              <div class="contact-field contact-select-field"><label class="contact-visually-hidden" for="contact-enquiry">Enquiry type (required)</label><ContactIcon name="list" /><select id="contact-enquiry" v-model="form.subject" name="subject" required><option value="" disabled>Select Enquiry Type *</option><option>Car Wash Booking</option><option>Monthly Subscription</option><option>Franchise Opportunity</option><option>Customer Support</option><option>General Enquiry</option></select><span class="contact-select-chevron"><ContactIcon name="chevron" /></span></div>
              <div class="contact-field contact-textarea-field"><label class="contact-visually-hidden" for="contact-message">Your message (required)</label><ContactIcon name="edit" /><textarea id="contact-message" v-model="form.message" name="message" placeholder="Your Message *" rows="4" required></textarea></div>
            </div>
            <button type="submit" class="contact-primary-button contact-submit"><ContactIcon name="send" /><span>Send Message</span></button>
          </form>
        </div>
      </section>

      <section class="contact-help" aria-labelledby="contact-help-title"><div class="contact-help-heading"><h2 id="contact-help-title">How Can We <span>Help You?</span></h2><p>Choose the right option and connect with our team quickly.</p></div><div class="contact-help-grid"><article v-for="card in helpCards" :key="card.title" class="contact-help-card"><span class="contact-help-icon"><ContactIcon :name="card.icon" /></span><h3>{{ card.title }}</h3><p>{{ card.description }}</p><router-link :to="card.to" class="contact-primary-button contact-help-button"><span>{{ card.button }}</span><ContactIcon name="arrow" /></router-link></article></div></section>
    </div>
  </div>
</template>

<script>
import { h } from 'vue';
const paths = {
  bolt: 'M13 2 3 14h8l-1 8L21 8h-8l1-6Z',
  headset: 'M3 13v-2a9 9 0 0 1 18 0v2M3 12h3v8H4a2 2 0 0 1-2-2v-4a2 2 0 0 1 1-2Zm18 0h-3v8h2a2 2 0 0 0 2-2v-4a2 2 0 0 0-1-2ZM18 20c0 2-3 2-6 2',
  shield: 'M12 3 3 7v5c0 5 9 10 9 10s9-5 9-10V7l-9-4ZM8 12l3 3 5-6',
  pin: 'M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 1 1 16 0ZM15 10a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z',
  phone: 'M22 16.9v3a2 2 0 0 1-2.2 2A19.8 19.8 0 0 1 3.1 5.2 2 2 0 0 1 5.1 3h3a2 2 0 0 1 2 1.7l.5 3a2 2 0 0 1-.6 1.8L8.7 11a16 16 0 0 0 4.3 4.3l1.5-1.3a2 2 0 0 1 1.8-.6l3 .5a2 2 0 0 1 1.7 2Z',
  mail: 'M3 5h18v14H3V5Zm0 1 9 7 9-7',
  clock: 'M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0ZM12 6v6l4 2',
  user: 'M16 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0ZM4 22v-3a8 8 0 0 1 16 0v3',
  list: 'M9 6h12M9 12h12M9 18h12M3 6h1M3 12h1M3 18h1',
  edit: 'm16 3 5 5M4 15 17 2l5 5L9 20l-7 2 2-7ZM4 15l5 5',
  chevron: 'm6 9 6 6 6-6',
  send: 'm22 2-7 20-4-9-9-4 20-7ZM22 2 11 13',
  arrow: 'M4 12h16m-6-6 6 6-6 6',
  car: 'm4 10 2-6h12l2 6M3 10h18v9H3v-9ZM5 19v3m14-3v3M6 14h2m8 0h2M8 10h8',
  shop: 'M3 9 5 3h14l2 6M3 9v3a3 3 0 0 0 4 2 3 3 0 0 0 5 0 3 3 0 0 0 5 0 3 3 0 0 0 4-2V9H3Zm1 6v7h16v-7M9 22v-6h6v6'
};
const ContactIcon = { props: { name: String }, setup: (props) => () => h('svg', { viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', 'stroke-width': 1.8, 'stroke-linecap': 'round', 'stroke-linejoin': 'round', 'aria-hidden': 'true', focusable: 'false' }, [h('path', { d: paths[props.name] || paths.mail })]) };
export default {
  name: 'ContactView',
  components: { ContactIcon },
  data() {
    return {
      sent: false,
      form: { name: '', email: '', phone: '', subject: '', message: '' },
      loading: true,
      contactData: { content: '' },
      trustItems: [{ icon: 'bolt', title: 'Quick Response', detail: 'Within Working Hours' }, { icon: 'headset', title: 'Dedicated Support', detail: 'For Customers & Partners' }, { icon: 'shield', title: 'Trusted Service', detail: 'Across Multiple Cities' }],
      helpCards: [{ icon: 'car', title: 'Book a Car Wash', description: 'Schedule a doorstep car wash for your vehicle.', button: 'Book Now', to: '/services' }, { icon: 'shop', title: 'Franchise Opportunity', description: 'Start your own car wash business with Cleanatdoorstep.', button: 'Partner With Us', to: '/become-partner' }, { icon: 'headset', title: 'Customer Support', description: 'Need help with a booking, payment or service?', button: 'Get Support', to: '/customer/support' }]
    };
  },
  computed: {
    contactDetails() {
      const details = { address: 'Plot No. 53, Sewak Park, Dwarka Mor, New Delhi - 110059', phone: '+91 99102 26873', email: 'info@cleanatdoorstep.com', hours: 'Mon - Sat: 8AM - 8PM' };
      if (this.contactData.content && typeof DOMParser !== 'undefined') {
        const doc = new DOMParser().parseFromString(this.contactData.content, 'text/html');
        const values = Array.from(doc.querySelectorAll('.text-secondary')).map(node => node.textContent.trim());
        if (values[0] && !/Bandra West|400050/i.test(values[0])) details.address = values[0];
        if (values[1] && !/99999\s*99999/.test(values[1])) details.phone = values[1];
        if (values[2] && values[2].includes('@')) details.email = values[2];
        if (values[3]) details.hours = values[3];
      }
      return details;
    },
    phoneHref() { return 'tel:' + this.contactDetails.phone.replace(/[^+\d]/g, ''); },
    contactItems() {
      const d = this.contactDetails;
      return [{ icon: 'pin', label: 'Head Office', value: d.address }, { icon: 'phone', label: 'Call Us', value: d.phone, href: this.phoneHref }, { icon: 'mail', label: 'Email Us', value: d.email, href: 'mailto:' + d.email }, { icon: 'clock', label: 'Working Hours', value: d.hours }];
    }
  },
  mounted() { this.fetchContact(); },
  methods: {
    send() { this.sent = true; },
    async fetchContact() {
      try { const response = await fetch('/api/cms/contact'); if (response.ok) this.contactData = await response.json(); }
      catch (error) { console.error('Failed to fetch Contact:', error); }
      finally { this.loading = false; }
    }
  }
};
</script>

<style scoped>
.contact-page{background:var(--bg-primary,#070d1a);color:var(--text-primary,#f0f6ff)}.contact-page *{box-sizing:border-box}.contact-container{width:min(1120px,calc(100% - 48px));max-width:none;margin:0 auto;padding:0}.contact-hero{position:relative;overflow:hidden;border-bottom:1px solid rgba(0,180,255,.14);background:#061422;color:#f5f9ff}.contact-hero-visual{position:absolute;inset:0 0 0 46%;overflow:hidden}.contact-hero-visual img{display:block;width:100%;height:100%;object-fit:cover;object-position:50% 56%;opacity:.8}.contact-hero-visual:after{content:"";position:absolute;inset:0;background:linear-gradient(90deg,#061422 0%,rgba(6,20,34,.5) 30%,rgba(6,20,34,.08) 70%),linear-gradient(0deg,rgba(6,20,34,.3),transparent 45%)}.contact-hero .contact-container{position:relative;display:flex;align-items:center;min-height:288px;padding-top:28px;padding-bottom:28px}.contact-hero-copy{position:relative;z-index:1;width:100%;max-width:615px}.contact-eyebrow{display:inline-flex;align-items:center;min-height:29px;padding:4px 14px;border:1px solid var(--accent-cyan,#00b4ff);border-radius:999px;color:#98e9ff;font-size:12px;font-weight:500;line-height:1.4}.contact-hero h1{margin:10px 0 8px;color:#fff;font-size:clamp(38px,4.4vw,54px);font-weight:800;line-height:1.12;letter-spacing:-1.5px}.contact-hero h1 span,.contact-panel-heading h2 span,.contact-help-heading h2 span{color:var(--accent-cyan,#00b4ff)}.contact-hero-description{max-width:540px;margin:0;color:#d4e0ed;font-size:14px;line-height:1.65}.contact-trust-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:18px;margin-top:24px}.contact-trust-item{display:flex;gap:10px;align-items:center;min-width:0}.contact-trust-icon{display:grid;place-items:center;width:36px;height:36px;flex:none;border:1px solid #00c4f4;border-radius:50%;color:#00c4f4}.contact-trust-icon svg{width:23px;height:23px}.contact-trust-item:first-child .contact-trust-icon{color:#ffe34a}.contact-trust-item strong{display:block;color:#f5f9ff;font-size:12px;font-weight:650;line-height:1.4}.contact-trust-item div>span{display:block;margin-top:3px;color:#b1c5da;font-size:12px;line-height:1.45}.contact-body{padding-top:26px;padding-bottom:40px}.contact-main-grid{display:grid;grid-template-columns:minmax(0,.78fr) minmax(0,1.22fr);gap:26px;align-items:stretch}.contact-panel{min-width:0;padding:26px;border:1px solid var(--border-color,rgba(0,180,255,.2));border-radius:17px;background:linear-gradient(140deg,var(--bg-card,#131e35),var(--bg-secondary,#0d1629));box-shadow:0 8px 20px rgba(0,0,0,.12)}.contact-panel-heading{margin-bottom:20px}.contact-panel-heading h2{margin:0 0 5px;font-size:26px;line-height:1.25;font-weight:750;letter-spacing:-.45px}.contact-panel-heading p{margin:0;color:var(--text-secondary,#b9c6d7);font-size:13px;line-height:1.6}.contact-detail-row{display:flex;align-items:center;gap:16px;min-width:0;padding:13px 0}.contact-detail-row+.contact-detail-row{border-top:1px solid var(--border-color)}.contact-detail-row:first-child{padding-top:0}.contact-detail-row:last-child{padding-bottom:0}.contact-detail-icon{display:grid;place-items:center;flex:none;width:48px;height:52px;border-radius:12px;background:rgba(0,180,255,.12);color:var(--accent-cyan,#00b4ff)}.contact-detail-icon svg{width:27px;height:27px}.contact-detail-copy{min-width:0}.contact-detail-copy h3{margin:0 0 4px;font-size:14px;font-weight:700;line-height:1.35}.contact-detail-copy p,.contact-detail-copy a{display:block;margin:0;color:var(--text-secondary,#b9c6d7);font-size:12px;line-height:1.55;text-decoration:none;overflow-wrap:anywhere}.contact-detail-copy a:hover{color:var(--accent-cyan)}.contact-fields-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}.contact-field{position:relative;min-width:0}.contact-field>svg{position:absolute;top:15px;left:13px;width:19px;height:19px;pointer-events:none;color:#b0eaff;z-index:1}.contact-field input,.contact-field select,.contact-field textarea{display:block;width:100%;min-width:0;margin:0;padding:12px 12px 12px 42px;border:1px solid var(--border-color,#34485f);border-radius:9px;background:var(--bg-primary,#070d1a);color:var(--text-primary,#f0f6ff);font:inherit;font-size:12px;line-height:1.5;transition:border-color .2s,box-shadow .2s}.contact-field input,.contact-field select{min-height:48px}.contact-field input::placeholder,.contact-field textarea::placeholder{color:var(--text-secondary,#b8c8da);opacity:1}.contact-field select{appearance:none;padding-right:36px}.contact-field select:invalid{color:var(--text-secondary,#b8c8da)}.contact-field input:focus,.contact-field select:focus,.contact-field textarea:focus{outline:0;border-color:var(--accent-cyan,#00b4ff);box-shadow:0 0 0 3px rgba(0,180,255,.12)}.contact-select-chevron{position:absolute;right:13px;top:17px;pointer-events:none;color:var(--text-secondary)}.contact-select-chevron svg{display:block;width:14px;height:14px}.contact-textarea-field{grid-column:1/-1}.contact-field textarea{resize:vertical;min-height:112px}.contact-primary-button{display:inline-flex;align-items:center;justify-content:center;gap:9px;min-height:40px;padding:9px 19px;border:1px solid rgba(0,213,255,.4);border-radius:11px;background:linear-gradient(115deg,#00c6e8,#0088f5);color:#fff;font:inherit;font-size:13px;font-weight:650;line-height:1.45;text-decoration:none;cursor:pointer;transition:filter .2s,transform .2s;box-shadow:0 4px 12px rgba(0,112,192,.12)}.contact-primary-button:hover{filter:brightness(1.08);transform:translateY(-1px);color:#fff}.contact-primary-button svg{flex:none;width:17px;height:17px}.contact-submit{width:100%;min-height:45px;margin-top:17px;border-radius:999px}.contact-submit svg{width:20px;height:20px}.contact-help{padding-top:33px}.contact-help-heading{text-align:center;margin-bottom:22px}.contact-help-heading h2{margin:0 0 7px;font-size:27px;line-height:1.25;font-weight:750;letter-spacing:-.45px}.contact-help-heading p{margin:0;color:var(--text-secondary);font-size:13px;line-height:1.6}.contact-help-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:18px}.contact-help-card{display:flex;flex-direction:column;align-items:center;min-width:0;padding:22px 18px;border:1px solid var(--border-color);border-radius:14px;background:linear-gradient(145deg,var(--bg-card,#131e35),var(--bg-secondary,#0d1629));text-align:center}.contact-help-icon{display:flex;margin-bottom:12px;color:var(--accent-cyan,#00b4ff)}.contact-help-icon svg{width:35px;height:35px}.contact-help-card h3{margin:0 0 7px;font-size:17px;line-height:1.35;font-weight:700}.contact-help-card p{max-width:240px;min-height:40px;margin:0 0 17px;color:var(--text-secondary);font-size:12px;line-height:1.6}.contact-help-button{margin-top:auto}.contact-help-button svg{width:15px;height:15px}.contact-visually-hidden{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}.contact-loading{display:flex;gap:10px;align-items:center;justify-content:center;min-height:230px;color:var(--text-secondary);font-size:13px}.contact-spinner{width:23px;height:23px;border:3px solid rgba(0,180,255,.2);border-top-color:var(--accent-cyan);border-radius:50%;animation:contact-spin .8s linear infinite}.contact-notice{display:flex;flex-direction:column;align-items:center;justify-content:center;min-height:250px;text-align:center}.contact-notice>svg{width:38px;height:38px;color:var(--accent-cyan);margin-bottom:12px}.contact-notice h3{font-size:21px;margin:0 0 10px}.contact-notice p{font-size:14px;line-height:1.7;color:var(--text-secondary);max-width:390px;margin:0 0 20px}.contact-notice a{color:var(--accent-cyan);overflow-wrap:anywhere}.contact-outline-button{border:1px solid var(--accent-cyan);border-radius:9px;background:transparent;color:var(--text-primary);font:inherit;font-size:13px;padding:9px 17px;cursor:pointer}.contact-page a:focus-visible,.contact-page button:focus-visible{outline:2px solid var(--accent-cyan);outline-offset:4px}:global([data-theme="light"]) .contact-field>svg{color:#0070c0}@keyframes contact-spin{to{transform:rotate(360deg)}}@media(min-width:1500px){.contact-hero-visual{left:48%}.contact-hero .contact-container{min-height:310px}}@media(max-width:960px){.contact-container{width:calc(100% - 40px)}.contact-main-grid{grid-template-columns:minmax(0,.85fr) minmax(0,1.15fr);gap:18px}.contact-panel{padding:22px}.contact-panel-heading h2{font-size:23px}.contact-trust-grid{gap:12px}.contact-trust-item{gap:8px}.contact-trust-item strong{font-size:12px}.contact-trust-item div>span{font-size:12px}.contact-hero-copy{max-width:590px}.contact-hero-description{max-width:490px}.contact-detail-row{gap:12px}.contact-detail-icon{width:43px;height:48px}}@media(max-width:760px){.contact-main-grid{grid-template-columns:minmax(0,1fr)}.contact-information .contact-details-list{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));column-gap:22px;row-gap:16px}.contact-detail-row,.contact-detail-row:first-child,.contact-detail-row:last-child{padding:0;align-items:flex-start}.contact-detail-row+.contact-detail-row{border-top:0}.contact-help-grid{gap:12px}.contact-help-card{padding:21px 12px}.contact-help-card h3{font-size:15px}.contact-help-button{font-size:12px;padding:8px 12px}.contact-hero-visual{left:30%;opacity:.5}.contact-hero-description{max-width:540px}}@media(max-width:540px){.contact-container{width:calc(100% - 32px)}.contact-hero .contact-container{min-height:0;padding:28px 0}.contact-hero-copy{max-width:100%}.contact-hero h1{font-size:42px;letter-spacing:-1.1px}.contact-hero-description{font-size:13px;line-height:1.65}.contact-hero-visual{left:0;opacity:.28}.contact-hero-visual:after{background:linear-gradient(90deg,rgba(6,20,34,.94),rgba(6,20,34,.4)),linear-gradient(0deg,#061422,transparent)}.contact-trust-grid{gap:9px;margin-top:22px}.contact-trust-item{flex-direction:column;align-items:flex-start;gap:8px}.contact-trust-icon{width:30px;height:30px}.contact-trust-icon svg{width:19px;height:19px}.contact-trust-item strong{font-size:12px}.contact-trust-item div>span{font-size:12px;line-height:1.4}.contact-body{padding-top:20px;padding-bottom:30px}.contact-panel{padding:21px 19px;border-radius:14px}.contact-panel-heading{margin-bottom:20px}.contact-panel-heading h2{font-size:24px}.contact-information .contact-details-list{grid-template-columns:minmax(0,1fr);gap:0}.contact-detail-row,.contact-detail-row:first-child,.contact-detail-row:last-child{padding:13px 0;align-items:center}.contact-detail-row:first-child{padding-top:0}.contact-detail-row:last-child{padding-bottom:0}.contact-detail-row+.contact-detail-row{border-top:1px solid var(--border-color)}.contact-detail-icon{width:46px;height:49px}.contact-detail-copy p,.contact-detail-copy a{font-size:13px}.contact-fields-grid{grid-template-columns:minmax(0,1fr);gap:13px}.contact-field input,.contact-field select,.contact-field textarea{font-size:16px}.contact-field textarea{min-height:120px}.contact-submit{min-height:46px;font-size:14px}.contact-help{padding-top:29px}.contact-help-heading h2{font-size:26px}.contact-help-heading p{font-size:12px;max-width:290px;margin:0 auto}.contact-help-grid{grid-template-columns:minmax(0,1fr);gap:14px}.contact-help-card{padding:23px 20px}.contact-help-card h3{font-size:18px}.contact-help-card p{min-height:0;font-size:13px;max-width:280px}.contact-help-button{font-size:13px;padding:9px 18px}.contact-loading{min-height:160px}}@media(prefers-reduced-motion:reduce){.contact-primary-button{transition:none}.contact-primary-button:hover{transform:none}.contact-spinner{animation:none}}
</style>
