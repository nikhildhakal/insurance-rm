import {
  getPolicyProductCode,
  policyProductionFieldsByProductCode,
} from './policyProductionFields'

export const policyFormFieldCatalog = {
  limitations_of_use: {
    value: 'limitations_of_use',
    label: 'Limitations of Use (प्रयोगको सीमा)',
    title: 'प्रयोगको सीमा:',
    placement: 'vehicle_details',
    control: 'template',
    defaultValue:
      'यस बीमालेख अन्तर्गत रक्षावरण गरिएको सवारी साधन भाडा, इनाम, संगठनात्मक दौड, प्रतियोगिता, टिकाउ परीक्षण, गति परीक्षण वा कुनै कार्यसँग सम्बन्धित कुनै प्रयोजनमा प्रयोग गर्न पाइने छैन ।',
  },
  driver: {
    value: 'driver',
    label: 'Driver (चालक)',
    title: 'चालकः',
    placement: 'vehicle_details',
    control: 'template',
    defaultValue:
      'निम्नमध्ये कुनैः (क) वीमित स्वयं वा (ख) वीमितको साधारण जानकारी र वा सहमतिले सवारी साधन चलाउने व्यक्ति । चालकसंग उक्त ............. चलाउने अनुमतिपत्र भएको र त्यस्तो अनुमतिपत्र राख्न वा प्राप्त गर्न अयोग्य नठहरिएको हुनुपर्नेछ ।',
  },
  limitations_of_third_party_liability: {
    value: 'limitations_of_third_party_liability',
    label: 'Limitations of Third Party Liability (तेस्रो पक्ष दायित्वको सीमा)',
    title: 'तेस्रो पक्ष दायित्वको सीमा:',
    placement: 'vehicle_details',
    control: 'template',
    defaultValue:
      '(क) व्यक्तिको मूल्य/अनुभव/चोटपटकको हकमा बढीमा रु. ................/- (ख) सम्पत्तिको हकमा बढीमा रु. .................../-',
  },
  additional_benefits: {
    value: 'additional_benefits',
    label: 'Additional Benefits (अतिरिक्त सुविदा)',
    title: 'अतिरिक्त सुविधा:',
    placement: 'vehicle_details',
    control: 'template',
    defaultValue:
      '........... हकमा ........ दर परिच्छेदको प्रकरण नं. ..... मा उल्लेख भए बमोजिम .................................... कायम हुनेछ ।',
  },
  premium_calculation: {
    value: 'premium_calculation',
    label: 'Insurance premium calculation (बीमाशुल्कको हिसाब)',
    title: 'बीमाशुल्कको हिसाब:',
    placement: 'premium_calculation',
    control: 'template',
    defaultValue: '(संलग्न तालिका बमोजिम)',
  },
  attached_confirmation_numbers: {
    value: 'attached_confirmation_numbers',
    label: 'Attached Confirmation Numbers (संलग्न सम्पुष्टि नम्बरहरु)',
    title: 'संलग्न सम्पुष्टि नम्बरहरु',
    placement: 'premium_calculation',
    control: 'template',
    defaultValue: '',
  },
  disclaimer: {
    value: 'disclaimer',
    label: 'Disclaimer',
    title: '',
    placement: 'footer',
    control: 'template',
    defaultValue:
      'यस तालिकामा उल्लेख भएको प्रयोगको सीमा उल्लंघन भएमा बीमकले बीमितलाई क्षतिपूर्ति दिनेछैन ।',
  },
}

const motorPolicyFormFields = [
  { value: 'limitations_of_use', defaultVisible: true },
  { value: 'driver', defaultVisible: true },
  { value: 'limitations_of_third_party_liability', defaultVisible: false },
  { value: 'additional_benefits', defaultVisible: false },
  { value: 'premium_calculation', defaultVisible: true },
  { value: 'attached_confirmation_numbers', defaultVisible: true },
  { value: 'disclaimer', defaultVisible: true },
]

export const policyFormFieldsByProductCode = Object.fromEntries(
  Object.keys(policyProductionFieldsByProductCode).map((productCode) => [
    productCode,
    motorPolicyFormFields,
  ]),
)

const motorcycleProductCode = 'motor-insurance-motorcycle-insurancepolicy'

const configurationForProduct = (product) => {
  const productCode = getPolicyProductCode(product)
  if (productCode)
    return (
      policyFormFieldsByProductCode[productCode] ||
      policyFormFieldsByProductCode[motorcycleProductCode]
    )

  return policyFormFieldsByProductCode[motorcycleProductCode]
}

export const getPolicyFormFieldsForProduct = (product) =>
  configurationForProduct(product)
    .map((configuration) => {
      const field = policyFormFieldCatalog[configuration.value]
      return field ? { ...field, ...configuration } : null
    })
    .filter(Boolean)

export const createPolicyFormFieldState = (product, storedFields) => {
  const hasStoredConfiguration = storedFields !== undefined && storedFields !== null

  return getPolicyFormFieldsForProduct(product).map((field) => {
    const storedField = storedFields?.[field.value]
    const storedContent = typeof storedField === 'string' ? storedField : storedField?.content

    return {
      ...field,
      show: hasStoredConfiguration ? storedField !== undefined : field.defaultVisible,
      title:
        typeof storedField === 'object' && storedField?.title !== undefined
          ? storedField.title
          : field.title,
      content: storedContent !== undefined ? storedContent : field.defaultValue,
    }
  })
}

export const serializeVisiblePolicyFormFields = (fields = []) =>
  fields.reduce((storedFields, field) => {
    if (!field.show) return storedFields

    storedFields[field.value] = {
      title: field.title ?? '',
      content: field.content ?? '',
    }
    return storedFields
  }, {})

export const resolvePolicyFormFieldsForSchedule = (storedFields, product) => {
  const fields = createPolicyFormFieldState(product, storedFields)
  return serializeVisiblePolicyFormFields(fields)
}

export const getPolicyFormFieldsByPlacement = (storedFields = {}, placement) =>
  Object.entries(storedFields)
    .map(([value, field]) => ({
      value,
      placement: policyFormFieldCatalog[value]?.placement,
      ...field,
    }))
    .filter((field) => field.placement === placement)
