<?php

namespace App\Console\Commands;

use App\Models\District;
use DB;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:update-districts')]
#[Description('Update nepali name and province id to districts')]
class FillDistricts extends Command
{
    /**
     * Execute the console command.
     */
    public function handle()
    {
        $nepali_districts = [
            ['id' => '1', 'nepali_name' => 'ताप्लेजुङ'],
            ['id' => '2', 'nepali_name' => 'पाँचथर'],
            ['id' => '3', 'nepali_name' => 'इलाम'],
            ['id' => '4', 'nepali_name' => 'झापा'],
            ['id' => '5', 'nepali_name' => 'मोरङ'],
            ['id' => '6', 'nepali_name' => 'सुनसरी'],
            ['id' => '7', 'nepali_name' => 'धनकुटा'],
            ['id' => '8', 'nepali_name' => 'तेह्रथुम'],
            ['id' => '9', 'nepali_name' => 'सङ्खुवासभा'],
            ['id' => '10', 'nepali_name' => 'भोजपुर'],
            ['id' => '11', 'nepali_name' => 'सोलुखुम्बु'],
            ['id' => '12', 'nepali_name' => 'ओखलढुङ्गा'],
            ['id' => '13', 'nepali_name' => 'खोटाङ'],
            ['id' => '14', 'nepali_name' => 'उदयपुर'],
            ['id' => '15', 'nepali_name' => 'सप्तरी'],
            ['id' => '16', 'nepali_name' => 'सिराहा'],
            ['id' => '17', 'nepali_name' => 'धनुषा'],
            ['id' => '18', 'nepali_name' => 'महोत्तरी'],
            ['id' => '19', 'nepali_name' => 'सर्लाही'],
            ['id' => '20', 'nepali_name' => 'सिन्धुली'],
            ['id' => '21', 'nepali_name' => 'रामेछाप'],
            ['id' => '22', 'nepali_name' => 'दोलखा'],
            ['id' => '23', 'nepali_name' => 'सिन्धुपाल्चोक'],
            ['id' => '24', 'nepali_name' => 'काभ्रेपलाञ्चोक'],
            ['id' => '25', 'nepali_name' => 'ललितपुर'],
            ['id' => '26', 'nepali_name' => 'भक्तपुर'],
            ['id' => '27', 'nepali_name' => 'काठमाडौं'],
            ['id' => '28', 'nepali_name' => 'नुवाकोट'],
            ['id' => '29', 'nepali_name' => 'रसुवा'],
            ['id' => '30', 'nepali_name' => 'धादिङ'],
            ['id' => '31', 'nepali_name' => 'मकवानपुर'],
            ['id' => '32', 'nepali_name' => 'रौतहट'],
            ['id' => '33', 'nepali_name' => 'बारा'],
            ['id' => '34', 'nepali_name' => 'पर्सा'],
            ['id' => '35', 'nepali_name' => 'चितवन'],
            ['id' => '36', 'nepali_name' => 'गोरखा'],
            ['id' => '37', 'nepali_name' => 'लमजुङ'],
            ['id' => '38', 'nepali_name' => 'तनहुँ'],
            ['id' => '39', 'nepali_name' => 'स्याङ्जा'],
            ['id' => '40', 'nepali_name' => 'कास्की'],
            ['id' => '41', 'nepali_name' => 'मनाङ'],
            ['id' => '42', 'nepali_name' => 'मुस्ताङ'],
            ['id' => '43', 'nepali_name' => 'म्याग्दी'],
            ['id' => '44', 'nepali_name' => 'पर्वत'],
            ['id' => '45', 'nepali_name' => 'बागलुङ'],
            ['id' => '46', 'nepali_name' => 'गुल्मी'],
            ['id' => '47', 'nepali_name' => 'पाल्पा'],
            ['id' => '48', 'nepali_name' => 'परासी'],
            ['id' => '49', 'nepali_name' => 'रुपन्देही'],
            ['id' => '50', 'nepali_name' => 'कपिलवस्तु'],
            ['id' => '51', 'nepali_name' => 'अर्घाखाँची'],
            ['id' => '52', 'nepali_name' => 'प्युठान'],
            ['id' => '53', 'nepali_name' => 'रोल्पा'],
            ['id' => '54', 'nepali_name' => 'पश्चिम रुकुम'],
            ['id' => '55', 'nepali_name' => 'सल्यान'],
            ['id' => '56', 'nepali_name' => 'दाङ'],
            ['id' => '57', 'nepali_name' => 'बाँके'],
            ['id' => '58', 'nepali_name' => 'बर्दिया'],
            ['id' => '59', 'nepali_name' => 'सुर्खेत'],
            ['id' => '60', 'nepali_name' => 'दैलेख'],
            ['id' => '61', 'nepali_name' => 'जाजरकोट'],
            ['id' => '62', 'nepali_name' => 'डोल्पा'],
            ['id' => '63', 'nepali_name' => 'जुम्ला'],
            ['id' => '64', 'nepali_name' => 'कालिकोट'],
            ['id' => '65', 'nepali_name' => 'मुगु'],
            ['id' => '66', 'nepali_name' => 'हुम्ला'],
            ['id' => '67', 'nepali_name' => 'बाजुरा'],
            ['id' => '68', 'nepali_name' => 'बझाङ'],
            ['id' => '69', 'nepali_name' => 'अछाम'],
            ['id' => '70', 'nepali_name' => 'डोटी'],
            ['id' => '71', 'nepali_name' => 'कैलाली'],
            ['id' => '72', 'nepali_name' => 'कञ्चनपुर'],
            ['id' => '73', 'nepali_name' => 'डडेलधुरा'],
            ['id' => '74', 'nepali_name' => 'बैतडी'],
            ['id' => '75', 'nepali_name' => 'दार्चुला'],
            ['id' => '76', 'nepali_name' => 'नवलपुर'],
            ['id' => '77', 'nepali_name' => 'पूर्व रुकुम'],
        ];

        $provincesByDistrict = DB::table('municipalities')->select('district_id', 'province')->distinct()->get();
        
        foreach($nepali_districts as $district) {
            $province = $provincesByDistrict->where('district_id', $district['id'])?->first()->province ?? null;
            $this->info("Updating {$district['nepali_name']} ...");
            District::where('id', $district['id'])
                ->update([
                    'nepali_name' => $district['nepali_name'],
                    'province_id' => $province
                ]);
        }
        $this->info("Updated districts table");
    }
}
