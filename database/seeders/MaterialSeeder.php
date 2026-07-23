<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Material;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class MaterialSeeder extends Seeder
{
    public function run()
    {
        Schema::disableForeignKeyConstraints();
        
        DB::table('reservation_material')->truncate();
        DB::table('reservations')->truncate();
        Material::truncate();

        Schema::enableForeignKeyConstraints();

        // 💡 Ajout du champ 'category' requis par ta base de données
        Material::create([
            'user_id' => 1,
            'name' => 'Pack Sono Professionnel',
            'description' => '2 enceintes 1000W avec pieds et micros sans fil.',
            'category' => 'Sonorisation',
            'quantity' => 5,
            'price_per_day' => 50000,
            'image' => null
        ]);

        Material::create([
            'user_id' => 1,
            'name' => 'Vidéoprojecteur HD',
            'description' => 'Vidéoprojecteur 4K luminosité 4000 lumens avec écran blanc.',
            'category' => 'Vidéo',
            'quantity' => 3,
            'price_per_day' => 35000,
            'image' => null
        ]);

        Material::create([
            'user_id' => 1,
            'name' => 'Jeu de Lumières LED',
            'description' => 'Jeux de lumières automatiques pour piste de danse.',
            'category' => 'Lumière',
            'quantity' => 8,
            'price_per_day' => 15000,
            'image' => null
        ]);
    }
}