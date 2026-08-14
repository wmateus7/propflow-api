<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class ClienteSeeder extends Seeder
{
    public function run()
    {
           $dados = [
            [
                'nome'       => 'Usuario Padrao',
                'email'      => 'usuario@propflow.com',
                'documento'  => '23892361037',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ],
            [
                'nome'       => 'Empresa PropFlow Ltda',
                'email'      => 'empresa@propflow.com',
                'documento'  => '11222333000181',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]
        ];

        $this->db->table('clientes')->insertBatch($dados);
    }
}
