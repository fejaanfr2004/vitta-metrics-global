<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Connect clinic-specific roles to actual clinic units.
        Schema::table('roles', function (Blueprint $table) {
            $table->foreign('tenant_id', 'roles_tenant_id_foreign')
                ->references('id')
                ->on('units')
                ->restrictOnDelete();
        });

        // Connect assigned roles to valid clinic units.
        Schema::table('model_has_roles', function (Blueprint $table) {
            $table->foreign('tenant_id', 'model_has_roles_tenant_id_foreign')
                ->references('id')
                ->on('units')
                ->restrictOnDelete();
        });

        // Connect directly assigned permissions to valid clinic units.
        Schema::table('model_has_permissions', function (Blueprint $table) {
            $table->foreign('tenant_id', 'model_has_permissions_tenant_id_foreign')
                ->references('id')
                ->on('units')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('model_has_permissions', function (Blueprint $table) {
            $table->dropForeign('model_has_permissions_tenant_id_foreign');
        });

        Schema::table('model_has_roles', function (Blueprint $table) {
            $table->dropForeign('model_has_roles_tenant_id_foreign');
        });

        Schema::table('roles', function (Blueprint $table) {
            $table->dropForeign('roles_tenant_id_foreign');
        });
    }
};
