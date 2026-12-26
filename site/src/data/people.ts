// Leaders. To add someone: add an entry to `people`, then list their id in a council below.
// Do not put mobile numbers, personal emails or home addresses here: this repository is public.
export type Pair = [en: string, hi: string];

export interface Person {
  name: Pair;
  post: Pair;
  photo?: boolean;
  joined?: string; // date of joining the State Taxation Service
  office?: string;
  education?: string;
  interests?: string;
  about?: string[];
  achievements?: string[];
}

const AC: Pair = ['Assistant Commissioner', 'सहायक आयुक्त'];
const DC: Pair = ['Deputy Commissioner', 'उपायुक्त'];
const JC: Pair = ['Joint Commissioner', 'संयुक्त आयुक्त'];
const ADC: Pair = ['Additional Commissioner', 'अपर आयुक्त'];

export const people: Record<string, Person> = {
  'sanjay-singh': {
    name: ['Dr. Sanjay Singh', 'डॉ. संजय सिंह'], post: DC, photo: true, joined: '23 May 2011',
    office: 'Office of the Joint Commissioner, Tax Audit Wing Indore-2, Indore',
    education: 'Diploma in Cement Technology, BA, MBBS, LLB',
    interests: 'Community coordination, cooperation and commitment; social welfare; badminton, cricket and chess; geometry-based architectural design; historical site visits; history-based films and TV series.',
    about: ['“The Quest Beyond Self”: diverse expression as a continuing aspiration to learn, serve and contribute beyond individual accomplishment. I do not claim personal perfection, but a commitment to institutional cooperation and collective welfare with equality, freedom, justice and fraternity, with emotional intelligence fostering integrated “Nationality and Humanity”.'],
    achievements: [
      'CSE Personality Tests.',
      'Enforcement u/s 57 of the MP VAT Act: 52 coal-carrying vehicles in a single attempt and 102 cases instituted (VAT + ET) in Burhar, with ₹11.35 lakh deposited; at the same time, enforcement u/s 55 on the coal dealer led to a deposit of more than ₹1 crore.',
      'Acting In-charge of the Anti-Evasion Bureau (AEB) Indore-B, July 2020 to February 2021, working with the principles of “No Clash with Taxpayer”, “Preserving Taxpayers’ Dignity” and “Well Coordinated Blitz Action”. Recorded revenue outcomes included ₹10.85 crore deposited through GST DRC-03 by a single taxpayer.',
    ],
  },
  'raksha-dubey-chaubey': { name: ['Smt. Raksha Dubey Chaubey', 'श्रीमती रक्षा दुबे चौबे'], post: DC },
  'balram-dhakad': {
    name: ['Shri Balram Dhakad', 'श्री बलराम धाकड़'], post: AC, photo: true, joined: '3 December 2016',
    office: 'Mandideep Circle', education: 'M.Sc. Computer Science',
  },
  'vijay-rawat': {
    name: ['Shri Vijay Rawat', 'श्री विजय रावत'], post: DC, photo: true, joined: '31 July 2006',
    office: 'GST Office, Circle Dewas', education: 'B.Sc. and MA',
  },
  'shailendra-singh-bundela': {
    name: ['Shri Shailendra Singh Bundela', 'श्री शैलेन्द्र सिंह बुंदेला'], post: AC, photo: true, joined: '2 December 2016',
    office: 'Head Office', education: 'Post Graduate', interests: 'Sports',
  },
  'vinay-rawat': {
    name: ['Shri Vinay Rawat', 'श्री विनय रावत'], post: AC, photo: true, joined: '19 May 2011',
    office: 'AEB-A, Indore', education: 'B.Com', interests: 'Basketball',
  },
  'shiv-pratap-singh': { name: ['Shri Shiv Pratap Singh', 'श्री शिव प्रताप सिंह'], post: AC },
  'simant-saxena': {
    name: ['Shri Simant Saxena', 'श्री सीमांत सक्सेना'], post: AC, photo: true, joined: '4 January 2018',
    office: 'AEB Bhopal', education: 'MBA (Finance and International Business Management)',
    interests: 'Playing tennis and squash, listening to music',
    about: ['Eternal optimist.'],
    achievements: [
      'University Gold Medalist in graduation and post-graduation.',
      'Awarded the National Scholarship for post-graduation studies by the HRD Ministry, Government of India.',
      'Governor’s Scholarship holder for post-graduation studies.',
      'Participated in the Republic Day Camp (NCC), Rajpath, New Delhi.',
    ],
  },
  'akhilesh-yaduvanshi': {
    name: ['Shri Akhilesh Yaduvanshi', 'श्री अखिलेश यदुवंशी'], post: AC, photo: true, joined: '2 April 2018',
    office: 'Office of the Assistant Commissioner, State Tax, Circle 1, Indore', education: 'MA History', interests: 'Cricket, badminton',
  },
  'mohammad-yusuf-khan': {
    name: ['Shri Mohammad Yusuf Khan', 'श्री मोहम्मद यूसुफ खान'], post: AC, photo: true, joined: '6 January 2017',
    office: 'Burhanpur', education: 'Graduation', interests: 'Cricket',
  },
  'indresh-tiwari': { name: ['Shri Indresh Tiwari', 'श्री इंद्रेश तिवारी'], post: AC },
  'raunak-dubey': { name: ['Shri Raunak Dubey', 'श्री रौनक दुबे'], post: AC },
  'monika-patel': {
    name: ['Sushree Monika Patel', 'सुश्री मोनिका पटेल'], post: AC, photo: true, joined: '29 January 2024',
    office: 'Indore Circle 8', education: 'Bachelor of Engineering in Electronics and Communication',
    interests: 'Technology, innovation and emerging trends; public speaking; painting and creative photography; badminton; dance and performing arts.',
    about: ['I always strive to maintain a balance between professional excellence and personal fulfilment. I am a growth-oriented individual approaching life with optimism, authenticity and an open mind, with a passion for continuous learning.'],
  },
  'varsha-panwar': {
    name: ['Sushree Varsha Panwar', 'सुश्री वर्षा पंवार'], post: AC, photo: true, joined: '29 January 2024',
    office: 'Office of the Deputy Commissioner, Circle 11, Indore', education: 'BE in Electronics and Communication',
    interests: 'Table tennis, AI and technology, speaker/presenter',
  },
  'prakash-chauhan': {
    name: ['Shri Prakash Chauhan', 'श्री प्रकाश चौहान'], post: AC, photo: true, joined: '28 July 2006',
    office: 'Office of the Deputy Commissioner, Commercial Tax, Division-3, Indore', education: 'B.Sc., MA',
  },
  'pincal-jain': {
    name: ['Sushree Pincal Jain', 'सुश्री पिंकल जैन'], post: AC, photo: true, joined: '29 August 2019',
    office: 'Indore Circle 12', education: 'B.Tech',
  },
  'rajesh-bhabor': {
    name: ['Shri Rajesh Bhabor', 'श्री राजेश भाबोर'], post: AC, photo: true, joined: '1 August 2006',
    office: 'Office of the Commercial Tax Officer, Jaora', education: 'B.E. in Mechanical',
    interests: 'Reading books, guiding and motivating underprivileged children toward education and personal growth, and playing badminton to stay active and focused.',
    about: ['I believe in professionalism, integrity, discipline and continuous learning. I always strive to perform my responsibilities with dedication, fairness and transparency.', 'My approach is simple: stay humble, think positive, communicate effectively and deliver results.'],
    achievements: ['Guiding and supporting several individuals who are now doing very well in their lives.'],
  },
  'suresh-kumar-saket': { name: ['Shri Suresh Kumar Saket', 'श्री सुरेश कुमार साकेत'], post: AC },
  'purushottam-singh-rajput': { name: ['Shri Purushottam Singh Rajput', 'श्री पुरुषोत्तम सिंह राजपूत'], post: AC },
  'gaurav-singh-meena': {
    name: ['Shri Gaurav Singh Meena', 'श्री गौरव सिंह मीणा'], post: AC, photo: true, joined: '12 September 2008',
    office: 'AEB-A, Indore', education: 'Master of Public Administration', interests: 'Singing and poetry writing',
    about: ['Honesty, loyalty and hard work.'],
  },
  'veerendra-mujalde': {
    name: ['Shri Veerendra Mujalde', 'श्री वीरेन्द्र मुजाल्दे'], post: AC, photo: true, joined: '18 April 2011',
    office: 'Circle 14, Indore', education: 'MA, Ph.D.', interests: 'Cricket',
  },
  'anjali-janghela': {
    name: ['Sushree Anjali Janghela', 'सुश्री अंजली जंघेला'], post: AC, photo: true, joined: '25 February 2025',
    office: 'Indore Circle 10', education: 'Post Graduate in Mathematics',
  },
  'praveen-prajapati': { name: ['Shri Praveen Prajapati', 'श्री प्रवीण प्रजापति'], post: AC },
  'suresh-chandra-pandey': { name: ['Shri Suresh Chandra Pandey', 'श्री सुरेश चंद्र पांडेय'], post: AC },
  'vandana-gupta': {
    name: ['Vandana Gupta', 'वंदना गुप्ता'], post: AC, photo: true, joined: '5 March 2025',
    office: 'Circle 5, Indore', education: 'B.Tech (CSE)', interests: 'Indoor games',
  },
  'ravindra-kumar-sharma': { name: ['Shri Ravindra Kumar Sharma', 'Shri Ravindra Kumar Sharma'], post: ADC },
  'sapan-kumar-sontakey': { name: ['Shri Sapan Kumar Sontakey', 'Shri Sapan Kumar Sontakey'], post: ADC },
  'umesh-tiwari': { name: ['Shri Umesh Tiwari', 'Shri Umesh Tiwari'], post: JC },
  'manoj-kumar-chaube': { name: ['Shri Manoj Kumar Chaube', 'Shri Manoj Kumar Chaube'], post: ADC },
  'pradeep-kumar-dubey': { name: ['Shri Pradeep Kumar Dubey', 'Shri Pradeep Kumar Dubey'], post: ADC },
  'dhoom-singh-chauhan': { name: ['Shri Dhoom Singh Chauhan', 'Shri Dhoom Singh Chauhan'], post: JC },
  'jalaj-rawat': { name: ['Shri Jalaj Rawat', 'Shri Jalaj Rawat'], post: JC },
  'anurag-jain': { name: ['Shri Anurag Jain', 'Shri Anurag Jain'], post: JC },
  'nisha-chauhan': { name: ['Smt. Nisha Chauhan', 'Smt. Nisha Chauhan'], post: JC },
  'preeti-johari': { name: ['Smt. Preeti Johari', 'Smt. Preeti Johari'], post: JC },
  'deep-khare': { name: ['Shri Deep Khare', 'Shri Deep Khare'], post: JC },
};

const M: Pair = ['Member', 'सदस्य'];
const X: Pair = ['Ex officio Member', 'पदेन सदस्य'];
type Seat = [id: string, role: Pair];

export const bearers: Seat[] = [
  ['sanjay-singh', ['President', 'अध्यक्ष']],
  ['raksha-dubey-chaubey', ['Vice-President', 'उपाध्यक्ष']],
  ['balram-dhakad', ['Vice-President', 'उपाध्यक्ष']],
  ['vijay-rawat', ['General Secretary', 'महासचिव']],
  ['shailendra-singh-bundela', ['Treasurer', 'कोषाध्यक्ष']],
  ['vinay-rawat', ['Auditor', 'अंकेक्षक']],
  ['shiv-pratap-singh', ['Joint Secretary', 'संयुक्त सचिव']],
  ['simant-saxena', ['Joint Secretary', 'संयुक्त सचिव']],
];
export const ecMembers: Seat[] = [
  ['akhilesh-yaduvanshi', M], ['mohammad-yusuf-khan', M], ['indresh-tiwari', M], ['raunak-dubey', M],
  ['monika-patel', M], ['varsha-panwar', M], ['prakash-chauhan', M], ['pincal-jain', X], ['rajesh-bhabor', X],
];
export const cadre: Seat[] = [
  ['pincal-jain', ['Chairperson', 'चेयरपर्सन']], ['rajesh-bhabor', ['Vice-Chairman', 'वाइस चेयरमैन']],
  ['suresh-kumar-saket', ['Secretary', 'सचिव']], ['purushottam-singh-rajput', M], ['gaurav-singh-meena', M],
  ['veerendra-mujalde', M], ['anjali-janghela', M], ['praveen-prajapati', M], ['suresh-chandra-pandey', M],
];
export const guardian: Seat[] = [
  ['ravindra-kumar-sharma', ['Chairman', 'अध्यक्ष']], ['sapan-kumar-sontakey', ['Vice-Chairman', 'उपाध्यक्ष']],
  ['umesh-tiwari', ['Secretary', 'सचिव']], ['manoj-kumar-chaube', M], ['pradeep-kumar-dubey', M], ['dhoom-singh-chauhan', M],
  ['jalaj-rawat', M], ['anurag-jain', M], ['nisha-chauhan', M], ['preeti-johari', M], ['deep-khare', M],
];
export const general: Seat[] = [['vandana-gupta', ['General Member', 'सामान्य सदस्य']]];

export const divisions: Pair[] = [
  ['Indore-1', 'इंदौर-1'], ['Indore-2', 'इंदौर-2'], ['Indore-3', 'इंदौर-3'], ['Bhopal-1', 'भोपाल-1'], ['Bhopal-2', 'भोपाल-2'],
  ['Jabalpur-1', 'जबलपुर-1'], ['Jabalpur-2', 'जबलपुर-2'], ['Gwalior-1', 'ग्वालियर-1'], ['Gwalior-2', 'ग्वालियर-2'], ['Ujjain', 'उज्जैन'],
  ['Ratlam', 'रतलाम'], ['Khandwa', 'खंडवा'], ['Chhindwara', 'छिंदवाड़ा'], ['Sagar', 'सागर'], ['Satna', 'सतना'],
];

/** Every seat a person holds, for their profile page. */
export function rolesOf(id: string): Pair[] {
  const all: [Seat[], Pair][] = [
    [bearers, ['Executive Council', 'कार्यकारिणी']], [ecMembers, ['Executive Council', 'कार्यकारिणी']],
    [cadre, ['Cadre Council', 'कैडर काउंसिल']], [guardian, ['Guardian Council (proposed)', 'गार्जियन काउंसिल (प्रस्तावित)']],
    [general, ['General Assembly', 'आमसभा']],
  ];
  return all.flatMap(([seats, c]) => seats.filter(([i]) => i === id).map(([, r]) => [`${r[0]}, ${c[0]}`, `${r[1]}, ${c[1]}`] as Pair));
}
export const hasProfile = (id: string) => Boolean(people[id].joined);
