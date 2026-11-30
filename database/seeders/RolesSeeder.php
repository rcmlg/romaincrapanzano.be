<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesSeeder extends Seeder
{
    public const PERMISSIONS = [
        'acces-admin',
        'projets.voir',
        'projets.creer',
        'projets.modifier',
        'projets.supprimer',
        'projets.publier',
        'projets.traduire',
        'photos.gerer',
        'utilisateurs.gerer',
    ];

    public const ROLES = [
        'admin' => self::PERMISSIONS,
        'redacteur' => ['acces-admin', 'projets.voir', 'projets.creer', 'projets.modifier', 'projets.traduire', 'photos.gerer'],
        'traducteur' => ['acces-admin', 'projets.voir', 'projets.traduire'],
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $nom) {
            Permission::findOrCreate($nom, 'web');
        }

        foreach (self::ROLES as $role => $permissions) {
            Role::findOrCreate($role, 'web')->syncPermissions($permissions);
        }

        Permission::where('guard_name', 'web')->whereNotIn('name', self::PERMISSIONS)->get()->each->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
