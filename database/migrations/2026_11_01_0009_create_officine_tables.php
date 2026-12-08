<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pharmacy_users', function (Blueprint $table) {
            $table->string('email')->nullable()->after('phone');
            $table->rememberToken();
            $table->timestamp('last_login_at')->nullable();
            $table->string('last_device')->nullable(); // web | mobile
        });

        Schema::create('pharmacy_user_otps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pharmacy_user_id')->constrained()->cascadeOnDelete();
            $table->string('code_hash');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('expires_at');
            $table->timestamp('locked_until')->nullable();
            $table->timestamp('consumed_at')->nullable();
            $table->timestamps();
        });

        // Diffusion d'une recherche à une officine (une ligne par officine du rayon)
        Schema::create('search_dispatches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('search_id')->constrained()->cascadeOnDelete();
            $table->foreignId('pharmacy_id')->constrained();
            $table->decimal('distance_km', 4, 1);
            $table->enum('state', ['new', 'seen', 'answered', 'ignored', 'expired'])->default('new');
            $table->foreignId('handled_by')->nullable()->constrained('pharmacy_users')->nullOnDelete();
            $table->timestamp('seen_at')->nullable();
            $table->timestamps();
            $table->unique(['search_id', 'pharmacy_id']);
        });

        Schema::create('conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pharmacy_id')->constrained();
            $table->foreignId('client_id')->constrained();
            $table->foreignId('reservation_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('last_message_at')->nullable();
            $table->unsignedSmallInteger('unread_pharmacy')->default(0);
            $table->timestamps();
        });

        Schema::create('conversation_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $table->enum('from', ['client', 'pharmacy']);
            $table->foreignId('pharmacy_user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('body');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::create('pharmacy_activity', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pharmacy_id')->constrained();
            $table->foreignId('pharmacy_user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action');
            $table->string('target')->nullable();
            $table->string('device', 10)->default('web');
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pharmacy_activity');
        Schema::dropIfExists('conversation_messages');
        Schema::dropIfExists('conversations');
        Schema::dropIfExists('search_dispatches');
        Schema::dropIfExists('pharmacy_user_otps');
        Schema::table('pharmacy_users', fn (Blueprint $t) => $t->dropColumn(['email', 'remember_token', 'last_login_at', 'last_device']));
    }
};
