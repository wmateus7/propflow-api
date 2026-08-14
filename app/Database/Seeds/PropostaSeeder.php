<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class PropostaSeeder extends Seeder
{
    public function run()
    {
        $cliente = $this->db
            ->table('clientes')
            ->where('email', 'usuario@propflow.com')
            ->get()
            ->getRowArray();

        if (!$cliente) {
            return;
        }

        $dados = [
            [
                'cliente_id'   => $cliente['id'],
                'produto'      => 'Plano Empresarial',
                'valor_mensal' => 149.90,
                'status'       => 'DRAFT',
                'origem'       => 'APP',
                'versao'       => 1,
                'created_at'   => date('Y-m-d H:i:s'),
                'updated_at'   => date('Y-m-d H:i:s'),
                'deleted_at'   => null,
            ],
            [
                'cliente_id'   => $cliente['id'],
                'produto'      => 'Plano Profissional',
                'valor_mensal' => 249.90,
                'status'       => 'SUBMITTED',
                'origem'       => 'SITE',
                'versao'       => 2,
                'created_at'   => date('Y-m-d H:i:s'),
                'updated_at'   => date('Y-m-d H:i:s'),
                'deleted_at'   => null,
            ]
        ];

        $this->db
            ->table('propostas')
            ->insertBatch($dados);
    }
}