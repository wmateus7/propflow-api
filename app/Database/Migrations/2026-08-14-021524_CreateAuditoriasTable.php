<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateAuditoriasTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            "id" => [
                "type" => "INT",
                "unsigned" => true,
                "auto_increment" => true
            ],
            "proposta_id" => [
                "type" => "INT",
                "unsigned" => true,
            ],
            "actor" => [
                "type" => 'VARCHAR',
                'constraint' => 155
            ],
            'evento' => [
                'type' => 'ENUM',
                'constraint' => [
                    'CREATED',
                    'UPDATED_FIELDS',
                    'STATUS_CHANGED',
                    'DELETED_LOGICAL'
                ]
            ],
            'payload' => [
                'type' => 'JSON',
                'null' => true
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey(
            'proposta_id',
            'propostas',
            'id',
            'CASCADE',
            'RESTRICT'
        );
        $this->forge->createTable('proposta_auditorias');
    }

    public function down()
    {
        $this->forge->dropTable('proposta_auditorias');
    }
}
