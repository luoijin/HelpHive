/**
 * HelpHive — Core JavaScript Application
 * Supports Figma Guest Layer and User Layer States,
 * Navigation Routing, Search & Filtering, Registration Flow, and Modals.
 */

// Comprehensive Opportunities Data matching Figma Node 391:10748, 389:17049, and Database Seed
const OPPORTUNITIES_DATA = [
  {
    id: 1,
    slug: 'coastal-cleanup',
    title: 'Coastal Cleanup Drive',
    org: 'Blue Shores Initiative',
    cause: 'Environment',
    type: 'On-site',
    city: 'Lapu-Lapu City, Cebu',
    schedule: 'Sat, Nov 20, 2026 • 7:00–10:00 AM PHT (UTC+8)',
    time: 'Nov 20, 2026 • 7–10 AM',
    duration: 'One day',
    goodFor: 'Groups',
    skills: 'None',
    capacity: 50,
    image: '/assets/images/3f7a0de487a85a9f0d684274dbdcef0b89a3b92d.png',
    fallbackImg: 'https://images.unsplash.com/photo-1618477461853-cf6ed80faba5?w=600&auto=format&fit=crop&q=80',
    description: 'Collect litter along the coast to protect marine life and keep local beaches clean.',
    about: 'Collect litter along the coast to protect marine life and keep local beaches clean. Help keep our shorelines pristine and ensure aquatic biodiversity thrives.',
    requirements: 'Wear comfortable clothes, bring drinking water and hat. Trash bags and gloves provided.',
    tasks: [
      'Collect and sort litter along the assigned shore section.',
      'Work collaboratively with other registered volunteers.',
      'Follow the organizer’s safety and waste disposal instructions.'
    ]
  },
  {
    id: 2,
    slug: 'environmental-awareness',
    title: 'Environmental Awareness Creator',
    org: 'Green Shift Media',
    cause: 'Environment',
    type: 'Remote',
    city: 'Lapu-Lapu City, Cebu',
    schedule: 'Sat, Nov 21, 2026 • 9:00 AM–12:00 PM PHT (UTC+8)',
    time: 'Nov 21, 2026 • 9 AM–12 PM',
    duration: 'One day',
    goodFor: 'Individuals',
    skills: 'Communication',
    capacity: 15,
    image: '/assets/images/eab7026a5624b86eb170b2635a52f8d87060bb16.png',
    fallbackImg: 'https://images.unsplash.com/photo-1542601906990-b4d3fb778b09?w=600&auto=format&fit=crop&q=80',
    description: 'Create a digital infographic or awareness post about recycling, plastic pollution, or environmental conservation.',
    about: 'Design educational materials and infographics that inspire the youth to reduce single-use plastic and adopt sustainable habits.',
    requirements: 'Proficiency in Canva or Adobe Express, stable internet connection.',
    tasks: [
      'Draft digital illustrations or social infographics.',
      'Highlight simple actionable eco-friendly habits.',
      'Submit finalized content for Green Shift Media’s online campaigns.'
    ]
  },
  {
    id: 3,
    slug: 'animal-shelter-assistant',
    title: 'Animal Shelter Assistant',
    org: 'Paws & Care Foundation',
    cause: 'Animal Welfare',
    type: 'On-site',
    city: 'Cebu City, Cebu',
    schedule: 'Sat, Nov 22, 2026 • 8:00 AM–12:00 PM PHT (UTC+8)',
    time: 'Nov 22, 2026 • 8 AM–12 PM',
    duration: 'One day',
    goodFor: 'Beginners',
    skills: 'First Aid',
    capacity: 20,
    image: '/assets/images/2209001f5575d5b3199ef6a223b2660545238113.png',
    fallbackImg: 'https://images.unsplash.com/photo-1548767797-d8c844163c4c?w=600&auto=format&fit=crop&q=80',
    description: 'Help care for rescued animals by preparing food, cleaning their spaces, and giving them attention and love.',
    about: 'Paws & Care provides temporary shelter and medical care for rescued stray animals before finding them loving adoptive homes.',
    requirements: 'Comfortable around cats and dogs, wear closed shoes.',
    tasks: [
      'Prepare nutritious meal portions for shelter pets.',
      'Assist staff with cleaning and maintaining enclosure spaces.',
      'Spend social time and light exercise with dogs and cats.'
    ]
  },
  {
    id: 4,
    slug: 'mangrove-tree-planting',
    title: 'Mangrove Tree Planting',
    org: 'Blue Shores Initiative',
    cause: 'Environment',
    type: 'On-site',
    city: 'Olango Island, Cebu',
    schedule: 'Sat, Nov 28, 2026 • 7:30–11:30 AM PHT (UTC+8)',
    time: 'Nov 28, 2026 • 7:30–11:30 AM',
    duration: 'One day',
    goodFor: 'Groups & Individuals',
    skills: 'Gardening',
    capacity: 40,
    image: '/assets/images/bcaa29c6960f82756e4e156fec5481a5ed10c521.png',
    fallbackImg: 'https://images.unsplash.com/photo-1542601906990-b4d3fb778b09?w=600&auto=format&fit=crop&q=80',
    description: 'Plant mangrove seedlings along the intertidal zone to restore natural coastal protection barriers.',
    about: 'Mangrove forests provide vital protection against storm surges and sustain diverse coastal ecosystems. Join us for a hands-on restoration day.',
    requirements: 'Ready to walk in mud and shallow water, sunscreen and hydration recommended.',
    tasks: [
      'Transport and prepare mangrove saplings.',
      'Plant saplings along designated tidal plots.',
      'Collect non-biodegradable debris around planting zones.'
    ]
  },
  {
    id: 5,
    slug: 'weekend-reading-buddies',
    title: 'Weekend Reading Buddies',
    org: 'Bright Futures Foundation',
    cause: 'Education',
    type: 'On-site',
    city: 'Cebu City, Cebu',
    schedule: 'Sat, Nov 29, 2026 • 8:30–11:30 AM PHT (UTC+8)',
    time: 'Nov 29, 2026 • 8:30–11:30 AM',
    duration: 'Ongoing',
    goodFor: 'Students',
    skills: 'Teaching',
    capacity: 12,
    image: '/assets/images/27e4ecfbf0890dfccab39241ba7e09523dcc1795.png',
    fallbackImg: 'https://images.unsplash.com/photo-1509062522246-3755977927d7?w=600&auto=format&fit=crop&q=80',
    description: 'Help children build reading skills through fun learning activities and one-on-one tutoring.',
    about: 'Empower elementary school learners by providing patient, fun, and encouraging reading sessions on Saturday mornings.',
    requirements: 'Patience and enthusiasm for teaching elementary kids.',
    tasks: [
      'Pair up with a student for shared reading time.',
      'Review vocabulary words and comprehension games.',
      'Encourage young readers with positive feedback.'
    ]
  },
  {
    id: 6,
    slug: 'manila-bay-shoreline',
    title: 'Manila Bay Shoreline Restoration',
    org: 'Blue Shores Initiative',
    cause: 'Environment',
    type: 'On-site',
    city: 'Manila',
    schedule: 'Sat, Dec 5, 2026 • 7:00–11:00 AM PHT (UTC+8)',
    time: 'Dec 5, 2026 • 7–11 AM',
    duration: 'One day',
    goodFor: 'Groups & Individuals',
    skills: 'None',
    capacity: 60,
    image: '/assets/images/3f7a0de487a85a9f0d684274dbdcef0b89a3b92d.png',
    fallbackImg: 'https://images.unsplash.com/photo-1618477461853-cf6ed80faba5?w=600&auto=format&fit=crop&q=80',
    description: 'Assist in shoreline cleanups and sorting collected recyclable debris along Roxas Boulevard.',
    about: 'Join local community volunteers to clear shoreline debris and preserve Manila Bay coastal waters for future generations.',
    requirements: 'Comfortable shoes, hydration bottle, sun protection.',
    tasks: [
      'Collect and segregate shoreline plastics and drift waste.',
      'Weigh and document sorted recyclable materials.',
      'Assist local environmental guides with cleanup staging.'
    ]
  },
  {
    id: 7,
    slug: 'youth-digital-literacy',
    title: 'Youth Digital Literacy Mentors',
    org: 'Green Shift Media',
    cause: 'Education',
    type: 'On-site',
    city: 'Quezon City',
    schedule: 'Sat, Dec 6, 2026 • 9:00 AM–1:00 PM PHT (UTC+8)',
    time: 'Dec 6, 2026 • 9 AM–1 PM',
    duration: 'One day',
    goodFor: 'Students & Beginners',
    skills: 'Communication',
    capacity: 25,
    image: '/assets/images/fa9a09b328e3ff6d275f4933939d59d043244a18.png',
    fallbackImg: 'https://images.unsplash.com/photo-1509062522246-3755977927d7?w=600&auto=format&fit=crop&q=80',
    description: 'Facilitate introductory digital skills and safe internet usage workshops for community youth.',
    about: 'Help young learners discover digital tools, basic programming concepts, and internet safety skills.',
    requirements: 'Basic computer literacy and enthusiasm for sharing knowledge.',
    tasks: [
      'Guide small groups through computer basics exercises.',
      'Help students create their first digital presentation.',
      'Answer questions and foster an encouraging environment.'
    ]
  },
  {
    id: 8,
    slug: 'davao-food-hub',
    title: 'Davao Community Food Hub & Relief',
    org: 'Paws & Care Foundation',
    cause: 'Community Support',
    type: 'On-site',
    city: 'Davao City',
    schedule: 'Sat, Dec 12, 2026 • 8:00 AM–12:00 PM PHT (UTC+8)',
    time: 'Dec 12, 2026 • 8 AM–12 PM',
    duration: 'One day',
    goodFor: 'Groups & Beginners',
    skills: 'First Aid',
    capacity: 30,
    image: '/assets/images/eabb17339acffde4c1d32b654fbd849359a5cbc5.png',
    fallbackImg: 'https://images.unsplash.com/photo-1593113598332-cd288d649433?w=600&auto=format&fit=crop&q=80',
    description: 'Help organize community food pantry packs and assist in relief meal preparation for local families.',
    about: 'Support local families through food security programs and relief pack distribution across community barangays.',
    requirements: 'Closed shoes, comfortable clothes, team spirit.',
    tasks: [
      'Pack food hampers and sort nutritional essentials.',
      'Assist in distribution check-in for registered recipients.',
      'Help maintain clean and organized staging counters.'
    ]
  }
];

// App State
let currentLayer = 'guest';
let selectedOpportunity = OPPORTUNITIES_DATA[0];
const savedOpportunities = new Set();
let myApplications = [
  {
    oppId: 'animal-shelter-assistant',
    title: 'Animal Shelter Assistant',
    org: 'Paws & Care Foundation',
    cause: 'Animal Welfare',
    location: 'Cebu City',
    date: 'Sat, Oct 24, 2026',
    status: 'Approved',
    statusNote: "You're confirmed!"
  },
  {
    oppId: 'coastal-cleanup',
    title: 'Coastal Cleanup Drive',
    org: 'Blue Shores Initiative',
    cause: 'Environment',
    location: 'Lapu-Lapu City',
    date: 'Sat, Oct 31, 2026',
    status: 'Pending Review',
    statusNote: 'Waiting for the organization to review it'
  }
];

let previousView = 'home';

// Initialize
document.addEventListener('DOMContentLoaded', () => {
  if (Array.isArray(window.SAVED_OPPORTUNITY_IDS)) {
    window.SAVED_OPPORTUNITY_IDS.forEach(id => savedOpportunities.add(String(id)));
  }
  if (window.lucide) {
    lucide.createIcons();
  }
  if (!document.querySelector('[data-server-results]')) renderOpportunitiesList();
  renderApplicationsList();

  // Close dropdowns on outside click
  document.addEventListener('click', (e) => {
    if (!e.target.closest('.profile-trigger-wrapper')) {
      const dropdown = document.getElementById('profile-dropdown');
      if (dropdown) dropdown.classList.remove('show');
    }

    if (!e.target.closest('#location-field-wrapper')) {
      const locPanel = document.getElementById('location-dropdown-panel');
      if (locPanel) locPanel.classList.remove('show');
    }

    if (!e.target.closest('#distance-field-wrapper')) {
      const distPanel = document.getElementById('dropdown-distance');
      if (distPanel) distPanel.classList.remove('show');
    }

    if (!e.target.closest('.custom-role-dropdown')) {
      document.querySelectorAll('.custom-role-dropdown').forEach(d => d.classList.remove('open'));
    }

    if (!e.target.closest('.custom-location-dropdown')) {
      document.querySelectorAll('.custom-location-dropdown').forEach(d => d.classList.remove('open'));
    }

    if (!e.target.closest('.filter-dropdown')) {
      document.querySelectorAll('.filter-panel:not(#location-dropdown-panel):not(#dropdown-distance)').forEach(p => p.classList.remove('show'));
    }
  });

  // Client-side real-time validation and submit validation for modals
  const signupForm = document.querySelector('#signup-modal form');
  if (signupForm) {
    const signupInputs = signupForm.querySelectorAll('input:not([type="hidden"])');
    signupInputs.forEach(input => {
      input.addEventListener('input', () => {
        if (input.value.trim() !== '') {
          input.classList.remove('field-invalid');
        }
      });
      input.addEventListener('blur', () => {
        if (input.hasAttribute('required') && input.value.trim() === '') {
          input.classList.add('field-invalid');
        } else {
          input.classList.remove('field-invalid');
        }
      });
    });

    signupForm.addEventListener('submit', (e) => {
      let hasError = false;
      const reqInputs = signupForm.querySelectorAll('input[required]');
      reqInputs.forEach(inp => {
        if (!inp.value || inp.value.trim() === '') {
          hasError = true;
          if (inp.id === 'signup-location-input') {
            const trigger = document.querySelector('#signup-location-dropdown .location-dropdown-trigger');
            if (trigger) trigger.classList.add('field-invalid');
          } else {
            inp.classList.add('field-invalid');
          }
        } else {
          inp.classList.remove('field-invalid');
        }
      });

      if (hasError) {
        e.preventDefault();
        const firstInvalid = signupForm.querySelector('.field-invalid');
        if (firstInvalid) {
          firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
          if (typeof firstInvalid.focus === 'function') firstInvalid.focus();
        }
      }
    });
  }

  const loginForm = document.querySelector('#login-modal form');
  if (loginForm) {
    loginForm.querySelectorAll('input:not([type="hidden"])').forEach(input => {
      input.addEventListener('input', () => {
        if (input.value.trim() !== '') input.classList.remove('field-invalid');
      });
      input.addEventListener('blur', () => {
        if (input.hasAttribute('required') && input.value.trim() === '') {
          input.classList.add('field-invalid');
        } else {
          input.classList.remove('field-invalid');
        }
      });
    });
    loginForm.addEventListener('submit', (e) => {
      let hasError = false;
      loginForm.querySelectorAll('input[required]').forEach(inp => {
        if (!inp.value || inp.value.trim() === '') {
          hasError = true;
          inp.classList.add('field-invalid');
        } else {
          inp.classList.remove('field-invalid');
        }
      });
      if (hasError) e.preventDefault();
    });
  }

  // Handle ESC key for modals
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      closeModal('opportunity-modal');
      closeModal('login-modal');
      closeModal('signup-modal');
      const locPanel = document.getElementById('location-dropdown-panel');
      if (locPanel) locPanel.classList.remove('show');
      const distPanel = document.getElementById('dropdown-distance');
      if (distPanel) distPanel.classList.remove('show');
    }
  });

  // Auto-open modal if specified in URL query (e.g. ?modal=login or ?modal=signup)
  try {
    const urlParams = new URLSearchParams(window.location.search);
    const modalParam = urlParams.get('modal');
    if (modalParam === 'login') {
      openModal('login-modal');
    } else if (modalParam === 'signup') {
      openModal('signup-modal');
    }
  } catch (err) {}
});

/* ========================================================
   LAYER SWITCHER (Guest vs User)
   ======================================================== */
function switchLayer(layer) {
  currentLayer = layer;
  document.body.dataset.mode = layer;

  const btnGuest = document.getElementById('btn-layer-guest');
  const btnUser = document.getElementById('btn-layer-user');

  if (layer === 'guest') {
    btnGuest.classList.add('active');
    btnUser.classList.remove('active');
    showToast('Switched to Figma Guest Layer');
  } else {
    btnUser.classList.add('active');
    btnGuest.classList.remove('active');
    showToast('Switched to Figma User Layer (Logged in as John Smith)');
  }

  if (window.lucide) {
    lucide.createIcons();
  }
}

/* ========================================================
   ROUTING & VIEW MANAGEMENT
   ======================================================== */
function navigateTo(viewId) {
  const currentActive = document.querySelector('.page-view.active');
  if (currentActive) {
    previousView = currentActive.id.replace('view-', '');
  }

  document.querySelectorAll('.page-view').forEach(view => {
    view.classList.remove('active');
  });

  const targetView = document.getElementById(`view-${viewId}`);
  if (targetView) {
    targetView.classList.add('active');
  }

  // Update Nav Links
  document.querySelectorAll('.nav-item').forEach(link => link.classList.remove('active'));
  const activeLink = document.getElementById(`nav-link-${viewId}`);
  if (activeLink) {
    activeLink.classList.add('active');
  }

  window.scrollTo({ top: 0, behavior: 'smooth' });

  if (window.lucide) {
    lucide.createIcons();
  }
}

function historyBack() {
  navigateTo(previousView || 'home');
}

/* ========================================================
   OPPORTUNITY RENDERING & DETAILS
   ======================================================== */
function normalizeOpportunity(raw) {
  if (!raw) return null;
  const id = raw.id;
  const title = raw.title || 'Community Service Opportunity';
  const org = raw.org || raw.org_name || 'HelpHive Partner';
  const cause = raw.cause || raw.cause_areas || raw.cause_area || 'Community Support';
  const type = raw.type || raw.location_type || 'On-site';
  const city = raw.city || raw.location || 'Cebu City, Philippines';
  const schedule = raw.schedule || (raw.start_at ? new Date(raw.start_at).toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric', year: 'numeric' }) : 'Scheduled Event');
  const time = raw.time || (raw.start_at ? new Date(raw.start_at).toLocaleDateString('en-US', { month: 'short', day: 'numeric' }) : 'Upcoming');
  const duration = raw.duration || 'One day';
  const goodFor = raw.goodFor || raw.good_for || 'Individuals & Groups';
  const skills = raw.skills || raw.skills_needed || 'General Volunteering';
  const capacity = raw.capacity || 25;
  const image = raw.image || raw.image_url || '/assets/images/3f7a0de487a85a9f0d684274dbdcef0b89a3b92d.png';
  const fallbackImg = image;
  const description = [raw.description, raw.short_description].filter(Boolean).join(' ') || 'Join this meaningful opportunity to support local community initiatives.';
  const about = raw.about || raw.description || 'HelpHive connects volunteers with organizations doing vital community work.';
  const requirements = raw.requirements || 'Please bring comfortable attire and personal water bottle.';
  const tasks = raw.tasks || [
    'Participate actively in scheduled community service activities.',
    'Work collaboratively with other registered volunteers.',
    'Follow the organizer’s safety and waste disposal instructions.'
  ];

  return {
    id,
    slug: raw.slug || ('opp-' + id),
    title,
    org,
    cause,
    type,
    city,
    schedule,
    time,
    duration,
    goodFor,
    skills,
    capacity,
    image,
    fallbackImg,
    description,
    about,
    requirements,
    tasks
  };
}

function getAllOpportunities() {
  return Array.isArray(window.SERVER_OPPORTUNITIES)
    ? window.SERVER_OPPORTUNITIES.map(normalizeOpportunity)
    : [];
}

function getOpportunityById(oppId) {
  if (!oppId) return null;
  const strId = String(oppId).toLowerCase();
  const all = getAllOpportunities();
  return all.find(o => String(o.id).toLowerCase() === strId || (o.slug && o.slug.toLowerCase() === strId)) || null;
}

let clientLastDataset = null;
let clientCurrentPage = 1;
const CLIENT_PER_PAGE = 6;

function goToOpportunityPage(page) {
  renderOpportunitiesList(clientLastDataset, page);
  const container = document.getElementById('opportunities-container');
  if (container) {
    container.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }
}

function escapeCardText(value) {
  const node = document.createElement('span');
  node.textContent = String(value ?? '');
  return node.innerHTML.replaceAll('"', '&quot;').replaceAll("'", '&#39;');
}

function renderOpportunitiesList(data, pageNum) {
  const container = document.getElementById('opportunities-container');
  const countBadge = document.getElementById('results-count-badge');
  if (!container) return;

  const dataset = data !== undefined ? data : getAllOpportunities();
  clientLastDataset = dataset;

  const totalItems = dataset.length;
  if (countBadge) {
    countBadge.textContent = `${totalItems} ${totalItems === 1 ? 'Opportunity' : 'Opportunities'}`;
  }

  if (totalItems === 0) {
    container.innerHTML = `
      <div style="text-align: center; padding: 48px; background: #fff; border: 1px solid var(--slate-border); border-radius: var(--radius-lg);">
        <h3 style="font-size: 20px; font-weight: 700; margin-bottom: 8px;">No matching opportunities found</h3>
        <p style="color: var(--slate-muted); margin-bottom: 20px;">Try clearing filters or searching for different keywords or locations.</p>
        <button class="btn btn-ghost" onclick="resetAllFilters()">Reset All Filters</button>
      </div>
    `;
    const paginationWrap = document.getElementById('pagination-controls') || document.querySelector('.pagination-wrap');
    if (paginationWrap) paginationWrap.style.display = 'none';
    return;
  }

  const totalPages = Math.max(1, Math.ceil(totalItems / CLIENT_PER_PAGE));
  clientCurrentPage = typeof pageNum === 'number' ? Math.min(Math.max(1, pageNum), totalPages) : 1;
  const startIdx = (clientCurrentPage - 1) * CLIENT_PER_PAGE;
  const pagedData = dataset.slice(startIdx, startIdx + CLIENT_PER_PAGE);

  container.innerHTML = pagedData.map(opp => {
    return `
      <article class="opportunity-card" onclick="window.location.href='/opportunities/${Number(opp.id)}'">
        <div class="opp-thumbnail">
          <img src="${escapeCardText(opp.image)}" alt="${escapeCardText(opp.title)}">
        </div>
        <div class="opp-content">
          <div class="opp-header-row">
            <div>
              <h3 class="opp-title">${escapeCardText(opp.title)}</h3>
              <span class="opp-org">${escapeCardText(opp.org)}</span>
            </div>
            ${bookmarkButton(opp.id)}
          </div>

          <p class="opp-desc">${escapeCardText(opp.description)}</p>

          <div class="opp-tags-row">
            <span class="tag-badge cause">${escapeCardText(opp.cause)}</span>
            <span class="tag-badge">${escapeCardText(opp.type)}</span>
            <span class="tag-meta">
              <i data-lucide="map-pin"></i> ${escapeCardText(opp.city)}
            </span>
            <span class="tag-meta">
              <i data-lucide="calendar"></i> ${escapeCardText(opp.schedule)}
            </span>
            <span class="tag-badge">Capacity: ${escapeCardText(opp.capacity)}</span>
            <span class="tag-badge">Good for ${escapeCardText(opp.goodFor.toLowerCase())}</span>
          </div>
        </div>
      </article>
    `;
  }).join('');

  // Update pagination controls
  const paginationWrap = document.getElementById('pagination-controls') || document.querySelector('.pagination-wrap');
  if (paginationWrap) {
    paginationWrap.style.display = 'flex';
    if (totalPages <= 1) {
      paginationWrap.innerHTML = `
        <button type="button" class="pagination-btn disabled"><i data-lucide="chevron-left"></i></button>
        <button type="button" class="pagination-btn active">1</button>
        <button type="button" class="pagination-btn disabled"><i data-lucide="chevron-right"></i></button>
      `;
    } else {
      let pagesHtml = `
        <button type="button" class="pagination-btn ${clientCurrentPage <= 1 ? 'disabled' : ''}" 
                onclick="goToOpportunityPage(${clientCurrentPage - 1})" title="Previous Page">
          <i data-lucide="chevron-left"></i>
        </button>
      `;
      for (let p = 1; p <= totalPages; p++) {
        pagesHtml += `
          <button type="button" class="pagination-btn ${p === clientCurrentPage ? 'active' : ''}" 
                  onclick="goToOpportunityPage(${p})">${p}</button>
        `;
      }
      pagesHtml += `
        <button type="button" class="pagination-btn ${clientCurrentPage >= totalPages ? 'disabled' : ''}" 
                onclick="goToOpportunityPage(${clientCurrentPage + 1})" title="Next Page">
          <i data-lucide="chevron-right"></i>
        </button>
      `;
      paginationWrap.innerHTML = pagesHtml;
    }
  }

  if (window.lucide) {
    lucide.createIcons();
  }
}

function renderOpportunityDetailHtml(opp) {
  const isUser = document.body && document.body.getAttribute('data-mode') === 'user';
  const tasksList = (opp.tasks && opp.tasks.length > 0) ? opp.tasks : [
    'Participate actively in scheduled community service activities.',
    'Work collaboratively with other registered volunteers.',
    'Follow the organizer’s safety and waste disposal instructions.'
  ];

  return `
    <div class="detail-hero-banner">
      <img src="${opp.image}" alt="${opp.title}" onerror="this.src='${opp.fallbackImg}'">
    </div>
    <div class="detail-body">
      <div class="detail-header-section">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 12px; gap: 12px;">
          <span class="tag-badge cause">${opp.cause}</span>
          <a href="/opportunities/${opp.id}" class="view-full-page-link" title="Open full detail page">
            <i data-lucide="external-link"></i> Full Page View
          </a>
        </div>
        <div class="opp-header-row"><h1 class="detail-title">${opp.title}</h1>${bookmarkButton(opp.id)}</div>
        <p class="detail-org-name">${opp.org}</p>
        <p class="opp-desc" style="font-size: 16px;">${opp.description}</p>
      </div>

      <!-- Quick Info Bar (Figma Node 308:42930) -->
      <div class="quick-info-grid">
        <div class="info-box">
          <div class="label">Date & Time</div>
          <div class="val">${opp.time || opp.schedule}</div>
        </div>
        <div class="info-box">
          <div class="label">Location</div>
          <div class="val">${opp.city}</div>
        </div>
        <div class="info-box">
          <div class="label">Available Slots</div>
          <div class="val">${opp.capacity} volunteers</div>
        </div>
        <div class="info-box">
          <div class="label">Suitable for</div>
          <div class="val">${opp.goodFor}</div>
        </div>
      </div>

      <h3 class="detail-section-title">About this opportunity</h3>
      <p class="detail-text">${opp.about || opp.description}</p>

      ${opp.requirements ? `
        <h3 class="detail-section-title">Requirements & What to Bring</h3>
        <p class="detail-text">${opp.requirements}</p>
      ` : ''}

      <h3 class="detail-section-title">What you'll do</h3>
      <ul class="bullet-checklist">
        ${tasksList.map(task => `
          <li>
            <i data-lucide="check" class="checklist-icon"></i>
            <span>${task}</span>
          </li>
        `).join('')}
      </ul>

      <!-- After the activity Notice (Figma TC_HH_011) -->
      <div class="after-activity-notice">
        <h4>After the activity</h4>
        <p>Your attendance and volunteer hours will be reviewed by the organization before they appear as verified hours in your HelpHive account.</p>
      </div>

      <!-- Action Button -->
      <div class="detail-cta-wrap">
        ${isUser ? `
          <form action="/opportunities/${opp.id}/register" method="POST">
            <button type="submit" class="btn btn-cause btn-full" style="padding: 16px; font-size: 18px;">
              Confirm Registration Now
            </button>
          </form>
        ` : `
          <button type="button" class="btn btn-cause btn-full" style="padding: 16px; font-size: 18px;" onclick="closeModal('opportunity-modal'); openModal('login-modal');">
            Log In to Register
          </button>
        `}
      </div>
    </div>
  `;
}

function openOpportunityDetails(oppId) {
  const opp = getOpportunityById(oppId);
  const targetId = opp ? opp.id : oppId;
  window.location.href = `/opportunities/${targetId}`;
}

function viewOpportunityDetails(oppId) {
  openOpportunityDetails(oppId);
}

/* ========================================================
   VOLUNTEER REGISTRATION FLOW
   ======================================================== */
function startVolunteerRegistration(oppId) {
  const isUser = document.body && document.body.getAttribute('data-mode') === 'user';
  if (!isUser) {
    if (typeof openModal === 'function') {
      openModal('login-modal');
    }
    showToast('Please log in to register for opportunities.');
    return;
  }
  const opp = getOpportunityById(oppId);
  if (opp) {
    selectedOpportunity = opp;
    const titleEl = document.getElementById('reg-form-opp-title');
    if (titleEl) titleEl.textContent = opp.title;
    const orgEl = document.getElementById('reg-form-opp-org');
    if (orgEl) orgEl.textContent = `${opp.org} • ${opp.time || opp.schedule || ''}`;
  }
  navigateTo('volunteer-reg');
}

function handleRegistrationSubmit(e) {
  e.preventDefault();

  const opp = selectedOpportunity;
  // Automatically switch to User layer if in guest mode
  if (currentLayer === 'guest') {
    switchLayer('user');
  }

  // Add to applications
  myApplications.unshift({
    oppId: opp.id,
    title: opp.title,
    org: opp.org,
    cause: opp.cause,
    location: opp.city,
    date: opp.time,
    status: 'Pending Review',
    statusNote: 'Please wait while the organization reviews your registration.'
  });

  document.getElementById('confirm-opp-name').innerHTML = `
    Your registration for <strong>${opp.title}</strong> has been submitted successfully.
  `;

  renderApplicationsList();
  navigateTo('registration-confirmed');
  showToast('Registration submitted successfully!');
}

function handleOrgRegisterSubmit(e) {
  e.preventDefault();
  showToast('Organization Registration Submitted! Our team will review your application.');
  setTimeout(() => {
    navigateTo('home');
  }, 1200);
}

/* ========================================================
   APPLICATIONS & SAVED OPPORTUNITIES
   ======================================================== */
function renderApplicationsList() {
  const container = document.getElementById('applications-container');
  if (!container) return;

  container.innerHTML = myApplications.map(app => `
    <div class="application-card">
      <div class="app-meta">
        <span class="tag-badge cause" style="margin-bottom: 8px; display: inline-block;">${app.cause}</span>
        <h3>${app.title}</h3>
        <p>${app.org} • ${app.location} • ${app.date}</p>
        <p style="font-size: 13px; color: #a16207; margin-top: 4px;">${app.statusNote}</p>
      </div>
      <div class="app-side">
        <span class="status-badge ${app.status.toLowerCase().includes('pending') ? 'pending' : 'approved'}">
          ${app.status}
        </span>
        <button type="button" class="btn btn-ghost" onclick="viewOpportunityDetails('${app.oppId}')">
          View Opportunity
        </button>
      </div>
    </div>
  `).join('');

  if (window.lucide) {
    lucide.createIcons();
  }
}

/**
 * Render a role-aware bookmark for dynamically rendered cards and detail dialogs.
 */
function bookmarkButton(id) {
  if (!['guest', 'volunteer'].includes(document.body.dataset.bookmarkRole)) return '';
  const key = String(Number(id));
  const saved = savedOpportunities.has(key);
  const title = saved ? 'Remove bookmark' : 'Save opportunity';
  return `<button type="button" class="bookmark-btn ${saved ? 'saved' : ''}" data-bookmark="${key}"
            aria-label="${title}" title="${title}" aria-pressed="${saved}"
            onclick="toggleSaveOpportunity(event, this.dataset.bookmark)">
            <i data-lucide="bookmark"></i></button>`;
}

const pendingBookmarks = new Set();
window.addEventListener('pageshow', event => {
  if (event.persisted && document.querySelector('[data-bookmark], #saved-opportunities-container')) {
    window.location.reload();
  }
});

/** Synchronize every occurrence without replacing search results or the saved list. */
function bookmarkFeedback(message) {
  const region = document.getElementById('bookmark-feedback');
  if (region) region.textContent = message;
  showToast(message);
}

function paintBookmark(key, saved, count) {
  if (saved) savedOpportunities.add(key);
  else savedOpportunities.delete(key);
  document.querySelectorAll(`[data-bookmark="${key}"]`).forEach(button => {
    button.classList.toggle('saved', saved);
    button.setAttribute('aria-pressed', String(saved));
    button.title = saved ? 'Remove bookmark' : 'Save opportunity';
    button.setAttribute('aria-label', button.title);
    button.setAttribute('aria-busy', String(pendingBookmarks.has(key)));
  });
  document.querySelectorAll('[data-saved-count]').forEach(label => {
    label.textContent = String(count);
  });
}

/** Optimistic changes are rolled back on session, CSRF, network and database errors. */
async function toggleSaveOpportunity(event, id) {
  event.preventDefault();
  event.stopPropagation();
  const role = document.body.dataset.bookmarkRole;
  if (role === 'guest') {
    openModal('login-modal');
    return;
  }
  const key = String(id);
  if (role !== 'volunteer' || !/^[1-9]\d*$/.test(key)) return;
  if (pendingBookmarks.size) {
    bookmarkFeedback('Please wait for the current bookmark update.');
    return;
  }

  const wasSaved = savedOpportunities.has(key);
  const before = Number(document.querySelector('[data-saved-count]')?.textContent ?? savedOpportunities.size);
  const action = wasSaved ? 'unsave' : 'save';
  const container = document.getElementById('saved-opportunities-container');
  const card = container?.querySelector(`[data-opportunity-id="${key}"]`);
  const empty = document.getElementById('saved-empty');
  pendingBookmarks.add(key);
  paintBookmark(key, !wasSaved, before + (wasSaved ? -1 : 1));
  if (card && wasSaved) card.hidden = true;
  try {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
    if (!csrf) throw new Error('Reload the page to refresh your session.');
    const response = await fetch(`/opportunities/${key}/${action}`, {
      method: 'POST', credentials: 'same-origin', redirect: 'error',
      headers: { Accept: 'application/json' },
      body: new URLSearchParams({ csrf })
    });
    if (response.status === 419) throw new Error('Session expired. Reload this page and try again.');
    if (response.status === 403) throw new Error('Only volunteer accounts can save opportunities.');
    const data = await response.json();
    if (!response.ok || data.status !== 'ok' || String(data.id) !== key || data.saved !== !wasSaved || !Number.isInteger(data.count)) {
      throw new Error(data.message || 'Bookmark update failed.');
    }
    paintBookmark(key, data.saved, data.count);
    if (card && !data.saved) {
      card.remove();
      if (empty) empty.hidden = Boolean(container.querySelector('[data-opportunity-id]'));
    }
    bookmarkFeedback(data.saved ? 'Opportunity saved.' : 'Bookmark removed.');
  } catch (error) {
    paintBookmark(key, wasSaved, before);
    if (card) card.hidden = false;
    bookmarkFeedback(error instanceof TypeError || error instanceof SyntaxError
      ? 'Bookmark update failed. Check your connection or sign in again.' : error.message);
  } finally {
    pendingBookmarks.delete(key);
    document.querySelectorAll(`[data-bookmark="${key}"]`).forEach(button => button.removeAttribute('aria-busy'));
  }
}

/* ========================================================
   SEARCH & FILTERS (Philippine Cities, Proximity & Distance)
   ======================================================== */
const PH_REGIONS = {
  cebu: {
    province: 'Cebu',
    cities: ['cebu city', 'lapu-lapu city', 'mandaue city', 'talisay city', 'olango island'],
    distances: {
      'lapu-lapu city': { 'mandaue city': 5, 'cebu city': 10, 'olango island': 8, 'talisay city': 18 },
      'mandaue city': { 'lapu-lapu city': 5, 'cebu city': 6, 'talisay city': 14, 'olango island': 13 },
      'cebu city': { 'mandaue city': 6, 'lapu-lapu city': 10, 'talisay city': 8, 'olango island': 18 },
      'olango island': { 'lapu-lapu city': 8, 'mandaue city': 13, 'cebu city': 18, 'talisay city': 25 }
    }
  },
  ncr: {
    province: 'Metro Manila (NCR)',
    cities: ['manila', 'quezon city', 'makati city', 'taguig city', 'pasig city', 'mandaluyong city', 'pasay city', 'parañaque city'],
    distances: {
      'manila': { 'makati city': 8, 'pasay city': 6, 'quezon city': 12, 'mandaluyong city': 9, 'taguig city': 12, 'pasig city': 14 },
      'quezon city': { 'manila': 12, 'pasig city': 10, 'mandaluyong city': 10, 'makati city': 15, 'taguig city': 18 },
      'makati city': { 'taguig city': 4, 'pasay city': 5, 'mandaluyong city': 4, 'manila': 8, 'pasig city': 8, 'quezon city': 15 },
      'taguig city': { 'makati city': 4, 'pasig city': 6, 'pasay city': 7, 'mandaluyong city': 7, 'manila': 12, 'quezon city': 18 },
      'pasig city': { 'mandaluyong city': 4, 'taguig city': 6, 'makati city': 8, 'quezon city': 10, 'manila': 14 }
    }
  },
  davao: {
    province: 'Davao del Sur',
    cities: ['davao city'],
    distances: {}
  }
};

function checkDistanceMatch(oppCity, selectedLoc, distanceVal) {
  if (!distanceVal) return true; // Any Distance
  const normOpp = (oppCity || '').toLowerCase();
  const normLoc = (selectedLoc || '').toLowerCase();
  const isAny = !normLoc || normLoc === 'any' || normLoc === 'any city / province' || normLoc === 'all';

  // When location is Any and distance is selected
  if (isAny) {
    if (distanceVal === 'province' || distanceVal === '' || parseFloat(distanceVal) >= 15) {
      return true;
    }
    // For smaller distances, check against major city clusters
    return checkDistanceMatch(oppCity, 'cebu city', distanceVal) || checkDistanceMatch(oppCity, 'manila', distanceVal);
  }

  const baseLoc = normLoc;

  // Province-level filter
  if (distanceVal === 'province') {
    for (const reg of Object.values(PH_REGIONS)) {
      const matchBase = reg.cities.some(c => baseLoc.includes(c)) || baseLoc.includes(reg.province.toLowerCase());
      if (matchBase) {
        return reg.cities.some(c => normOpp.includes(c)) || normOpp.includes(reg.province.toLowerCase());
      }
    }
    return normOpp.includes(baseLoc);
  }

  const radiusKm = parseFloat(distanceVal);
  if (isNaN(radiusKm)) return true;

  // Exact same city matches within any non-zero radius
  for (const reg of Object.values(PH_REGIONS)) {
    for (const city of reg.cities) {
      if (baseLoc.includes(city) && normOpp.includes(city)) {
        return true;
      }
    }
    // Check known matrix distance
    for (const [fromCity, toMap] of Object.entries(reg.distances)) {
      if (baseLoc.includes(fromCity)) {
        for (const [toCity, dist] of Object.entries(toMap)) {
          if (normOpp.includes(toCity) && dist <= radiusKm) {
            return true;
          }
        }
      }
    }
  }

  // Fallback: if radius is 25km or 50km and same province cluster
  if (radiusKm >= 25) {
    for (const reg of Object.values(PH_REGIONS)) {
      if (reg.cities.some(c => baseLoc.includes(c)) && reg.cities.some(c => normOpp.includes(c))) {
        return true;
      }
    }
  }

  return false;
}

function getFilteredOpportunities() {
  const kwEl = document.getElementById('search-keyword');
  const keyword = (kwEl ? kwEl.value : '').toLowerCase().trim();

  const locEl = document.getElementById('search-location');
  const rawLoc = (locEl ? locEl.value : '').trim();
  const location = rawLoc.toLowerCase();
  const isAnyLocation = !location || location === 'any' || location === 'any city / province' || location === 'all';

  const distEl = document.getElementById('filter-distance');
  const distance = distEl ? distEl.value : '';

  const dateFromEl = document.getElementById('search-date-from');
  const dateFrom = dateFromEl ? dateFromEl.value : '';
  const dateToEl = document.getElementById('search-date-to');
  const dateTo = dateToEl ? dateToEl.value : '';

  const checkedLocs = Array.from(document.querySelectorAll('input[name="locType"]:checked')).map(cb => cb.value);
  if (checkedLocs.length === document.querySelectorAll('input[name="locType"]').length) checkedLocs.length = 0;
  const checkedCauses = Array.from(document.querySelectorAll('input[name="causeArea"]:checked')).map(cb => cb.value);
  if (checkedCauses.length === document.querySelectorAll('input[name="causeArea"]').length) checkedCauses.length = 0;
  const checkedGoodFor = Array.from(document.querySelectorAll('input[name="goodFor"]:checked')).map(cb => cb.value);
  if (checkedGoodFor.length === document.querySelectorAll('input[name="goodFor"]').length) checkedGoodFor.length = 0;
  const checkedDuration = Array.from(document.querySelectorAll('input[name="duration"]:checked')).map(cb => cb.value);
  if (checkedDuration.length === document.querySelectorAll('input[name="duration"]').length) checkedDuration.length = 0;
  const checkedSkills = Array.from(document.querySelectorAll('input[name="skills"]:checked')).map(cb => cb.value);
  if (checkedSkills.length === document.querySelectorAll('input[name="skills"]').length) checkedSkills.length = 0;

  const dataset = getAllOpportunities();

  return dataset.filter(opp => {
    // 1. Keyword match
    if (keyword) {
      const match = (opp.title && opp.title.toLowerCase().includes(keyword)) ||
                    (opp.org && opp.org.toLowerCase().includes(keyword)) ||
                    (opp.description && opp.description.toLowerCase().includes(keyword)) ||
                    (opp.skills && opp.skills.toLowerCase().includes(keyword)) ||
                    (opp.cause && opp.cause.toLowerCase().includes(keyword)) ||
                    (opp.city && opp.city.toLowerCase().includes(keyword));
      if (!match) return false;
    }

    // 2. City / Province match (Default is Any)
    if (!isAnyLocation && !distance) {
      const locMatch = opp.city.toLowerCase().includes(location);
      if (!locMatch) return false;
    }

    // 3. Distance match
    if (distance) {
      if (!checkDistanceMatch(opp.city, isAnyLocation ? '' : location, distance)) {
        return false;
      }
    }

    // 4. Location Type (On-site / Remote)
    if (checkedLocs.length > 0 && !checkedLocs.includes(opp.type)) return false;

    // 5. Cause Areas
    if (checkedCauses.length > 0) {
      const causeMatch = checkedCauses.some(c => opp.cause.toLowerCase().includes(c.toLowerCase()));
      if (!causeMatch) return false;
    }

    // 6. Good For
    if (checkedGoodFor.length > 0) {
      const goodMatch = checkedGoodFor.some(g => opp.goodFor.toLowerCase().includes(g.toLowerCase()));
      if (!goodMatch) return false;
    }

    // 7. Duration
    if (checkedDuration.length > 0) {
      const durMatch = checkedDuration.some(d => opp.duration.toLowerCase().includes(d.toLowerCase()));
      if (!durMatch) return false;
    }

    // 8. Skills
    if (checkedSkills.length > 0) {
      const oppSkill = (opp.skills || '').toLowerCase();
      const skillMatch = oppSkill === 'none' || checkedSkills.some(s => oppSkill.includes(s.toLowerCase()));
      if (!skillMatch) return false;
    }

    // 9. Date filter
    if (dateFrom && opp.schedule) {
      const oppDate = new Date(opp.schedule);
      if (!isNaN(oppDate.getTime())) {
        const fromDate = new Date(dateFrom + 'T00:00:00');
        if (oppDate < fromDate) return false;
      }
    }
    if (dateTo && opp.schedule) {
      const oppDate = new Date(opp.schedule);
      if (!isNaN(oppDate.getTime())) {
        const toDate = new Date(dateTo + 'T23:59:59');
        if (oppDate > toDate) return false;
      }
    }

    return true;
  });
}

function applyFilters() {
  const filtered = getFilteredOpportunities();
  const results = document.querySelector('[data-server-results]');
  if (!results) {
    renderOpportunitiesList(filtered);
    return;
  }
  const matches = new Set(filtered.map(item => String(item.id)));
  const cards = results.querySelectorAll('[data-opportunity-id]');
  cards.forEach(card => { card.hidden = !matches.has(card.dataset.opportunityId); });
  const empty = document.getElementById('filtered-empty');
  if (empty) empty.hidden = !cards.length || matches.size !== 0;
  const badge = document.querySelector('.results-header [aria-live]');
  if (badge) {
    badge.dataset.original ??= badge.textContent.trim();
    badge.textContent = matches.size === cards.length ? badge.dataset.original : matches.size + ' on this page';
  }
}

/** Submit text, location and calendar fields to the full, paginated search. */
function handleSearchSubmit(event) {
  const form = event.currentTarget;
  const from = document.getElementById('search-date-from');
  const to = document.getElementById('search-date-to');
  if (from.value && to.value && to.value < from.value) {
    event.preventDefault();
    to.setCustomValidity('Select an end date on or after the start date.');
    to.reportValidity();
    return;
  }
  const location = form.elements.namedItem('location');
  if (location && ['any', 'all'].includes(location.value.trim().toLowerCase())) location.value = '';
}

document.addEventListener('DOMContentLoaded', () => {
  const form = document.getElementById('search-filter-form');
  if (!form) return;
  const clearDateError = () => form.elements.namedItem('date_to').setCustomValidity('');
  document.querySelectorAll('.listing-filters input[type=date]').forEach(el => el.addEventListener('input', clearDateError));
  const disclosure = document.querySelector('.listing-filters');
  if (disclosure) {
    const desktop = window.matchMedia('(min-width: 769px)');
    const update = () => { disclosure.open = desktop.matches; };
    update();
    desktop.addEventListener('change', update);
  }
  document.querySelectorAll('.filter-chip[onclick]').forEach(control => {
    const panel = control.nextElementSibling;
    if (!panel?.id) return;
    control.setAttribute('aria-controls', panel.id);
    const sync = () => control.setAttribute('aria-expanded', String(panel.classList.contains('show')));
    sync();
    new MutationObserver(sync).observe(panel, { attributes: true, attributeFilter: ['class'] });
    panel.addEventListener('keydown', event => {
      if (event.key === 'Escape') {
        panel.classList.remove('show');
        control.focus();
      }
    });
  });
});

/* Location (City/Province Philippines) Handlers */
function showLocationDropdown() {
  const panel = document.getElementById('location-dropdown-panel');
  if (panel) panel.classList.add('show');
}

function hideLocationDropdown() {
  const panel = document.getElementById('location-dropdown-panel');
  if (panel) panel.classList.remove('show');
}

function selectLocation(val) {
  const input = document.getElementById('search-location');
  const cleanVal = (!val || val.toLowerCase() === 'any' || val.toLowerCase().includes('all')) ? 'Any' : val;
  if (input) input.value = cleanVal;
  hideLocationDropdown();

  // Update active state on location options
  document.querySelectorAll('.location-opt').forEach(btn => {
    if ((cleanVal === 'Any' && (btn.textContent.includes('Any City') || btn.textContent.includes('All Cities'))) ||
        (cleanVal !== 'Any' && btn.textContent.trim().toLowerCase() === cleanVal.toLowerCase())) {
      btn.classList.add('active');
    } else {
      btn.classList.remove('active');
    }
  });

  applyFilters();
}

function clearLocation() {
  const input = document.getElementById('search-location');
  if (input) input.value = 'Any';
  const list = document.getElementById('location-options-list');
  if (list) {
    list.querySelectorAll('.location-opt, .location-group-title').forEach(el => el.style.display = '');
  }
  document.querySelectorAll('.location-opt').forEach(btn => {
    if (btn.textContent.includes('Any City') || btn.textContent.includes('All Cities')) {
      btn.classList.add('active');
    } else {
      btn.classList.remove('active');
    }
  });
  applyFilters();
}

function handleLocationInput() {
  const input = document.getElementById('search-location');
  const query = (input?.value || '').toLowerCase().trim();
  const panel = document.getElementById('location-dropdown-panel');
  if (panel) panel.classList.add('show');

  const list = document.getElementById('location-options-list');
  if (list) {
    const opts = list.querySelectorAll('.location-opt');
    opts.forEach(opt => {
      const txt = opt.textContent.toLowerCase();
      if (!query || query === 'any' || txt.includes(query)) {
        opt.style.display = '';
      } else {
        opt.style.display = 'none';
      }
    });
  }

  applyFilters();
}

/* Distance Filter Handlers */
function selectDistance(val, label) {
  const input = document.getElementById('filter-distance');
  const lbl = document.getElementById('distance-label');
  if (input) input.value = val;
  if (lbl) lbl.textContent = label;

  document.querySelectorAll('.distance-opt').forEach(btn => {
    if ((val === '' && btn.textContent.includes('Any Distance')) ||
        (val !== '' && btn.getAttribute('onclick')?.includes(`'${val}'`))) {
      btn.classList.add('active');
    } else {
      btn.classList.remove('active');
    }
  });

  const panel = document.getElementById('dropdown-distance');
  if (panel) panel.classList.remove('show');

  applyFilters();
}

function toggleDropdown(panelId) {
  const panel = document.getElementById(panelId);
  if (!panel) return;
  const isShown = panel.classList.contains('show');
  document.querySelectorAll('.filter-panel').forEach(p => p.classList.remove('show'));
  if (!isShown) {
    panel.classList.add('show');
  }
}

function resetFilters(groupName) {
  document.querySelectorAll(`input[name="${groupName}"]`).forEach(cb => cb.checked = false);
  applyFilters();
}

function selectAll(groupName) {
  document.querySelectorAll(`input[name="${groupName}"]`).forEach(cb => cb.checked = true);
  applyFilters();
}

function resetAllFilters() {
  if (document.querySelector('[data-server-results]')) {
    window.location.assign('/opportunities');
    return;
  }
  const kw = document.getElementById('search-keyword');
  if (kw) kw.value = '';

  const dateFromEl = document.getElementById('search-date-from');
  if (dateFromEl) dateFromEl.value = '';

  const dateToEl = document.getElementById('search-date-to');
  if (dateToEl) dateToEl.value = '';

  const loc = document.getElementById('search-location');
  if (loc) loc.value = 'Any';

  const dist = document.getElementById('filter-distance');
  if (dist) dist.value = '';

  const distLbl = document.getElementById('distance-label');
  if (distLbl) distLbl.textContent = 'Distance';

  document.querySelectorAll('.distance-opt').forEach(btn => {
    if (btn.textContent.includes('Any Distance')) {
      btn.classList.add('active');
    } else {
      btn.classList.remove('active');
    }
  });

  document.querySelectorAll('.location-opt').forEach(btn => {
    if (btn.textContent.includes('Any City') || btn.textContent.includes('All Cities')) {
      btn.classList.add('active');
    } else {
      btn.classList.remove('active');
    }
  });

  document.querySelectorAll('.filter-panel input[type="checkbox"]').forEach(cb => {
    cb.checked = true;
  });

  const list = document.getElementById('location-options-list');
  if (list) {
    list.querySelectorAll('.location-opt, .location-group-title').forEach(el => el.style.display = '');
  }

  hideLocationDropdown();
  const distPanel = document.getElementById('dropdown-distance');
  if (distPanel) distPanel.classList.remove('show');
  document.querySelectorAll('.filter-panel').forEach(p => p.classList.remove('show'));

  applyFilters();
  window.history.replaceState({}, '', '/opportunities');
}

function filterCauseAndSearch(causeName) {
  document.querySelectorAll('input[name="causeArea"]').forEach(cb => {
    cb.checked = (cb.value === causeName);
  });
  navigateTo('search');
  applyFilters();
}

/* ========================================================
   ROLE SELECTOR DROPDOWN ("I want to join as")
   ======================================================== */
function toggleSignupLocationDropdown(dropdownId) {
  const el = document.getElementById(dropdownId);
  if (!el) return;
  const isOpen = el.classList.contains('open');
  document.querySelectorAll('.custom-location-dropdown').forEach(d => d.classList.remove('open'));
  if (!isOpen) {
    el.classList.add('open');
    adjustSignupLocationMenuDirection(el);
  }
  el.querySelector('.location-dropdown-trigger')?.setAttribute('aria-expanded', String(!isOpen));
}

function adjustSignupLocationMenuDirection(container) {
  const menu = container.querySelector('.signup-location-menu');
  const trigger = container.querySelector('.location-dropdown-trigger');
  if (!menu || !trigger) return;

  const triggerRect = trigger.getBoundingClientRect();
  const menuHeight = 240;
  const spaceBelow = window.innerHeight - triggerRect.bottom;
  const spaceAbove = triggerRect.top;

  // If not enough space below (< 240px) but more space above, open upward
  if (spaceBelow < menuHeight && spaceAbove > spaceBelow) {
    menu.classList.add('drop-up');
    menu.classList.remove('drop-down');
  } else {
    menu.classList.add('drop-down');
    menu.classList.remove('drop-up');
  }
}

function selectSignupLocation(locVal, optionEl) {
  const input = document.getElementById('signup-location-input');
  const display = document.getElementById('signup-location-display');
  const dropdown = document.getElementById('signup-location-dropdown');
  const trigger = dropdown ? dropdown.querySelector('.location-dropdown-trigger') : null;

  if (input) input.value = locVal;
  if (display) {
    display.textContent = locVal;
    display.classList.remove('is-placeholder');
  }

  if (trigger) {
    trigger.classList.remove('field-invalid');
    trigger.setAttribute('aria-expanded', 'false');
  }

  if (dropdown) {
    dropdown.querySelectorAll('.location-dropdown-item').forEach(item => item.classList.remove('selected'));
    if (optionEl) optionEl.classList.add('selected');
    dropdown.classList.remove('open');
  }
}
document.addEventListener('DOMContentLoaded', () => {
  const dropdown = document.getElementById('signup-location-dropdown');
  if (!dropdown) return;
  const trigger = dropdown.querySelector('.location-dropdown-trigger');
  const options = [...dropdown.querySelectorAll('[role=option]')];
  options.forEach(option => {
    option.tabIndex = 0;
    option.setAttribute('aria-selected', String(option.classList.contains('selected')));
  });
  dropdown.addEventListener('keydown', event => {
    const index = options.indexOf(document.activeElement);
    if (event.key === 'Escape') {
      dropdown.classList.remove('open');
      trigger.setAttribute('aria-expanded', 'false');
      trigger.focus();
    } else if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
      event.preventDefault();
      if (!dropdown.classList.contains('open')) toggleSignupLocationDropdown(dropdown.id);
      options[(index + (event.key === 'ArrowDown' ? 1 : -1) + options.length) % options.length]?.focus();
    } else if ((event.key === 'Enter' || event.key === ' ') && index >= 0) {
      event.preventDefault();
      options[index].click();
      options.forEach(option => option.setAttribute('aria-selected', String(option === options[index])));
      trigger.focus();
    }
  });
  new MutationObserver(() => trigger.setAttribute('aria-expanded', String(dropdown.classList.contains('open'))))
    .observe(dropdown, {attributes:true, attributeFilter:['class']});
});
function toggleRoleDropdown(dropdownId) {
  const el = document.getElementById(dropdownId);
  if (!el) return;
  const isOpen = el.classList.contains('open');
  document.querySelectorAll('.custom-role-dropdown').forEach(d => d.classList.remove('open'));
  if (!isOpen) {
    el.classList.add('open');
  }
}

function selectRole(dropdownId, roleVal, roleTitle, roleDesc, icon) {
  const container = document.getElementById(dropdownId);
  if (!container) return;

  const prefix = dropdownId.replace('-dropdown', '');
  const input = document.getElementById(`${prefix}-input`);
  const titleEl = document.getElementById(`${prefix}-title`);
  const descEl = document.getElementById(`${prefix}-desc`);
  const iconEl = document.getElementById(`${prefix}-icon`);

  if (input) input.value = roleVal;
  if (titleEl) titleEl.textContent = roleTitle;
  if (descEl) descEl.textContent = roleDesc;
  if (iconEl) {
    iconEl.innerHTML = `<i data-lucide="${icon}"></i>`;
  }

  container.querySelectorAll('.role-dropdown-option').forEach(opt => {
    if (opt.getAttribute('data-role') === roleVal) {
      opt.classList.add('selected');
      opt.setAttribute('aria-selected', 'true');
    } else {
      opt.classList.remove('selected');
      opt.setAttribute('aria-selected', 'false');
    }
  });

  container.classList.remove('open');
  if (window.lucide) {
    lucide.createIcons();
  }
}

/* ========================================================
   PROFILE MENU
   ======================================================== */
function toggleProfileMenu() {
  const dropdown = document.getElementById('profile-dropdown');
  const btn = document.getElementById('profile-dropdown-btn');
  if (dropdown) dropdown.classList.toggle('show');
  if (btn) btn.classList.toggle('open');
}

/* ========================================================
   MODALS (Login / Signup / Opportunity Details)
   ======================================================== */
function openModal(modalId) {
  const modal = document.getElementById(modalId);
  if (modal) {
    modal.classList.add('active');
    if (window.lucide) {
      lucide.createIcons();
    }
  }
}

function closeModal(modalId) {
  const modal = document.getElementById(modalId);
  if (modal) modal.classList.remove('active');
  try {
    const url = new URL(window.location.href);
    if (url.searchParams.has('modal')) {
      url.searchParams.delete('modal');
      const cleanUrl = url.pathname + (url.search ? url.search : '') + url.hash;
      window.history.replaceState({}, '', cleanUrl);
    }
  } catch (err) {}
}

function handleBackdropClick(e, modalId) {
  if (e.target.id === modalId) {
    closeModal(modalId);
  }
}

function switchModal(currentId, targetId) {
  closeModal(currentId);
  openModal(targetId);
  try {
    const url = new URL(window.location.href);
    if (targetId === 'login-modal') {
      url.searchParams.set('modal', 'login');
    } else if (targetId === 'signup-modal') {
      url.searchParams.set('modal', 'signup');
    }
    const cleanUrl = url.pathname + (url.search ? url.search : '') + url.hash;
    window.history.replaceState({}, '', cleanUrl);
  } catch (err) {}
}

function mockSocialLogin(provider) {
  showToast(`Logged in successfully via ${provider}!`);
  closeModal('login-modal');
  closeModal('signup-modal');
  switchLayer('user');
}

function handleLoginSubmit(e) {
  e.preventDefault();
  closeModal('login-modal');
  switchLayer('user');
  showToast('Logged in successfully as John Smith!');
}

function handleSignupSubmit(e) {
  e.preventDefault();
  closeModal('signup-modal');
  switchLayer('user');
  showToast('Account created successfully! Welcome to HelpHive.');
}

function openContactModal() {
  alert('Contact HelpHive Support:\nEmail: support@helphive.org\nPhone: +63 32 123 4567\nLocation: Cebu City, Philippines');
}

/* ========================================================
   FAQ ACCORDION
   ======================================================== */
function toggleFaq(btn) {
  const item = btn.closest('.faq-item');
  if (item) {
    item.classList.toggle('active');
  }
}

/* ========================================================
   TOAST NOTIFICATION
   ======================================================== */
function showToast(msg) {
  const toast = document.getElementById('toast');
  const text = document.getElementById('toast-text');
  if (!toast || !text) return;

  text.textContent = msg;
  toast.classList.add('show');
  setTimeout(() => {
    toast.classList.remove('show');
  }, 3500);
}
