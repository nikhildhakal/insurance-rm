export const defaultInsuranceRatesData = {
  heading: {
    number: '१.',
    title: 'मोटरसाइकल (सरकारी बाहेक) को बीमाशुल्क दर:',
  },
  columns: {
    cubicCapacity: 'सि.सि.',
    ownDamage: 'मोटरसाइकलको क्षति /हानि-नोक्सानी तथा व्यक्तिगत दुर्घटना बीमा',
    vehicleAge: 'दर्ता भएको मितिदेखि गणना गर्दा सवारी साधनको उमेर',
    thirdParty: 'तेस्रो पक्ष प्रतिको दायित्व तथा व्यक्तिगत दुर्घटना बीमा',
  },
  ageBands: [
    { key: 'underFiveYears', label: 'पाँच वर्षभन्दा कम', reference: '(क)' },
    { key: 'fiveToTenYears', label: '५ वर्षदेखि १० वर्षसम्म' },
    { key: 'overTenYears', label: '१० वर्षभन्दा बढी' },
  ],
  rates: [
    {
      id: 'under-150-cc',
      cubicCapacity: '१५० भन्दा कम',
      ageRates: {
        underFiveYears: 'घोषित मूल्यको १.५ प्रतिशत',
        fiveToTenYears: '(क) को दरमा १५ प्रतिशत थप',
        overTenYears: '(क) को दरमा २५ प्रतिशत थप',
      },
      thirdPartyPremium: 'रु. १,२००/-',
    },
    {
      id: '150-to-250-cc',
      cubicCapacity: '१५० देखि २५० सम्म',
      ageRates: {
        underFiveYears: 'घोषित मूल्यको १.५ प्रतिशत',
        fiveToTenYears: '(क) को दरमा १५ प्रतिशत थप',
        overTenYears: '(क) को दरमा २५ प्रतिशत थप',
      },
      thirdPartyPremium: 'रु. १,७००/-',
    },
    {
      id: 'over-250-cc',
      cubicCapacity: '२५० भन्दा बढी',
      ageRates: {
        underFiveYears: 'घोषित मूल्यको १.५ प्रतिशत',
        fiveToTenYears: '(क) को दरमा १५ प्रतिशत थप',
        overTenYears: '(क) को दरमा २५ प्रतिशत थप',
      },
      thirdPartyPremium: 'रु. १,९००/-',
    },
  ],
  note: {
    label: 'द्रष्टव्य:',
    text: 'मोटरसाइकलको क्षति /हानि-नोक्सानी विरुद्धको बीमाको न्यूनतम बीमाशुल्क रु. १,०००/- हुनेछ ।',
  },
}

