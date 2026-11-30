<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $user = User::updateOrCreate(
            ['email' => 'demo@blog-api.test'],
            ['name' => 'Blog API Demo', 'password' => 'password']
        );

        $user->posts()->updateOrCreate(
            ['title' => 'Bienvenido a Blog API'],
            [
                'content' => 'Este artículo de demostración verifica que la API puede crear y mostrar publicaciones.',
                'is_published' => true,
            ]
        );

        $user->posts()->updateOrCreate(
            ['title' => 'Consejos para escribir en el blog'],
            [
                'content' => 'Organiza tus ideas, escribe con claridad y revisa el contenido antes de publicarlo.',
                'is_published' => true,
            ]
        );

        $user->posts()->updateOrCreate(
            ['title' => 'Borrador de ejemplo'],
            [
                'content' => 'Este artículo permanece como borrador hasta que se marque como publicado.',
                'is_published' => false,
            ]
        );
    }
}
