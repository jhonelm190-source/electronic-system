// ElectroHub — Crisp Offline SVG Illustrations for Electronics Products & Branding

const ELECTRO_ICONS = {
  logo: (size = 36, light = false) => `
    <svg width="${size}" height="${size}" viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg">
      <rect width="40" height="40" rx="10" fill="${light ? 'rgba(255,255,255,0.18)' : '#1D4ED8'}"/>
      <path d="M22 7L11 22H20L18 33L29 18H20L22 7Z" fill="#FFFFFF" stroke="#FFFFFF" stroke-width="1.2" stroke-linejoin="round"/>
    </svg>`,

  laptop: `
    <svg width="96" height="96" viewBox="0 0 96 96" fill="none" xmlns="http://www.w3.org/2000/svg">
      <rect x="16" y="20" width="64" height="44" rx="5" fill="#1F2937" stroke="#7D1924" stroke-width="2.5"/>
      <rect x="21" y="25" width="54" height="34" rx="2" fill="#FDF2F3"/>
      <path d="M36 42L44 34L52 42L60 32" stroke="#7D1924" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
      <path d="M8 66H88L82 74H14L8 66Z" fill="#374151"/>
      <rect x="40" y="68" width="16" height="2.5" rx="1" fill="#9CA3AF"/>
    </svg>`,

  desktop: `
    <svg width="96" height="96" viewBox="0 0 96 96" fill="none" xmlns="http://www.w3.org/2000/svg">
      <rect x="12" y="20" width="48" height="36" rx="4" fill="#1F2937" stroke="#7D1924" stroke-width="2.5"/>
      <rect x="16" y="24" width="40" height="28" rx="2" fill="#FDF2F3"/>
      <rect x="31" y="56" width="10" height="10" fill="#4B5563"/>
      <rect x="24" y="66" width="24" height="4" rx="2" fill="#374151"/>
      <rect x="65" y="18" width="20" height="52" rx="4" fill="#1F2937" stroke="#7D1924" stroke-width="2.5"/>
      <circle cx="75" cy="30" r="4" fill="#7D1924"/>
      <rect x="70" y="42" width="10" height="3" rx="1.5" fill="#9CA3AF"/>
      <rect x="70" y="48" width="10" height="3" rx="1.5" fill="#9CA3AF"/>
    </svg>`,

  monitor: `
    <svg width="96" height="96" viewBox="0 0 96 96" fill="none" xmlns="http://www.w3.org/2000/svg">
      <rect x="12" y="18" width="72" height="46" rx="5" fill="#1F2937" stroke="#7D1924" stroke-width="2.5"/>
      <rect x="17" y="23" width="62" height="36" rx="2" fill="#FDF2F3"/>
      <circle cx="48" cy="41" r="10" fill="#7D1924" fill-opacity="0.18" stroke="#7D1924" stroke-width="2"/>
      <rect x="42" y="64" width="12" height="10" fill="#4B5563"/>
      <rect x="30" y="74" width="36" height="5" rx="2.5" fill="#374151"/>
    </svg>`,

  smartphone: `
    <svg width="96" height="96" viewBox="0 0 96 96" fill="none" xmlns="http://www.w3.org/2000/svg">
      <rect x="30" y="12" width="36" height="72" rx="7" fill="#1F2937" stroke="#7D1924" stroke-width="2.5"/>
      <rect x="34" y="19" width="28" height="56" rx="3" fill="#FDF2F3"/>
      <rect x="43" y="15" width="10" height="2" rx="1" fill="#6B7280"/>
      <circle cx="48" cy="79" r="2.2" fill="#9CA3AF"/>
      <rect x="39" y="28" width="18" height="12" rx="3" fill="#7D1924"/>
      <rect x="39" y="45" width="18" height="4" rx="2" fill="#D1D5DB"/>
      <rect x="39" y="53" width="12" height="4" rx="2" fill="#D1D5DB"/>
    </svg>`,

  headphones: `
    <svg width="96" height="96" viewBox="0 0 96 96" fill="none" xmlns="http://www.w3.org/2000/svg">
      <path d="M22 50V44C22 29.6 33.6 18 48 18C62.4 18 74 29.6 74 44V50" stroke="#1F2937" stroke-width="5" stroke-linecap="round"/>
      <rect x="16" y="46" width="14" height="28" rx="7" fill="#7D1924"/>
      <rect x="66" y="46" width="14" height="28" rx="7" fill="#7D1924"/>
      <rect x="20" y="51" width="5" height="18" rx="2.5" fill="#FDF2F3"/>
      <rect x="71" y="51" width="5" height="18" rx="2.5" fill="#FDF2F3"/>
    </svg>`,

  speaker: `
    <svg width="96" height="96" viewBox="0 0 96 96" fill="none" xmlns="http://www.w3.org/2000/svg">
      <rect x="26" y="14" width="44" height="68" rx="10" fill="#1F2937" stroke="#7D1924" stroke-width="2.5"/>
      <circle cx="48" cy="34" r="7" fill="#FDF2F3" stroke="#7D1924" stroke-width="2"/>
      <circle cx="48" cy="59" r="13" fill="#374151" stroke="#7D1924" stroke-width="2.5"/>
      <circle cx="48" cy="59" r="5" fill="#7D1924"/>
    </svg>`,

  keyboard: `
    <svg width="96" height="96" viewBox="0 0 96 96" fill="none" xmlns="http://www.w3.org/2000/svg">
      <rect x="10" y="30" width="76" height="36" rx="6" fill="#1F2937" stroke="#7D1924" stroke-width="2.5"/>
      <rect x="17" y="37" width="8" height="6" rx="1.5" fill="#FDF2F3"/>
      <rect x="28" y="37" width="8" height="6" rx="1.5" fill="#FDF2F3"/>
      <rect x="39" y="37" width="8" height="6" rx="1.5" fill="#FDF2F3"/>
      <rect x="50" y="37" width="8" height="6" rx="1.5" fill="#FDF2F3"/>
      <rect x="61" y="37" width="8" height="6" rx="1.5" fill="#FDF2F3"/>
      <rect x="72" y="37" width="7" height="6" rx="1.5" fill="#7D1924"/>
      <rect x="17" y="46" width="10" height="6" rx="1.5" fill="#FDF2F3"/>
      <rect x="30" y="46" width="8" height="6" rx="1.5" fill="#FDF2F3"/>
      <rect x="41" y="46" width="8" height="6" rx="1.5" fill="#FDF2F3"/>
      <rect x="52" y="46" width="8" height="6" rx="1.5" fill="#FDF2F3"/>
      <rect x="63" y="46" width="16" height="6" rx="1.5" fill="#FDF2F3"/>
      <rect x="28" y="55" width="40" height="5" rx="1.5" fill="#7D1924"/>
    </svg>`,

  mouse: `
    <svg width="96" height="96" viewBox="0 0 96 96" fill="none" xmlns="http://www.w3.org/2000/svg">
      <rect x="31" y="16" width="34" height="62" rx="17" fill="#1F2937" stroke="#7D1924" stroke-width="2.5"/>
      <line x1="48" y1="16" x2="48" y2="42" stroke="#4B5563" stroke-width="2"/>
      <line x1="31" y1="42" x2="65" y2="42" stroke="#4B5563" stroke-width="2"/>
      <rect x="45.5" y="24" width="5" height="11" rx="2.5" fill="#7D1924"/>
    </svg>`,

  printer: `
    <svg width="96" height="96" viewBox="0 0 96 96" fill="none" xmlns="http://www.w3.org/2000/svg">
      <rect x="24" y="16" width="48" height="18" rx="3" fill="#FDF2F3" stroke="#1F2937" stroke-width="2.5"/>
      <rect x="12" y="32" width="72" height="32" rx="6" fill="#1F2937" stroke="#7D1924" stroke-width="2.5"/>
      <circle cx="72" cy="43" r="3" fill="#22C55E"/>
      <rect x="24" y="52" width="48" height="26" rx="3" fill="#FFFFFF" stroke="#1F2937" stroke-width="2.5"/>
      <line x1="32" y1="62" x2="64" y2="62" stroke="#7D1924" stroke-width="2.5" stroke-linecap="round"/>
      <line x1="32" y1="69" x2="54" y2="69" stroke="#9CA3AF" stroke-width="2.5" stroke-linecap="round"/>
    </svg>`,

  charger: `
    <svg width="96" height="96" viewBox="0 0 96 96" fill="none" xmlns="http://www.w3.org/2000/svg">
      <rect x="36" y="14" width="8" height="14" rx="2" fill="#9CA3AF"/>
      <rect x="52" y="14" width="8" height="14" rx="2" fill="#9CA3AF"/>
      <rect x="26" y="28" width="44" height="44" rx="8" fill="#1F2937" stroke="#7D1924" stroke-width="2.5"/>
      <path d="M50 38L41 51H48L46 62L55 49H48L50 38Z" fill="#FDF2F3" stroke="#7D1924" stroke-width="1.5" stroke-linejoin="round"/>
      <rect x="42" y="72" width="12" height="10" rx="2" fill="#4B5563"/>
    </svg>`,

  accessory: `
    <svg width="96" height="96" viewBox="0 0 96 96" fill="none" xmlns="http://www.w3.org/2000/svg">
      <rect x="16" y="34" width="64" height="28" rx="6" fill="#1F2937" stroke="#7D1924" stroke-width="2.5"/>
      <rect x="24" y="44" width="10" height="8" rx="2" fill="#FDF2F3"/>
      <rect x="39" y="44" width="10" height="8" rx="2" fill="#FDF2F3"/>
      <rect x="54" y="44" width="10" height="8" rx="2" fill="#7D1924"/>
      <circle cx="71" cy="48" r="3" fill="#22C55E"/>
    </svg>`
};

function getProductSvg(key) {
  const safeKey = key || 'laptop';
  return `<img src="assets/images/products/${safeKey}.jpg" alt="${safeKey}" style="width:100%;height:100%;object-fit:cover;border-radius:8px;" onerror="this.outerHTML=(ELECTRO_ICONS['${safeKey}']||ELECTRO_ICONS.laptop)">`;
}

function formatPeso(val) {
  const num = Number(val || 0);
  return '₱' + num.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function showToast(msg, type = 'success') {
  let box = document.getElementById('toastContainer');
  if (!box) {
    box = document.createElement('div');
    box.id = 'toastContainer';
    box.className = 'toast-container';
    document.body.appendChild(box);
  }
  const el = document.createElement('div');
  el.className = 'toast toast-' + type;
  el.textContent = msg;
  box.appendChild(el);
  setTimeout(() => el.remove(), 3400);
}
