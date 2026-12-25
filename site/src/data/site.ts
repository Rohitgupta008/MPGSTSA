import type { Pair } from './people';
import counts from './album-counts.json';

/** Site-relative link that keeps working when the site is served from a sub-folder. */
export const u = (path = '') => import.meta.env.BASE_URL.replace(/\/$/, '') + '/' + path;

export const nav: { path: string; label: Pair }[] = [
  { path: '', label: ['Home', 'मुखपृष्ठ'] },
  { path: 'about/', label: ['About Us', 'हमारे बारे में'] },
  { path: 'leadership/', label: ['Leadership', 'नेतृत्व'] },
  { path: 'members-corner/', label: ["Members' Corner", 'सदस्य कोना'] },
  { path: 'knowledge/', label: ['Knowledge Centre', 'ज्ञान केंद्र'] },
  { path: 'issues/', label: ['Key Issues', 'प्रमुख मुद्दे'] },
  { path: 'activities/', label: ['Activities', 'गतिविधियाँ'] },
  { path: 'contact/', label: ['Contact', 'संपर्क'] },
];

export const albums: { slug: string; title: Pair; info: Pair; cover: number; count: number; first?: number[] }[] = [
  { slug: 'agm-2026', title: ['Annual General Meeting (AGM) 2026', 'वार्षिक अधिवेशन (AGM) 2026'], info: ['2 October 2026 · DAVV Auditorium, Takshashila Parisar, Khandwa Road, Indore', '2 अक्टूबर 2026 · DAVV सभागार, तक्षशिला परिसर, खंडवा रोड, इंदौर'], cover: 20, count: counts['agm-2026'], first: [86, 87, 88] },
  { slug: 'gcl-2026', title: ['GCL 2026', 'GCL 2026'], info: ['Cricket event for members, 2026', 'सदस्यों हेतु क्रिकेट आयोजन, 2026'], cover: 4, count: counts['gcl-2026'] },
];

/** The association's official contact points and accounts. */
export const contact = {
  phone: '+91 90398 90969',
  tel: 'tel:+919039890969',
  whatsapp: 'https://wa.me/919039890969',
  email: 'MPGSTSA@gmail.com',
};
export const social: { id: string; name: string; handle: string; url: string }[] = [
  { id: 'whatsapp', name: 'WhatsApp', handle: '+91 90398 90969', url: contact.whatsapp },
  { id: 'instagram', name: 'Instagram', handle: '@mpgstsa.official', url: 'https://www.instagram.com/mpgstsa.official/' },
  { id: 'facebook', name: 'Facebook', handle: 'MPGSTSA.Official', url: 'https://www.facebook.com/MPGSTSA.Official' },
  { id: 'youtube', name: 'YouTube', handle: '@MPGSTSA.Official', url: 'https://www.youtube.com/@MPGSTSA.Official' },
];

export const fees: { membership: Pair; annual: Pair } = {
  membership: ['₹2,000', '₹2,000'],
  annual: ['₹5,000', '₹5,000'],
};

export const links: [string, string][] = [
  ['MP Commercial Tax Dept', 'https://mptax.mp.gov.in/'],
  ['GST Portal', 'https://www.gst.gov.in/'],
  ['GST Council', 'https://gstcouncil.gov.in/'],
  ['CBIC', 'https://www.cbic.gov.in/'],
  ['MP Finance Dept', 'https://finance.mp.gov.in/'],
  ['MP GAD', 'https://gad.mp.gov.in/'],
  ['IFMIS MP', 'https://www.mptreasury.gov.in/'],
  ['MP Govt Portal', 'https://mp.gov.in/'],
];

/** Pages whose content has not been supplied yet. Each gets a neat "coming soon" page. */
export const soon: { slug: string; title: Pair; text: Pair; login?: boolean; anchors?: [string, Pair][] }[] = [
  { slug: 'souvenir', title: ['Souvenir', 'स्मारिका'], text: ['The latest and past editions of the souvenir will be available here to read and download.', 'स्मारिका के नवीनतम एवं पिछले अंक यहाँ पढ़ने एवं डाउनलोड करने हेतु उपलब्ध होंगे।'], anchors: [['latest', ['Latest Edition', 'नवीनतम अंक']], ['past', ['Past Editions', 'पिछले अंक']]] },
  { slug: 'seniority', login: true, title: ['Seniority List', 'वरिष्ठता सूची'], text: ['Cadre-wise seniority lists will be available here to logged-in members.', 'कैडरवार वरिष्ठता सूचियाँ लॉगिन के बाद सदस्यों को यहाँ उपलब्ध होंगी।'] },
  { slug: 'grievance', login: true, title: ['Grievance & Suggestion', 'शिकायत एवं सुझाव'], text: ['Members will be able to submit a grievance or suggestion here and follow its progress.', 'सदस्य यहाँ शिकायत या सुझाव दर्ज कर उसकी स्थिति देख सकेंगे।'] },
  { slug: 'login', login: true, title: ['Member Login', 'सदस्य लॉगिन'], text: ['Member login opens in the next step of this website.', 'सदस्य लॉगिन वेबसाइट के अगले चरण में प्रारंभ होगा।'] },
  { slug: 'privacy', title: ['Privacy Policy', 'गोपनीयता नीति'], text: ['The privacy policy will be added once approved by the association.', 'संघ के अनुमोदन के बाद गोपनीयता नीति जोड़ी जाएगी।'] },
];
