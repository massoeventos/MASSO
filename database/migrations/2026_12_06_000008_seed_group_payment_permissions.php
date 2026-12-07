<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SeedGroupPaymentPermissions extends Migration
{
    private const PERMISSIONS_MAP = [
        'payments.group.create' => ['name' => 'Pagos Grupales - Crear', 'copy_from' => 'payments.create'],
        'payments.group.store' => ['name' => 'Pagos Grupales - Almacenar', 'copy_from' => 'payments.create'],
        'payments.group.template' => ['name' => 'Pagos Grupales - Descargar Plantilla', 'copy_from' => 'payments.show'],
        'payments.group.import' => ['name' => 'Pagos Grupales - Importar Excel', 'copy_from' => 'payments.show'],
        'payments.group.participants.store' => ['name' => 'Pagos Grupales - Agregar Participante', 'copy_from' => 'payments.show'],
        'payments.group.participants.destroy' => ['name' => 'Pagos Grupales - Eliminar Participante', 'copy_from' => 'payments.show'],
        'payments.group.participants.document' => ['name' => 'Pagos Grupales - Adjuntar Documento', 'copy_from' => 'payments.show'],
        'payments.group.approve' => ['name' => 'Pagos Grupales - Aprobar Inscritos', 'copy_from' => 'payments.show'],
        'payments.group.notify' => ['name' => 'Pagos Grupales - Notificar Participantes', 'copy_from' => 'payments.show'],
    ];

    public function up()
    {
        if (!Schema::hasTable('permissions') || !Schema::hasTable('permission_role')) {
            return;
        }

        $now = now();
        $adminRoleId = Schema::hasTable('roles')
            ? DB::table('roles')->where('slug', 'admin')->value('id')
            : null;

        foreach (self::PERMISSIONS_MAP as $slug => $meta) {
            DB::table('permissions')->updateOrInsert(
                ['slug' => $slug],
                [
                    'name' => $meta['name'],
                    'description' => '',
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            );

            $permissionId = DB::table('permissions')->where('slug', $slug)->value('id');
            if (!$permissionId) {
                continue;
            }

            $sourcePermissionId = DB::table('permissions')->where('slug', $meta['copy_from'])->value('id');
            $roleIds = $sourcePermissionId
                ? DB::table('permission_role')->where('permission_id', $sourcePermissionId)->pluck('role_id')->all()
                : [];

            if (empty($roleIds) && $adminRoleId) {
                $roleIds = [$adminRoleId];
            }

            foreach ($roleIds as $roleId) {
                $exists = DB::table('permission_role')
                    ->where('permission_id', $permissionId)
                    ->where('role_id', $roleId)
                    ->exists();
                if (!$exists) {
                    DB::table('permission_role')->insert([
                        'permission_id' => $permissionId,
                        'role_id' => $roleId,
                    ]);
                }
            }
        }
    }

    public function down()
    {
        if (!Schema::hasTable('permissions')) {
            return;
        }

        $slugs = array_keys(self::PERMISSIONS_MAP);
        $ids = DB::table('permissions')->whereIn('slug', $slugs)->pluck('id')->all();

        if (!empty($ids) && Schema::hasTable('permission_role')) {
            DB::table('permission_role')->whereIn('permission_id', $ids)->delete();
        }

        DB::table('permissions')->whereIn('slug', $slugs)->delete();
    }
}
