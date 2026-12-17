<?php
namespace Database\Seeders;

use App\Models\{User,SportCategory,Facility,Court,Equipment};
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Never seed public default credentials. Set a local password explicitly.
        if (app()->environment('local','testing') && ($password = env('SPORTHUB_ADMIN_PASSWORD'))) {
            if (strlen($password) < 12) throw new \RuntimeException('Admin password must have at least 12 characters.');
            $admin = User::firstOrNew(['email'=>'admin@sporthub.test']);
            if (!$admin->exists) {
                $admin->forceFill(['name'=>'Administrator','role'=>'admin','password'=>$password])->save();
            }
        }
        $categories = [];
        foreach (['Badminton','Futsal','Basket','Tenis','Voli'] as $name) {
            $categories[$name] = SportCategory::firstOrCreate(['name'=>$name]);
        }
        $facilities = [];
        foreach (['Area Parkir','Toilet','Musala','Ruang Ganti','Kantin'] as $name) {
            $facilities[$name] = Facility::firstOrCreate(['name'=>$name])->id;
        }
        foreach ([
            ['Badminton','Badminton Court A','indoor',50000,'08:00','22:00'],
            ['Badminton','Badminton Court B','indoor',65000,'08:00','22:00'],
            ['Futsal','Futsal Court A','indoor',120000,'08:00','23:00'],
            ['Basket','Basket Court A','outdoor',100000,'08:00','21:00'],
            ['Tenis','Tennis Court A','outdoor',90000,'07:00','21:00'],
        ] as [$category,$name,$type,$price,$open,$close]) {
            $court = Court::firstOrCreate(['name'=>$name],[
                'sport_category_id'=>$categories[$category]->id,'type'=>$type,
                'price_per_hour'=>$price,'opening_time'=>$open,'closing_time'=>$close,'is_active'=>true
            ]);
            $court->facilities()->syncWithoutDetaching([$facilities['Area Parkir'],$facilities['Toilet']]);
        }
        foreach ([
            ['Badminton','Raket Standard',10,10000],['Badminton','Raket Premium',5,15000],
            ['Futsal','Bola Futsal',5,15000],['Futsal','Rompi',20,5000],
            ['Basket','Bola Basket',5,15000],['Tenis','Raket Tenis',6,20000],['Voli','Bola Voli',5,10000],
        ] as [$category,$name,$stock,$price]) {
            Equipment::firstOrCreate(['name'=>$name],[
                'sport_category_id'=>$categories[$category]->id,'stock'=>$stock,'price_per_hour'=>$price,'is_active'=>true
            ]);
        }
    }
}
