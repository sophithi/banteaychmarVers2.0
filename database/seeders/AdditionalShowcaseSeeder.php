<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Faq;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AdditionalShowcaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $category = Category::firstOrCreate(['slug' => 'sauces'], ['name' => 'ទឹកជ្រលក់']);
            $products = [
                'chili-sauce' => [
                    'name' => 'ទឹកម្ទេសបន្ទាយឆ្មា',
                    'summary' => 'Demo · Banteaychmar Chili Sauce',
                    'description' => 'ទឹកម្ទេសសម្រាប់អ្នកដែលចូលចិត្តបន្ថែមរសជាតិហឹរដល់ម្ហូបប្រចាំថ្ងៃ។ អាចប្រើជាទឹកជ្រលក់សម្រាប់ម្ហូបចៀន ឬលាយជាមួយគ្រឿងផ្សំផ្សេងៗសម្រាប់ម្ហូបឆា។',
                    'usage_notes' => 'សាកល្បងលាយទឹកម្ទេសជាមួយទឹកក្រូចឆ្មា និងខ្ទឹមសចិញ្ច្រាំ សម្រាប់ជ្រលក់ណែមចៀន។ សម្រាប់មីឆា ចាប់ផ្តើមដោយបន្ថែមទឹកម្ទេសបន្តិច រួចភ្លក់មើលមុននឹងបន្ថែមទៀត។',
                ],
                'tomato-sauce' => [
                    'name' => 'ទឹកប៉េងប៉ោះបន្ទាយឆ្មា',
                    'summary' => 'Demo · Banteaychmar Tomato Sauce',
                    'description' => 'ទឹកប៉េងប៉ោះសម្រាប់ជ្រលក់ដំឡូងបំពង សាច់មាន់បំពង ឬលាបលើនំប៉័ងប៊ឺហ្គឺរ។ អ្នកក៏អាចយកទៅលាយជាមួយម៉ាយូនេស ដើម្បីធ្វើទឹកជ្រលក់សម្រាប់អាហារសម្រន់។',
                    'usage_notes' => 'សាកល្បងលាបទឹកប៉េងប៉ោះស្តើងៗលើនំប៉័ង ដាក់ពោត ផ្សិត និងឈីសពីលើ រួចដុតរហូតដល់ឈីសរលាយ។',
                ],
            ];
            foreach ($products as $slug => $fields) {
                Product::firstOrCreate(['slug' => $slug], $fields + [
                    'category_id' => $category->id,
                    'status' => 'draft',
                    'featured' => false,
                ]);
            }

            $questions = [
                ['តើខ្ញុំអាចរកមើលទំហំកញ្ចប់ និងចំនួនក្នុងមួយកេសនៅឯណា?',
                    'ជ្រើសរើសផលិតផលដែលអ្នកចង់បាន រួចមើលព័ត៌មានអំពីការវេចខ្ចប់។ ប្រសិនបើមិនឃើញទំហំ ឬចំនួនក្នុងមួយកេស សូមប្រាប់យើងពីឈ្មោះផលិតផលដែលអ្នកចង់សាកសួរ។', 'products'],
                ['តើខ្ញុំគួររក្សាទុកផលិតផលយ៉ាងដូចម្តេចក្រោយពេលបើកកញ្ចប់?',
                    'សូមមើលការណែនាំអំពីការរក្សាទុកនៅលើស្លាកផលិតផលនីមួយៗ។ ប្រសិនបើការណែនាំមិនច្បាស់ សូមផ្ញើរូបស្លាកផលិតផលមកយើងដើម្បីសាកសួរបន្ថែម។', 'contact'],
                ['តើហាង ឬភោជនីយដ្ឋានត្រូវផ្តល់ព័ត៌មានអ្វីខ្លះពេលសាកសួរទិញដុំ?',
                    'សូមប្រាប់យើងពីឈ្មោះផលិតផល ចំនួនកេសដែលចង់ទិញ និងទីតាំងហាង។ អ្នកអាចសាកសួរបន្ថែមអំពីទំហំកញ្ចប់ ផលិតផលដែលមាន និងជម្រើសដឹកជញ្ជូន។', 'wholesale'],
                ['តើខ្ញុំអាចពិនិត្យវិញ្ញាបនបត្រនៅឯណា?',
                    'សូមចូលទៅទំព័រវិញ្ញាបនបត្រ ដើម្បីមើលឯកសារដែលបានផ្សព្វផ្សាយ។ ប្រសិនបើអ្នកត្រូវការឯកសារជាក់លាក់ សូមប្រាប់យើងពីឈ្មោះឯកសារ និងផលិតផលដែលពាក់ព័ន្ធ។', 'certificates'],
            ];
            foreach ($questions as $index => [$question, $answer, $page]) {
                Faq::firstOrCreate(['question' => $question], [
                    'answer' => $answer,
                    'page' => $page,
                    'visible' => false,
                    'sort_order' => ($index + 1) * 10,
                ]);
            }
        });
    }
}
