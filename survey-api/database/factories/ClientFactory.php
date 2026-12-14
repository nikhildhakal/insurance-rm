<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Client>
 */
class ClientFactory extends Factory
{
    protected $model = Client::class;

    public function definition(): array
    {
        // Get faker instance safely
        $faker = $this->faker ?? \Faker\Factory::create();

        // Nepali names
        $clientNames = [
            // Individuals
            'Sita Paudel',
            'Hari Lama',
            'Sanjay Subedi',
            'Ram Sharma',
            'Gita Thapa',
            'Bikash Gurung',
            'Anjali KC',
            'Deepak Rai',
            'Prakash Adhikari',
            'Nirmala Shrestha',
            'Raju Karki',
            'Sunita Gurung',
            'Kamal Bhandari',
            'Sarita Poudel',
            'Binod Khadka',
            'Mina Tamang',
            'Ramesh Oli',
            'Sushma Basnet',
            'Dipesh Maharjan',
            'Alina Joshi',
            'Kiran Neupane',
            'Roshan Thapa',
            'Sabina Rai',
            'Manoj Dahal',
            'Puja Koirala',
            'Arjun Bohora',
            'Suman Acharya',
            'Kabita KC',
            'Nabin Regmi',
            'Ashmita Shahi',
            'Tek Bahadur Magar',
            'Laxmi Khatri',
            'Bibek Ghimire',
            'Reshma Ale',
            'Sagar Pandey',
            'Pratima Kharel',
            'Nischal Rijal',
            'Manisha Bhattarai',
            'Dinesh Chaudhary',
            'Asmita Limbu',

            // Banks
            'Everest Bank Limited',
            'Nabil Bank Limited',
            'Global IME Bank',
            'NIC Asia Bank',
            'Prabhu Bank',
            'Nepal Investment Mega Bank',
            'Sanima Bank',
            'Machhapuchchhre Bank',
            'Kumari Bank',
            'Siddhartha Bank',
            'Laxmi Sunrise Bank',
            'Agricultural Development Bank',
            'Nepal SBI Bank',
            'Civil Bank Nepal',
            'Century Commercial Bank',
            'Prime Commercial Bank',
            'Citizens Bank International',
            'Rastriya Banijya Bank',
            'Mega Bank Nepal',
            'Sunrise Bank',
            'Himalayan Bank',
            'Nepal Bangladesh Bank',
            'Jyoti Bikas Bank',
            'Muktinath Bikas Bank',
            'Garima Bikas Bank',
            'Shangrila Development Bank',
            'Kamana Sewa Bikas Bank',
            'Saptakoshi Development Bank',
            'Excel Development Bank',
            'Corporate Development Bank',

            // Companies
            'Himalayan Tech Solutions Pvt Ltd',
            'Evergreen Trading House',
            'Kathmandu Builders Pvt Ltd',
            'Nepal Agro Industries',
            'Annapurna Logistics',
            'Mount View Enterprises',
            'Shree Ganesh Suppliers',
            'Lotus Hydropower Company',
            'Yeti Construction Group',
            'Buddha Cement Industries',
            'Gorkha Steel Works',
            'Himalayan Export House',
            'Everest Manufacturing Pvt Ltd',
            'Pathivara Traders',
            'Sunrise Electronics Nepal',
            'Valley Furniture Industries',
            'Pokhara Food Industries',
            'Green Energy Nepal',
            'Koshi Packaging Pvt Ltd',
            'Mero Software Solutions',
            'Reliable Cargo Services',
            'Nepal Auto Distributors',
            'Trishuli Engineering Works',
            'Janaki Textile Industries',
            'Skyline Media House',
            'Himal Trade Link',
            'Capital Ventures Nepal',
            'Fusion Digital Pvt Ltd',
            'Eastern Suppliers Nepal',
            'Western Multipurpose Company',

            // Cooperatives
            'Shree Savings and Credit Cooperative',
            'Janata Multipurpose Cooperative',
            'Sahara Cooperative Nepal',
            'Aasha Saving Cooperative',
            'Bagmati Cooperative Society',
            'Everest Cooperative Group',
            'Samriddhi Cooperative',
            'Miteri Cooperative Ltd',
            'Pragati Agriculture Cooperative',
            'Sajha Cooperative Nepal',
        ];

        // Nepali addresses
        $addresses = [
            'Kathmandu-15, Bagmati',
            'Lalitpur-5, Patan',
            'Bhaktapur-2, Durbar Square',
            'Pokhara-8, Kaski',
            'Biratnagar-3, Morang',
            'Bharatpur-10, Chitwan',
            'Butwal-6, Rupandehi',
            'Hetauda-9, Makwanpur',
            'Dharan-15, Sunsari',
            'Janakpur-4, Dhanusha',
            'Nepalgunj-7, Banke',
            'Dipayal-1, Doti'
        ];

        return [
            'created_by' => User::whereHas('roles', fn($q) => $q->where('name', 'admin'))->inRandomOrder()->first()?->id ?? 1,
            'c_name' => $faker->unique()->randomElement($clientNames),
            'c_address'  => $faker->randomElement($addresses),
            'c_phone'    => '98' . $faker->numerify('########'), // Removed unique() to avoid exhaustion with limited names
            'email'      => $faker->unique()->safeEmail(),
        ];
    }
}
