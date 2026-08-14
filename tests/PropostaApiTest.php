<?php

namespace Tests;

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

class PropostaApiTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $namespace = 'App';

    protected function setUp(): void
    {
        parent::setUp();
    }

    protected function tearDown(): void
    {
        $db = db_connect('tests');

        $db->table('proposta_auditorias')->emptyTable();
        $db->table('idempotency_keys')->emptyTable();
        $db->table('propostas')->emptyTable();
        $db->table('clientes')->emptyTable();

        parent::tearDown();
    }

    public function testRotaPropostasRespondeComSucesso(): void
    {
        $result = $this->get('api/v1/propostas');

        $result->assertStatus(200);
    }

    public function testConflitoDeVersaoRetorna409(): void
    {
        $this->hasInDatabase('clientes', [
            'id'         => 1,
            'nome'       => 'Cliente Teste',
            'email'      => 'teste@example.com',
            'documento'  => '52998224725',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        $this->hasInDatabase('propostas', [
            'id'           => 1,
            'cliente_id'   => 1,
            'produto'      => 'Produto Teste',
            'valor_mensal' => 100.00,
            'status'       => 'DRAFT',
            'origem'       => 'APP',
            'versao'       => 2,
            'created_at'   => date('Y-m-d H:i:s'),
            'updated_at'   => date('Y-m-d H:i:s'),
            'deleted_at'   => null,
        ]);

        $payload = [
            'valor_mensal' => 150.00,
            'versao'       => 1,
        ];

        $result = $this->withBody(json_encode($payload))->withHeaders(['Content-Type' => 'application/json',])->patch('api/v1/propostas/1');

        $result->assertStatus(409);
    }

    public function testTransicaoDraftParaSubmitted(): void
    {
        $this->hasInDatabase('clientes', [
            'id'         => 1,
            'nome'       => 'Cliente Teste',
            'email'      => 'transicao@example.com',
            'documento'  => '52998224725',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        $this->hasInDatabase('propostas', [
            'id'           => 1,
            'cliente_id'   => 1,
            'produto'      => 'Produto Teste',
            'valor_mensal' => 100.00,
            'status'       => 'DRAFT',
            'origem'       => 'APP',
            'versao'       => 1,
            'created_at'   => date('Y-m-d H:i:s'),
            'updated_at'   => date('Y-m-d H:i:s'),
            'deleted_at'   => null,
        ]);

        $result = $this->withHeaders(['Idempotency-Key' => 'teste-submit-001', ])->post('api/v1/propostas/1/submit');

        $result->assertStatus(200);

        $this->seeInDatabase('propostas', [
            'id'     => 1,
            'status' => 'SUBMITTED',
            'versao' => 2,
        ]);
    }
    public function testSubmitComStatusInvalidoRetorna409(): void
    {
        $this->hasInDatabase('clientes', [
            'id'         => 1,
            'nome'       => 'Cliente Teste',
            'email'      => 'invalido@example.com',
            'documento'  => '52998224725',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        $this->hasInDatabase('propostas', [
            'id'           => 1,
            'cliente_id'   => 1,
            'produto'      => 'Produto Teste',
            'valor_mensal' => 100.00,
            'status'       => 'APPROVED',
            'origem'       => 'APP',
            'versao'       => 1,
            'created_at'   => date('Y-m-d H:i:s'),
            'updated_at'   => date('Y-m-d H:i:s'),
            'deleted_at'   => null,
        ]);

        $result = $this->withHeaders(['Idempotency-Key' => 'teste-submit-invalido-001',])->post('api/v1/propostas/1/submit');

        $result->assertStatus(409);

        $this->seeInDatabase('propostas', [
            'id'     => 1,
            'status' => 'APPROVED',
            'versao' => 1,
        ]);
    }
    public function testSubmitIdempotenteNaoDuplicaEfeito(): void
    {
        $this->hasInDatabase('clientes', [
            'id'         => 1,
            'nome'       => 'Cliente Teste',
            'email'      => 'idempotencia@example.com',
            'documento'  => '52998224725',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        $this->hasInDatabase('propostas', [
            'id'           => 1,
            'cliente_id'   => 1,
            'produto'      => 'Produto Teste',
            'valor_mensal' => 100.00,
            'status'       => 'DRAFT',
            'origem'       => 'APP',
            'versao'       => 1,
            'created_at'   => date('Y-m-d H:i:s'),
            'updated_at'   => date('Y-m-d H:i:s'),
            'deleted_at'   => null,
        ]);

        $headers = [
            'Idempotency-Key' => 'teste-idempotencia-submit-001',
        ];
        $primeiraResposta = $this->withHeaders($headers)->post('api/v1/propostas/1/submit');

        $primeiraResposta->assertStatus(200);
        $segundaResposta = $this->withHeaders($headers)->post('api/v1/propostas/1/submit');

        $segundaResposta->assertStatus(200);

        $this->seeInDatabase('propostas', [
            'id'     => 1,
            'status' => 'SUBMITTED',
            'versao' => 2,
        ]);


        $quantidadeAuditorias = db_connect('tests')
            ->table('proposta_auditorias')
            ->where('proposta_id', 1)
            ->where('evento', 'STATUS_CHANGED')
            ->countAllResults();

        $this->assertSame(1, $quantidadeAuditorias);
    }

    public function testFiltrosEPaginacao(): void
{
    $this->hasInDatabase('clientes', [
        'id'         => 1,
        'nome'       => 'Cliente Teste',
        'email'      => 'filtros@example.com',
        'documento'  => '52998224725',
        'created_at' => date('Y-m-d H:i:s'),
        'updated_at' => date('Y-m-d H:i:s'),
    ]);

    $propostas = [
        [
            'id' => 1,
            'produto' => 'Produto A',
            'status' => 'DRAFT',
            'origem' => 'APP',
        ],
        [
            'id' => 2,
            'produto' => 'Produto B',
            'status' => 'DRAFT',
            'origem' => 'APP',
        ],
        [
            'id' => 3,
            'produto' => 'Produto C',
            'status' => 'DRAFT',
            'origem' => 'APP',
        ],
        [
            'id' => 4,
            'produto' => 'Produto D',
            'status' => 'APPROVED',
            'origem' => 'APP',
        ],
        [
            'id' => 5,
            'produto' => 'Produto E',
            'status' => 'DRAFT',
            'origem' => 'SITE',
        ],
    ];

    foreach ($propostas as $proposta) {
        $this->hasInDatabase('propostas', [
            'id'           => $proposta['id'],
            'cliente_id'   => 1,
            'produto'      => $proposta['produto'],
            'valor_mensal' => 100.00,
            'status'       => $proposta['status'],
            'origem'       => $proposta['origem'],
            'versao'       => 1,
            'created_at'   => date('Y-m-d H:i:s'),
            'updated_at'   => date('Y-m-d H:i:s'),
            'deleted_at'   => null,
        ]);
    }

    $result = $this->get('api/v1/propostas?status=DRAFT&origem=APP&page=1&per_page=2');

    $result->assertStatus(200);

    $body = json_decode($result->getJSON(), true);

    $this->assertCount(2, $body['data']);

    $this->assertSame(3, $body['pagination']['total']);

    $this->assertSame(2, $body['pagination']['per_page']);

    $this->assertSame(2, $body['pagination']['total_pages']);
}
}
