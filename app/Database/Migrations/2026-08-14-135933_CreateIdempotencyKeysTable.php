<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateIdempotencyKeysTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],

            'idempotency_key' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
            ],

            'operacao' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
            ],

            'request_hash' => [
                'type'       => 'VARCHAR',
                'constraint' => 64,
            ],

            'resource_id' => [
                'type'     => 'INT',
                'unsigned' => true,
                'null'     => true,
            ],

            'response_payload' => [
                'type' => 'TEXT',
                'null' => true,
            ],

            'status_code' => [
                'type' => 'INT',
            ],

            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addKey('id', true);

        $this->forge->addUniqueKey(
            ['idempotency_key', 'operacao'],
            'unique_idempotency_operation'
        );

        $this->forge->createTable('idempotency_keys');
    }

    public function down()
    {
        $this->forge->dropTable('idempotency_keys');
    }
}
