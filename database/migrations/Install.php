<?php

use CraftCms\Cms\Database\Migration;
use CraftCms\Cms\Database\Table;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use thedrama\craftsesame\records\AuthenticationRecord;
use thedrama\craftsesame\records\SettingsRecord;

// Same tables as Sesame 1.x for Craft 5, so existing installations keep their data.
return new class() extends Migration {
    public function up(): void
    {
        Schema::create(AuthenticationRecord::TABLE, function(Blueprint $table) {
            $table->increments('id');
            $table->string('token', 32)->index();
            $table->integer('userId');
            $table->dateTime('dateCreated');
            $table->dateTime('dateUpdated');
            $table->integer('lifetime');
            $table->boolean('tokenUsed')->default(false);

            $table->foreign('userId')->references('id')->on(Table::USERS)->cascadeOnDelete()->cascadeOnUpdate();
        });

        Schema::create(SettingsRecord::TABLE, function(Blueprint $table) {
            $table->increments('id');
            $table->integer('siteId');
            $table->boolean('allowUserRegistration')->default(true);
            $table->string('allowedHosts')->nullable();
            $table->json('logoSource');
            $table->integer('lifetime')->default(15 * 60);
            $table->string('redirectUrl')->nullable();
            $table->dateTime('dateCreated');
            $table->dateTime('dateUpdated');

            $table->foreign('siteId')->references('id')->on(Table::SITES)->cascadeOnDelete()->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(AuthenticationRecord::TABLE);
        Schema::dropIfExists(SettingsRecord::TABLE);
    }
};
