<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->assertValidData();

        Schema::table('roles', function (Blueprint $table): void {
            $table->unique(['tenant_id', 'id'], 'roles_tenant_id_id_unique');
        });

        Schema::table('tenant_memberships', function (Blueprint $table): void {
            $table->dropForeign('tenant_memberships_role_id_foreign');
            $table->foreign(['tenant_id', 'role_id'], 'tenant_memberships_tenant_id_role_id_foreign')
                ->references(['tenant_id', 'id'])
                ->on('roles')
                ->onUpdate('cascade')
                ->onDelete('restrict');
        });

        Schema::table('customers', function (Blueprint $table): void {
            $table->dropForeign('customers_user_id_foreign');
            $table->foreign(['tenant_id', 'user_id'], 'customers_tenant_id_user_id_membership_foreign')
                ->references(['tenant_id', 'user_id'])
                ->on('tenant_memberships')
                ->onUpdate('cascade')
                ->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table): void {
            $table->dropForeign('customers_tenant_id_user_id_membership_foreign');
            $table->foreign('user_id', 'customers_user_id_foreign')
                ->references('id')
                ->on('users')
                ->onDelete('set null');
        });

        Schema::table('tenant_memberships', function (Blueprint $table): void {
            $table->dropForeign('tenant_memberships_tenant_id_role_id_foreign');
            $table->foreign('role_id', 'tenant_memberships_role_id_foreign')
                ->references('id')
                ->on('roles')
                ->onDelete('restrict');
        });

        Schema::table('roles', function (Blueprint $table): void {
            $table->dropUnique('roles_tenant_id_id_unique');
        });
    }

    private function assertValidData(): void
    {
        $invalidRoles = DB::table('tenant_memberships as tm')
            ->join('roles as r', 'tm.role_id', '=', 'r.id')
            ->whereColumn('tm.tenant_id', '<>', 'r.tenant_id')
            ->count();

        if ($invalidRoles > 0) {
            throw new RuntimeException(
                "No se puede migrar: existen {$invalidRoles} membresías con un rol de otro tenant.",
            );
        }

        $missingMemberships = DB::table('customers as c')
            ->leftJoin('tenant_memberships as tm', function (JoinClause $join): void {
                $join->on('c.tenant_id', '=', 'tm.tenant_id')
                    ->on('c.user_id', '=', 'tm.user_id');
            })
            ->whereNotNull('c.user_id')
            ->whereNull('tm.id')
            ->count();

        if ($missingMemberships > 0) {
            throw new RuntimeException(
                "No se puede migrar: existen {$missingMemberships} clientes vinculados a usuarios sin membresía en su tenant.",
            );
        }

        $inactiveMemberships = DB::table('customers as c')
            ->join('tenant_memberships as tm', function (JoinClause $join): void {
                $join->on('c.tenant_id', '=', 'tm.tenant_id')
                    ->on('c.user_id', '=', 'tm.user_id');
            })
            ->where('tm.is_active', false)
            ->count();

        if ($inactiveMemberships > 0) {
            throw new RuntimeException(
                "No se puede migrar: existen {$inactiveMemberships} clientes vinculados a membresías inactivas.",
            );
        }
    }
};
