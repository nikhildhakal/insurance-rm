import { describe, expect, it } from 'vitest'
import { buildBananaInsuranceScheduleData } from '@/components/underwriting/templates/data/bananaInsuranceScheduleRelations'
import { buildCardamomInsuranceScheduleData } from '@/components/underwriting/templates/data/cardamomInsuranceScheduleRelations'
import { buildCoffeeInsuranceScheduleData } from '@/components/underwriting/templates/data/coffeeInsuranceScheduleRelations'
import { buildDragonFruitFarmingInsuranceScheduleData } from '@/components/underwriting/templates/data/dragonFruitFarmingInsuranceScheduleRelations'
import { buildFishInsuranceScheduleData } from '@/components/underwriting/templates/data/fishInsuranceScheduleRelations'
import { buildFruitsInsuranceScheduleData } from '@/components/underwriting/templates/data/fruitsInsuranceScheduleRelations'
import { buildGingerFarmingInsuranceScheduleData } from '@/components/underwriting/templates/data/gingerFarmingInsuranceScheduleRelations'
import { buildGoatInsuranceScheduleData } from '@/components/underwriting/templates/data/goatInsuranceScheduleRelations'
import { buildGrasslandInsuranceScheduleData } from '@/components/underwriting/templates/data/grasslandInsuranceScheduleRelations'
import { buildHoneyBeeInsuranceScheduleData } from '@/components/underwriting/templates/data/honeyBeeInsuranceScheduleRelations'
import { buildHorseInsuranceScheduleData } from '@/components/underwriting/templates/data/horseInsuranceScheduleRelations'
import { buildJunarOrangeFarmingInsuranceScheduleData } from '@/components/underwriting/templates/data/junarOrangeFarmingInsuranceScheduleRelations'
import { buildKiwiFarmingInsuranceScheduleData } from '@/components/underwriting/templates/data/kiwiFarmingInsuranceScheduleRelations'
import { buildLemonFarmingInsuranceScheduleData } from '@/components/underwriting/templates/data/lemonFarmingInsuranceScheduleRelations'
import { buildLentilInsuranceScheduleData } from '@/components/underwriting/templates/data/lentilInsuranceScheduleRelations'
import { buildMangoFarmingInsuranceScheduleData } from '@/components/underwriting/templates/data/mangoFarmingInsuranceScheduleRelations'
import { buildMenthaFarmingInsuranceScheduleData } from '@/components/underwriting/templates/data/menthaFarmingInsuranceScheduleRelations'
import { buildMushroomInsuranceScheduleData } from '@/components/underwriting/templates/data/mushroomInsuranceScheduleRelations'
import { buildOrangeFarmingInsuranceScheduleData } from '@/components/underwriting/templates/data/orangeFarmingInsuranceScheduleRelations'
import { buildOstrichInsuranceScheduleData } from '@/components/underwriting/templates/data/ostrichInsuranceScheduleRelations'
import { buildPaddyInsuranceScheduleData } from '@/components/underwriting/templates/data/paddyInsuranceScheduleRelations'
import { buildPheasantKalijInsuranceScheduleData } from '@/components/underwriting/templates/data/pheasantKalijInsuranceScheduleRelations'
import { buildPigInsuranceScheduleData } from '@/components/underwriting/templates/data/pigInsuranceScheduleRelations'
import { buildPotatoInsuranceScheduleData } from '@/components/underwriting/templates/data/potatoInsuranceScheduleRelations'
import { buildPoultryInsuranceScheduleData } from '@/components/underwriting/templates/data/poultryInsuranceScheduleRelations'
import { buildSeedProductionInsuranceScheduleData } from '@/components/underwriting/templates/data/seedProductionInsuranceScheduleRelations'
import { buildSugarcaneInsuranceScheduleData } from '@/components/underwriting/templates/data/sugarcaneInsuranceScheduleRelations'
import { buildTeaInsuranceScheduleData } from '@/components/underwriting/templates/data/teaInsuranceScheduleRelations'
import { buildTimurFarmingInsuranceScheduleData } from '@/components/underwriting/templates/data/timurFarmingInsuranceScheduleRelations'
import { buildTurmericFarmingInsuranceScheduleData } from '@/components/underwriting/templates/data/turmericFarmingInsuranceScheduleRelations'
import { buildVegetablesInsuranceScheduleData } from '@/components/underwriting/templates/data/vegetablesInsuranceScheduleRelations'
import { buildWalnutFarmingInsuranceScheduleData } from '@/components/underwriting/templates/data/walnutFarmingInsuranceScheduleRelations'
import { buildCattleInsuranceScheduleData } from '@/components/underwriting/templates/data/cattleInsuranceScheduleRelations'
import { agricultureEnglishScheduleConfig } from '@/components/underwriting/templates/data/agricultureEnglishScheduleConfig'
import { buildAgricultureEnglishScheduleData } from '@/components/underwriting/templates/data/agricultureEnglishScheduleData'

const builders = {
  banana: buildBananaInsuranceScheduleData,
  cardamom: buildCardamomInsuranceScheduleData,
  coffee: buildCoffeeInsuranceScheduleData,
  dragonFruit: buildDragonFruitFarmingInsuranceScheduleData,
  fish: buildFishInsuranceScheduleData,
  fruits: buildFruitsInsuranceScheduleData,
  ginger: buildGingerFarmingInsuranceScheduleData,
  goat: buildGoatInsuranceScheduleData,
  grassland: buildGrasslandInsuranceScheduleData,
  honeyBee: buildHoneyBeeInsuranceScheduleData,
  horse: buildHorseInsuranceScheduleData,
  junarOrange: buildJunarOrangeFarmingInsuranceScheduleData,
  kiwi: buildKiwiFarmingInsuranceScheduleData,
  lemon: buildLemonFarmingInsuranceScheduleData,
  lentil: buildLentilInsuranceScheduleData,
  mango: buildMangoFarmingInsuranceScheduleData,
  mentha: buildMenthaFarmingInsuranceScheduleData,
  mushroom: buildMushroomInsuranceScheduleData,
  orange: buildOrangeFarmingInsuranceScheduleData,
  ostrich: buildOstrichInsuranceScheduleData,
  paddy: buildPaddyInsuranceScheduleData,
  pheasantKalij: buildPheasantKalijInsuranceScheduleData,
  pig: buildPigInsuranceScheduleData,
  potato: buildPotatoInsuranceScheduleData,
  poultry: buildPoultryInsuranceScheduleData,
  seedProduction: buildSeedProductionInsuranceScheduleData,
  sugarcane: buildSugarcaneInsuranceScheduleData,
  tea: buildTeaInsuranceScheduleData,
  timur: buildTimurFarmingInsuranceScheduleData,
  turmeric: buildTurmericFarmingInsuranceScheduleData,
  vegetables: buildVegetablesInsuranceScheduleData,
  walnut: buildWalnutFarmingInsuranceScheduleData,
  cattle: buildCattleInsuranceScheduleData,
}

const context = {
  policy: {},
  client: { c_name: 'Ram', kyc_detail: { name_np: 'राम' } },
  insurer: {},
  riskPremium: [],
  calculationData: [],
  calculations: {},
  agents: [],
  productionFields: [],
}

describe('agriculture English config matches each class data builder', () => {
  Object.entries(builders).forEach(([key, build]) => {
    it(`${key}: every data field the config reads exists in the builder output`, () => {
      const config = agricultureEnglishScheduleConfig[key]
      const data = build(context)
      const wanted = [
        ...Object.values(config.fields),
        ...(config.policyExtraRows || []).map((row) => row.field),
        ...(config.varietyRows || []).map((row) => row.field).filter(Boolean),
        config.groupStatus?.field,
      ].filter(Boolean)
      wanted.forEach((field) => expect(Object.keys(data), `${key}.${field}`).toContain(field))
    })

    it(`${key}: English data has no Devanagari digits`, () => {
      const english = buildAgricultureEnglishScheduleData(build(context), context)
      expect(JSON.stringify(english)).not.toMatch(/[०-९]/)
    })
  })
})
