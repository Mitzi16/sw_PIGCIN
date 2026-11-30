<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Crear los Roles (usando firstOrCreate para evitar errores si ya existen)
        $superadmin = Role::firstOrCreate(['name' => 'SuperAdmin', 'guard_name' => 'web']);
        $admin = Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        $editor = Role::firstOrCreate(['name' => 'Editor', 'guard_name' => 'web']);
        $reviewer = Role::firstOrCreate(['name' => 'Revisor', 'guard_name' => 'web']);
        $postulant = Role::firstOrCreate(['name' => 'Postulante', 'guard_name' => 'web']);
        $financial = Role::firstOrCreate(['name' => 'Finanzas', 'guard_name' => 'web']);
        $adminrevista = Role::firstOrCreate(['name' => 'Admin-Revista', 'guard_name' => 'web']);
        $conferencista = Role::firstOrCreate(['name' => 'Conferencista', 'guard_name' => 'web']);
        $Tallerista = Role::firstOrCreate(['name' => 'Tallerista', 'guard_name' => 'web']);
        $Asistente = Role::firstOrCreate(['name' => 'Asistente', 'guard_name' => 'web']);
        $moderador = Role::firstOrCreate(['name' => 'Moderador', 'guard_name' => 'web']);
        $staff = Role::firstOrCreate(['name' => 'Staff', 'guard_name' => 'web']);

        // 2. Crear los Usuarios (usando updateOrCreate por correo electrónico)
        // Nota: Omití 'knowledge_area_id' e 'institution_id' para evitar errores 
        // si esas tablas están vacías. Si las necesitas, descoméntalas.
        
        $user1 = User::updateOrCreate(
            ['email' => 'vitervo.lc@cenidet.tecnm.mx'],
            [
                'name' => 'Administrador',
                'password' => Hash::make('Password'),
                'email_verified_at' => now(),
            ]
        );
        $user1->assignRole($admin);

        $user2 = User::updateOrCreate(
            ['email' => 'manuel.am@cenidet.tecnm.mx'],
            [
                'name' => 'Administrador',
                'password' => Hash::make('citca2025admin'),
                'email_verified_at' => now(),
            ]
        );
        $user2->assignRole($admin);

        $user3 = User::updateOrCreate(
            ['email' => 'rf_cenidet@tecnm.mx'],
            [
                'name' => 'Norita Financiero',
                'password' => Hash::make('citca2025xo'),
                'email_verified_at' => now(),
            ]
        );
        $user3->assignRole($financial);

        $user4 = User::updateOrCreate(
            ['email' => 'ricardo.ej@cenidet.tecnm.mx'],
            [
                'name' => 'Ricardo Fabricio Escobar Jimenez',
                'password' => Hash::make('citca2025fab'),
                'email_verified_at' => now(),
            ]
        );
        $user4->assignRole($adminrevista);

        $user5 = User::updateOrCreate(
            ['email' => 'carlos.gb@cenidet.tecnm.mx'],
            [
                'name' => 'Carlos Daniel García Beltrán',
                'password' => Hash::make('citca2025car'),
                'email_verified_at' => now(),
            ]
        );
        $user5->assignRole($adminrevista);

        $user6 = User::updateOrCreate(
            ['email' => 'vitervolopezcaballero@gmail.com'],
            [
                'name' => 'Vitervo López Caballero',
                'password' => Hash::make('Password'),
                'email_verified_at' => now(),
            ]
        );
        $user6->assignRole($postulant);

        $user7 = User::updateOrCreate(
            ['email' => 'veranocientifico@cenidet.tecnm.mx'],
            [
                'name' => 'Vitervo López Caballero',
                'password' => Hash::make('Password'),
                'email_verified_at' => now(),
            ]
        );
        $user7->assignRole($editor);

        $user8 = User::updateOrCreate(
            ['email' => 'vitervo@cenidet.edu.mx'],
            [
                'name' => 'Vitervo López Caballero',
                'password' => Hash::make('Password'),
                'email_verified_at' => now(),
            ]
        );
        $user8->assignRole($reviewer);

        // 👇 3. AGREGAMOS AL SUPER ADMIN QUE PEDISTE
        $guadalupe = User::updateOrCreate(
            ['email' => 'lmitzi918@gmail.com'],
            [
                'name' => 'Guadalupe Mitzi',
                'password' => Hash::make('12345678'),
                'email_verified_at' => now(),
            ]
        );
        $guadalupe->assignRole($superadmin);
    }
}