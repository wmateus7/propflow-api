<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePropostaTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'unsigned'       => true,
                'auto_increment' => true
            ],
            'cliente_id' => [
                'type' => 'INT',
                'unsigned' => true,
            ],
            'produto' => [
                'type' => 'VARCHAR',
                'constraint' => 255
            ],
            'valor_mensal' => [
                'type' => 'DECIMAL',
                'constraint' => '10,2'
            ],
            'status' => [
                'type' => 'ENUM',
                'constraint' => [
                    'DRAFT',
                    'SUBMITTED',
                    'APPROVED',
                    'REJECTED',
                    'CANCELED'
                ],
                'default' => 'DRAFT'
            ],
            'origem' => [
                'type' => 'ENUM',
                'constraint' => [
                    'APP',
                    'SITE',
                    'API'
                ]
            ],
            'versao' => [
                'type' => 'INT',
                'unsigned' => true,
                'default' => 1
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'deleted_at' => [
                'type' => 'DATETIME',
                'null' => true
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey(
            'cliente_id',
            'clientes',
            'id',
            'CASCADE',
            'RESTRICT'
        );
        $this->forge->createTable('propostas');
    }

    public function down()
    {
        $this->forge->dropTable('propostas');
    }
}
