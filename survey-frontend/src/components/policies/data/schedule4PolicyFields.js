export const schedule4PolicyFields = [
  {
    value: 'bodilyInjuryLimit',
    policyKey: 'bodily_injury_limit',
    label: 'Bodily Injury Limit',
    sources: ['policy.bodily_injury_limit', 'policy.third_party_bodily_injury_limit'],
  },
  {
    value: 'propertyDamageLimit',
    policyKey: 'property_damage_limit',
    label: 'Property Damage Limit',
    sources: ['policy.property_damage_limit', 'policy.third_party_property_damage_limit'],
  },
  {
    value: 'driverEmployeeInsuredAmount',
    policyKey: 'driver_employee_insured_amount',
    label: 'Driver/Employee Insured Amount',
    sources: ['policy.driver_employee_insured_amount', 'policy.driver_insured_amount'],
  },
  {
    value: 'perPassengerInsuredAmount',
    policyKey: 'per_passenger_insured_amount',
    label: 'Per Passenger Insured Amount',
    sources: ['policy.per_passenger_insured_amount', 'policy.passenger_insured_amount'],
  },
]

export const schedule4DefaultNotes = [
  'यस प्रमाण-पत्रमा उल्लेख भएको बीमा सम्बन्धी व्यवस्थाहरु सम्बन्धित बीमालेखमा उल्लेख भए बमोजिम हुनेछ ।',
  'यो प्रमाण-पत्र हराएमा तत्काल नजिकको प्रहरी कार्यालयमा लिखित सूचना दिनु पर्नेछ ।',
  'यो प्रमाण-पत्र हराएमा वा नासिएमा यथाशिघ्र वीमकवाट प्रतिलिपि दिनु पर्नेछ ।',
  'यो प्रमाण-पत्र अनिवार्य रूपमा सवारी साधनमा राख्नु पर्नेछ ।',
]
