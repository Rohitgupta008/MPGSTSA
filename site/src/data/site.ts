import type { Pair } from './people';
import counts from './album-counts.json';

/** Site-relative link that keeps working when the site is served from a sub-folder. */
export const u = (path = '') => import.meta.env.BASE_URL.replace(/\/$/, '') + '/' + path;

/** Address of the member area. Empty on the published website, so login links show the "coming soon" page.
 *  When the hosting is ready, put its address in place of '' (ending in /). While developing it is the local copy. */
const memberArea = import.meta.env.DEV ? 'http://localhost:8090/' : '';
export const loginUrl = memberArea ? `${memberArea}login.php` : u('login/');
/** Online application; empty until the member area is live, and the Join page then shows only the printed form. */
export const applyUrl = memberArea && `${memberArea}apply.php`;
export const grievanceUrl = memberArea ? `${memberArea}grievances.php` : u('grievance/');
export const documentsUrl = memberArea ? `${memberArea}documents.php` : u('seniority/');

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

export const albums: { slug: string; title: Pair; info: Pair; cover: number; count: number; groups?: [Pair, number[]][]; captions?: Record<number, Pair> }[] = [
  { slug: 'agm-2026', title: ['Annual General Meeting (AGM) 2026', 'वार्षिक अधिवेशन (AGM) 2026'], info: ['2 October 2026 · DAVV Auditorium, Takshashila Parisar, Khandwa Road, Indore', '2 अक्टूबर 2026 · DAVV सभागार, तक्षशिला परिसर, खंडवा रोड, इंदौर'], cover: 20, count: counts['agm-2026'], groups: [
    [['Featured photos', 'प्रमुख चित्र'], [52, 58, 60]],
    [['Voting and election desk', 'मतदान एवं निर्वाचन डेस्क'], [86, 33, 34, 36, 37, 38, 39, 40, 41, 42, 43, 44, 45, 46, 47, 48, 35, 49, 1, 2, 3]],
    [['Speeches and stage', 'उद्बोधन एवं मंच'], [87, 88, 6, 16, 17, 21, 22, 31, 32, 55, 56, 57, 59]],
    [['Lamp lighting', 'दीप प्रज्वलन'], [8, 9, 10, 11, 12]],
    [['Welcome and felicitation', 'स्वागत एवं सम्मान'], [13, 14, 15, 26, 50, 51, 53, 54]],
    [['Certificate presentation', 'प्रमाण-पत्र वितरण'], [61, 62, 63, 64, 65, 66, 67, 68, 69, 70, 71, 72, 73, 74, 75, 76, 77, 78, 79, 80, 81, 82]],
    [['Members and group photos', 'सदस्य एवं समूह चित्र'], [84, 85, 83, 4, 5, 7, 18, 19, 20, 23, 24, 25, 27, 28, 29, 30]],
  ], captions: {
    52: ['Commissioner, Commercial Tax (CCT), being welcomed at the AGM 2026', 'AGM 2026 में आयुक्त, वाणिज्यिक कर (CCT) का स्वागत'],
    58: ['Shri Ravindra Kumar Sharma, Additional Commissioner, addressing the AGM 2026', 'AGM 2026 को संबोधित करते हुए श्री रवीन्द्र कुमार शर्मा, अपर आयुक्त'],
    60: ['Dr. Sanjay Singh, President, MPGSTSA, presenting a certificate at the AGM 2026', 'AGM 2026 में प्रमाण-पत्र प्रदान करते हुए डॉ. संजय सिंह, अध्यक्ष, MPGSTSA'],
  } },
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

/** UPI ID for payments. Leave empty until the association confirms it; the Join page then shows it. */
export const upi = '';

/** Who handles what (association's decision, 26 December 2026). Ids are from people.ts. */
export const duties: { work: Pair; who: [string, Pair][]; note?: Pair }[] = [
  { work: ['Confirming payments', 'भुगतान की पुष्टि'], who: [['shailendra-singh-bundela', ['Treasurer', 'कोषाध्यक्ष']]] },
  { work: ['Approving membership', 'सदस्यता की स्वीकृति'], who: [['vijay-rawat', ['General Secretary', 'महासचिव']]] },
  { work: ['Replying to grievances', 'शिकायतों का उत्तर'], who: [['vijay-rawat', ['General Secretary', 'महासचिव']], ['sanjay-singh', ['President', 'अध्यक्ष']]], note: ['Primarily the General Secretary', 'मुख्यतः महासचिव द्वारा'] },
  { work: ['Website administrators', 'वेबसाइट प्रशासक'], who: [['sanjay-singh', ['President', 'अध्यक्ष']], ['vijay-rawat', ['General Secretary', 'महासचिव']]] },
];

/** Who can join, in the association's own words. */
export const eligible: Pair = ['Eligible Cadres: Gazetted Officers not below the rank of Assistant Commissioners and Others U/S: 4 - Membership', 'पात्र संवर्ग: सहायक आयुक्त से अनिम्न स्तर के राजपत्रित अधिकारी एवं धारा 4 (सदस्यता) के अंतर्गत अन्य'];

/** Bank account for the membership fee and the annual contribution. */
export const bank: [Pair, Pair][] = [
  [["Account holder's name", 'खाताधारक का नाम'], ['MP Sales Tax Gazetted Officers Association, Indore', 'MP Sales Tax Gazetted Officers Association, Indore']],
  [['Account number', 'खाता क्रमांक'], ['53007398181', '53007398181']],
  [['Bank', 'बैंक'], ['State Bank of India (SBI)', 'भारतीय स्टेट बैंक (SBI)']],
  [['Branch', 'शाखा'], ['Market Branch, Indore', 'मार्केट ब्रांच, इंदौर']],
  [['IFSC code', 'IFSC कोड'], ['SBIN0004241', 'SBIN0004241']],
];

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
  { slug: 'grievance', login: true, title: ['Grievance & Suggestion', 'शिकायत एवं सुझाव'], text: ['Members will be able to submit a grievance or suggestion here and follow its progress. Replies will come primarily from the General Secretary, or from the President.', 'सदस्य यहाँ शिकायत या सुझाव दर्ज कर उसकी स्थिति देख सकेंगे। उत्तर मुख्यतः महासचिव अथवा अध्यक्ष द्वारा दिए जाएँगे।'] },
  { slug: 'login', login: true, title: ['MPGSTSA: Officials Login', 'MPGSTSA: अधिकारी लॉगिन'], text: ['Officials login opens in the next step of this website.', 'अधिकारी लॉगिन वेबसाइट के अगले चरण में प्रारंभ होगा।'] },
  { slug: 'privacy', title: ['Privacy Policy', 'गोपनीयता नीति'], text: ['The privacy policy will be added once approved by the association.', 'संघ के अनुमोदन के बाद गोपनीयता नीति जोड़ी जाएगी।'] },
];
