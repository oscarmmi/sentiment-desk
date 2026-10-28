<?php

namespace Database\Seeders;

use App\Models\Comment;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $comments = [
            'My order arrived four days late and the ceramic mug was damaged in the box.',
            'Shipping took forever. The tracking never updated and the package arrived late.',
            'The insulated bottle keeps my coffee hot all morning. Beautiful finish and great quality.',
            'Love the new travel mug — sturdy, easy to clean, and exactly as pictured.',
            'The product is lovely, but the box was crushed and delivery took a week.',
            'Nice quality overall, though it arrived later than promised and support was slow.',
        ];

        foreach ($comments as $body) {
            Comment::query()->firstOrCreate(['body' => $body]);
        }
    }
}
