<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('company_name')->nullable()->after('role');
            $table->string('tax_number')->nullable()->after('company_name');
            $table->string('tax_office')->nullable()->after('tax_number');
            $table->string('company_address')->nullable()->after('tax_office');
            $table->string('company_city')->nullable()->after('company_address');
            $table->string('phone')->nullable()->after('company_city');
            $table->string('contact_email')->nullable()->after('phone');
            $table->string('website')->nullable()->after('contact_email');
            $table->string('business_type')->nullable()->after('website');
        });
    }

    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'company_name', 'tax_number', 'tax_office',
                'company_address', 'company_city', 'phone',
                'contact_email', 'website', 'business_type'
            ]);
        });
    }
};