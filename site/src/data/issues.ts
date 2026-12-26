// Key issues. Source: letter GSTSA/New/Req/24 dated 10-12-2026 to the Hon'ble Chief Minister.
// `hi` text follows the letter; `en` is a translation. To change a status, edit `stage` (0 to 5).
import type { Pair } from './people';

export const stages: { label: Pair; cls: string }[] = [
  { label: ['[Placeholder] Status awaited', '[Placeholder] स्थिति प्रतीक्षित'], cls: 's-wait' },
  { label: ['Raised', 'उठाया गया'], cls: 's-raised' },
  { label: ['Memorandum Submitted', 'ज्ञापन प्रस्तुत'], cls: 's-memo' },
  { label: ['Under Govt Consideration', 'शासन स्तर पर विचाराधीन'], cls: 's-govt' },
  { label: ['Partially Achieved', 'आंशिक रूप से प्राप्त'], cls: 's-part' },
  { label: ['Achieved', 'प्राप्त'], cls: 's-done' },
];

export interface Issue {
  slug: string;
  title: Pair;
  stage: number;
  en?: string[];
  hi?: string[];
  points?: Pair[];
  moving?: boolean; // the letter says action is already under way at headquarters level
}

export const issues: Issue[] = [
  {
    slug: 'designation', stage: 2, title: ['Designations as per MPGST Act 2017', 'MPGST अधिनियम 2017 के अनुरूप पदनाम'],
    en: ['Departmental officers’ designations need to match the MPGST Act 2017, so that one uniform and logical designation can be used under different laws (earlier taxes such as VAT, CST and PT, and the GST regime), in establishment work and in court work (OIC etc.).', 'This would end the present double position on designations and bring more clarity and ease of work.'],
    hi: ['वर्तमान में विभागीय अधिकारियों की स्थापना के अनुसार पदनाम या Designation को MPGST Act-2017 के अनुरूप ही किये जाने की आवश्यकता है, ताकि अलग-अलग अधिनियमों (Earlier Taxes like VAT, CST, PT etc. and GST regime) तथा स्थापना कार्यों के साथ-साथ न्यायालयीन कार्यों (OIC etc.) के लिये एक समान पदनाम या Designation सम्यक एवं तर्कसंगत रुप से अपनाया जा सके।', 'इससे पदनाम या Designation संबंधी दोहरी स्थिति समाप्त होने से अधिक सुस्पष्टता एवं कार्य सुविधा सुनिश्चित हो सकेगी।'],
  },
  {
    slug: 'time-scale-pay', stage: 2, title: ['Time-scale Pay at 5-10-15-30 Years', 'समयमान वेतनमान 5-10-15-30 वर्ष पर'],
    en: ['Other departments, such as Medical Education and Health, have time-scale pay at shorter intervals. In line with them, the association asks that the present intervals of 8-16-24-30 years be reset to reasonable, shorter intervals such as 5-10-15-30 years.'],
    hi: ['चिकित्सा शिक्षा एवं स्वास्थ्य विभाग जैसे अन्य विभागों में उपलब्ध अपेक्षाकृत कम अंतराल की समयमान वेतनमान (Time Scale, Pay Scale) व्यवस्था के अनुरुप विभागीय अधिकारियों के लिए भी समयमान वेतनमान की अवधि को वर्तमान 8-16-24-30 वर्ष आदि के स्थान पर 5-10-15-30 वर्ष आदि के युक्तिसंगत एवं कम अंतराल पर पुनर्निर्धारित किए जाने का अनुरोध है।'],
  },
  {
    slug: 'cadre-expansion', stage: 2, moving: true, title: ['Cadre Expansion & 5-Tier Pay Scale', 'संवर्ग विस्तार एवं 5-स्तरीय वेतनमान'],
    en: ['With the department’s growing responsibilities and the breadth, variety and depth of GST administration, the association asks for cadre expansion and a 5-tier pay scale.', 'Given the department’s revenue and financial nature, its structure should be developed suitably closer to the Finance Department, and the required proposal sent to the Government.'],
    hi: ['विभाग की बढ़ती जिम्मेदारियों तथा GST प्रशासन की व्यापकता, विविधता और गहनता को दृष्टिगत रखते हुए Cadre Expansion एवं 5-Tier Pay Scale की व्यवस्था पर विचार किया जाए।', 'विभाग की राजस्व एवं वित्तीय प्रकृति को ध्यान में रखते हुए इसकी संरचना को Finance Department के अधिक निकट उपयुक्त रुप से विकसित किए जाने हेतु आवश्यक प्रस्ताव शासन के समक्ष अग्रेषित किया जाए।'],
  },
  {
    slug: 'cadre-restructuring', stage: 2, moving: true, title: ['Cadre Restructuring (HPC-2022)', 'कैडर पुनर्गठन (HPC-2022)'],
    en: ['In line with the concept proposed in HPC-2022, the association asks for comprehensive cadre restructuring: widening, expanding and diversifying the departmental structure and reshaping departmental set-ups to suit changing GST administration needs. It asks that the action already under way be taken forward at the earliest.'],
    hi: ['HPC-2022 में प्रस्तावित अवधारणा के अनुरुप विभाग की व्यापक Cadre Restructuring करते हुए विभागीय संरचना का widening, expansion, diversification तथा बदलती GST प्रशासनिक आवश्यकताओं के अनुरुप departmental setups की reshaping किए जाने की दिशा में प्रचलित कार्यवाही को यथाशीघ्र आगे बढ़ाने का अनुरोध है।'],
  },
  {
    slug: 'delegation-of-powers', stage: 2, title: ['Proportionate Delegation of Powers', 'दायित्वों के अनुरूप अधिकारों का प्रत्यायोजन'],
    en: ['For officers to carry out their duties on time, effectively and efficiently, powers should be delegated in proportion to responsibilities. Delegation in line with the relevant powers available in the GST Act, 2017 would help officers discharge their duties more effectively.'],
    hi: ['अधिकारियों को सौंपे गए दायित्वों के समयबद्ध, प्रभावी एवं दक्ष निर्वहन हेतु Proportionate Delegation of Powers पर विचार किया जाए। GST Act, 2017 में उपलब्ध प्रासंगिक अधिकारों एवं शक्तियों के अनुरुप आवश्यक प्रत्यायोजन से अधिकारियों को अपने दायित्वों का अधिक प्रभावी निर्वहन करने में सुविधा होगी।'],
  },
  {
    slug: 'it-staff', stage: 2, title: ['Skilled IT Staff for Every Officer', 'प्रत्येक अधिकारी हेतु कुशल IT सहायक'],
    en: ['GST administration, data extraction and data analysis are fully electronic. To strengthen them, the association asks for enough skilled IT support staff for every officer, namely IT Operators (ITO) and Assistant Programmers (AP), and enough System Analysts (SA) for every office.'],
    hi: ['पूर्णत: Electronic Interface आधारित GST Administration, Data Extraction एवं Data Analysis को सुदृढ़ करने हेतु प्रत्येक अधिकारी को पर्याप्त संख्या में कुशल IT सहायक मानव संसाधन - ITO (IT Operator) एवं AP (Assistant Programmer) - तथा प्रत्येक कार्यालय को पर्याप्त संख्या में आवश्यक SA (System Analysts) उपलब्ध कराने हेतु आवश्यक व्यवस्था की जाए।'],
  },
  {
    slug: 'it-infrastructure', stage: 2, title: ['Updated Hardware, Software & IT', 'अद्यतन हार्डवेयर, सॉफ़्टवेयर एवं IT अधोसंरचना'],
    en: ['To match the needs of electronic GST administration, data extraction and data analysis, the association asks for sufficient, modern and updated hardware and software with proper IT infrastructure, and for its regular technical upgrade.'],
    hi: ['Electronic Interface आधारित GST Administration, Data Extraction एवं Data Analysis की आवश्यकताओं के अनुरुप पर्याप्त, आधुनिक एवं अद्यतन (Updated) Hardware तथा Software सहित समुचित IT Infrastructure उपलब्ध कराने तथा उसके नियमित तकनीकी उन्नयन की व्यवस्था किए जाने का अनुरोध है।'],
  },
  {
    slug: 'working-conditions', stage: 2, moving: true, title: ['Housing, Vehicle & Working Conditions', 'आवास, वाहन एवं गरिमापूर्ण कार्य-परिस्थितियाँ'],
    en: ['The association asks for dignified, good-quality working conditions, as far as possible on par with the CGST Department, which works under the same GST regime. These can be considered in phases:'],
    hi: ['समान GST Tax Administration/Regime में कार्यरत CGST Department के समकक्ष यथासंभव गरिमापूर्ण एवं गुणवत्तापूर्ण working conditions विकसित किए जाने का अनुरोध है। इन विषयों पर चरणबद्ध रुप से विचार किया जा सकता है:'],
    points: [
      ['Good-quality government housing, or a suitable allowance', 'गुणवत्तापूर्ण शासकीय आवासीय परिसर/आवास अथवा समुचित allowance'],
      ['Vehicle, or vehicle allowance', 'वाहन अथवा vehicle allowance'],
      ['Department duty uniform up to specified cadres', 'निर्धारित संवर्गों तक Department Duty Uniform'],
      ['Other amenities in keeping with the nature and dignity of the work', 'कार्य की प्रकृति एवं गरिमा के अनुरुप अन्य amenities'],
    ],
  },
  {
    slug: 'legal-assistance', stage: 2, title: ['Legal Assistance at Division Level', 'संभाग स्तर पर विधिक सहायता'],
    en: ['With court and legal cases increasing, the association asks for institutional legal assistance in every division, from lawyers and, where needed, other specialists.', 'This would end or reduce officers’ unnecessary involvement in legal matters, save productive time, and let them focus on their core area, tax administration.'],
    hi: ['बढ़ते न्यायालयीन एवं विधिक प्रकरणों को देखते हुए प्रत्येक Division Level पर Lawyers तथा आवश्यकता अनुसार अन्य Specialist की संस्थागत Legal Assistance उपलब्ध कराने पर विचार किया जाए।', 'इससे विधिक मामलों में अनावश्यक संलिप्तता की बाध्यता को समाप्त या कम करके अधिकारियों के उत्पादक समय की बचत हो और वे अपने मूल विशेषज्ञता क्षेत्र Tax Administration पर अधिक ध्यान केन्द्रित कर optimum results दे सकें।'],
  },
  {
    slug: 'training', stage: 2, title: ['Regular Training & Best Practices', 'नियमित प्रशिक्षण एवं श्रेष्ठ कार्यप्रणाली'],
    en: ['The association asks for a regular training schedule for officers, including study and sharing of best practices from other states, CGST and other institutions.', 'Interactive programmes in audit, special audit, enforcement, adjudication and appeals should support continuous skill updating, institutional learning, productivity and individual performance.'],
    hi: ['अधिकारियों के लिए नियमित Training Schedule विकसित किया जाए, जिसमें Other State, CGST तथा अन्य संस्थाओं की Best Practices का अध्ययन एवं अनुभव-साझाकरण सम्मिलित हो।', 'Audit, Special Audit, Enforcement, Adjudication, Appeals आदि क्षेत्रों में interactive training programmes के माध्यम से निरन्तर Skill Updation, Institutional learning, productivity तथा individual performance enhancement को प्रोत्साहित किये जाने की सुदृढ़ एवं संस्थागत व्यवस्था का अनुरोध है।'],
  },
  {
    slug: 'recognition', stage: 2, title: ['Recognition & Office Space for MPGSTSA', 'संघ को मान्यता एवं कार्यालय स्थल'],
    en: ['The association asks the Government of Madhya Pradesh to recognise it and to allot authorised office space in office premises at Indore (Commercial Tax Headquarters or another office building) and at Bhopal: two locations in all.', 'Space has already been allotted to the Bar Association for Bench–Bar cooperation. The association likewise gives constructive suggestions for the department’s work, helps build a healthy work culture among its members, and serves as a complementary part and essential stakeholder of the department.'],
    hi: ['संघ को मध्यप्रदेश शासन द्वारा मान्यता प्रदान कर वाणिज्यिक कर मुख्यालय इन्दौर अथवा इन्दौर में ही स्थित किन्हीं अन्य कार्यालय भवन परिसरों में से किसी एक तथा भोपाल स्थित कार्यालय परिसर में (इस प्रकार कुल दो कार्यालय स्थल) सुव्यवस्थित कार्यालय स्थल आवंटित किये जाने का अनुरोध है।', 'विभाग में Bench Bar सहयोग एवं समन्वय के दृष्टिगत बार एसोसिएशन के लिये पूर्व से ही स्थान आवंटित किये गये हैं। इन्हीं उद्देश्यों के सदृश संघ द्वारा विभाग के सकारात्मक कार्य निष्पादन में रचनात्मक सुझाव दिया जाना संघ के लक्ष्यों में सम्मिलित है। संघ के सदस्यों के मध्य स्वस्थ कार्य संस्कृति का विकास भी उनमें से एक है। इस प्रकार संघ विभाग के एक पूरक अंग या अनिवार्य Stakeholder की भूमिका में है।'],
  },
  { slug: 'promotion', stage: 0, title: ['Promotion', 'पदोन्नति'] },
  { slug: 'deputation', stage: 0, title: ['Deputation', 'प्रतिनियुक्ति'] },
];

/** Steps that apply to every issue taken from the letter. */
export const timeline: { date: Pair; text: Pair }[] = [
  { date: ['27 October 2026', '27 अक्टूबर 2026'], text: ['Requests sent to the Deputy Chief Minister and Finance & Commercial Tax Minister (GOA/New/Req/23), the Principal Secretary, Commercial Tax (GOA/New/Req/22) and the Commissioner, Commercial Tax (GOA/New/Req/21).', 'माननीय उप मुख्यमंत्री एवं वित्त एवं वाणिज्यिक कर मंत्री (GOA/New/Req/23), प्रमुख सचिव वाणिज्यिक कर (GOA/New/Req/22) एवं आयुक्त वाणिज्यिक कर (GOA/New/Req/21) को अनुरोध पत्र।'] },
  { date: ['10 December 2026', '10 दिसंबर 2026'], text: ['Letter to the Hon’ble Chief Minister (GSTSA/New/Req/24).', 'माननीय मुख्यमंत्री जी को पत्र (GSTSA/New/Req/24)।'] },
  { date: ['Present position', 'वर्तमान स्थिति'], text: ['Replies to these letters are awaited. The issues will be taken up at SGM-2027, which is under discussion.', 'इन पत्रों के उत्तर प्रतीक्षित हैं। मुद्दे SGM-2027 में विचारार्थ रखे जाएँगे, जो विचाराधीन है।'] },
];
