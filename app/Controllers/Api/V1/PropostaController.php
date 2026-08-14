<?php

namespace App\Controllers\Api\V1;

use App\Models\ClienteModel;
use App\Models\PropostaAuditoriaModel;
use App\Models\PropostaModel;
use CodeIgniter\RESTful\ResourceController;
use App\Models\IdempotencyModel;
use OpenApi\Attributes as OA;

class PropostaController extends ResourceController
{
    protected $format = 'json';
    private PropostaModel $propostaModel;
    private ClienteModel $clienteModel;
    private PropostaAuditoriaModel $auditoriaModel;
    private IdempotencyModel $idempotencyModel;

    public function __construct()
    {
        $this->propostaModel = new PropostaModel();
        $this->clienteModel = new ClienteModel();
        $this->auditoriaModel = new PropostaAuditoriaModel();
        $this->idempotencyModel = new IdempotencyModel();
    }
    #[OA\Get(
        path: '/api/v1/propostas',
        summary: 'Listar propostas',
        tags: ['Propostas'],
        parameters: [
            new OA\Parameter(
                name: 'status',
                in: 'query',
                required: false,
                schema: new OA\Schema(
                    type: 'string',
                    enum: ['DRAFT', 'SUBMITTED', 'APPROVED', 'REJECTED', 'CANCELED']
                )
            ),
            new OA\Parameter(
                name: 'origem',
                in: 'query',
                required: false,
                schema: new OA\Schema(
                    type: 'string',
                    enum: ['APP', 'SITE', 'API']
                )
            ),
            new OA\Parameter(
                name: 'page',
                in: 'query',
                required: false,
                schema: new OA\Schema(type: 'integer', example: 1)
            ),
            new OA\Parameter(
                name: 'per_page',
                in: 'query',
                required: false,
                schema: new OA\Schema(type: 'integer', example: 10)
            ),
            new OA\Parameter(
                name: 'sort',
                in: 'query',
                required: false,
                schema: new OA\Schema(
                    type: 'string',
                    enum: ['id', 'valor_mensal', 'status', 'origem', 'created_at']
                )
            ),
            new OA\Parameter(
                name: 'direction',
                in: 'query',
                required: false,
                schema: new OA\Schema(
                    type: 'string',
                    enum: ['ASC', 'DESC']
                )
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Lista paginada de propostas'
            ),
            new OA\Response(
                response: 400,
                description: 'Parâmetros inválidos'
            )
        ]
    )]
    public function index()
    {
        $status = $this->request->getGet('status');
        $origem = $this->request->getGet('origem');

        $perPage = (int) ($this->request->getGet('per_page') ?? 10);

        $sort = $this->request->getGet('sort') ?? 'id';
        $direction = strtoupper($this->request->getGet('direction') ?? 'DESC');

        if ($status) {
            $this->propostaModel->where('status', $status);
        }

        if ($origem) {
            $this->propostaModel->where('origem', $origem);
        }

        $camposOrdenacao = [
            'id',
            'valor_mensal',
            'status',
            'origem',
            'created_at'
        ];

        if (!in_array($sort, $camposOrdenacao, true)) {
            return $this->failValidationErrors([
                'sort' => 'Campo de ordenação inválido.'
            ]);
        }

        if (!in_array($direction, ['ASC', 'DESC'], true)) {
            return $this->failValidationErrors([
                'direction' => 'Direção deve ser ASC ou DESC.'
            ]);
        }

        $this->propostaModel->orderBy($sort, $direction);

        $propostas = $this->propostaModel->paginate($perPage);

        return $this->respond([
            'data' => $propostas,
            'pagination' => [
                'current_page' => $this->propostaModel->pager->getCurrentPage(),
                'per_page'     => $perPage,
                'total'        => $this->propostaModel->pager->getTotal(),
                'total_pages'  => $this->propostaModel->pager->getPageCount(),
            ]
        ]);
    }

    #[OA\Post(
        path: '/api/v1/propostas',
        summary: 'Criar proposta',
        tags: ['Propostas'],
        parameters: [
            new OA\Parameter(
                name: 'Idempotency-Key',
                in: 'header',
                required: true,
                description: 'Chave única para garantir idempotência da criação',
                schema: new OA\Schema(
                    type: 'string',
                    example: 'propflow-create-001'
                )
            )
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: [
                    'cliente_id',
                    'produto',
                    'valor_mensal',
                    'origem'
                ],
                properties: [
                    new OA\Property(
                        property: 'cliente_id',
                        type: 'integer',
                        example: 1
                    ),
                    new OA\Property(
                        property: 'produto',
                        type: 'string',
                        example: 'Plano Empresarial Premium'
                    ),
                    new OA\Property(
                        property: 'valor_mensal',
                        type: 'number',
                        format: 'float',
                        example: 149.90
                    ),
                    new OA\Property(
                        property: 'origem',
                        type: 'string',
                        enum: ['APP', 'SITE', 'API'],
                        example: 'APP'
                    )
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: 'Proposta criada com sucesso'
            ),
            new OA\Response(
                response: 400,
                description: 'Dados inválidos'
            ),
            new OA\Response(
                response: 409,
                description: 'Idempotency-Key reutilizada com dados diferentes'
            )
        ]
    )]
    public function create()
    {
        $validation = \Config\Services::validation();


        $dados = $this->request->getJSON(true);

        $idempotencyKey = $this->request->getHeaderLine('Idempotency-Key');

        if (empty($idempotencyKey)) {
            return $this->failValidationErrors([
                'Idempotency-Key' => 'O header Idempotency-Key é obrigatório.'
            ]);
        }
        $requestHash = hash(
            'sha256',
            json_encode($dados)
        );
        $idempotencia = $this->idempotencyModel
            ->where('idempotency_key', $idempotencyKey)
            ->where('operacao', 'CREATE_PROPOSAL')
            ->first();

        if ($idempotencia) {

            if ($idempotencia['request_hash'] !== $requestHash) {
                return $this->fail(
                    'Idempotency-Key já utilizada com dados diferentes.',
                    409
                );
            }

            return $this->respond(
                json_decode($idempotencia['response_payload'], true),
                (int) $idempotencia['status_code']
            );
        }

        $rules = [
            'cliente_id' => [
                'rules' => 'required|integer',
                'errors' => [
                    'required' => 'O cliente é obrigatório.',
                    'integer'  => 'O cliente informado é inválido.'
                ]
            ],

            'produto' => [
                'rules' => 'required|min_length[2]|max_length[255]',
                'errors' => [
                    'required'   => 'O produto é obrigatório.',
                    'min_length' => 'O produto deve possuir pelo menos 2 caracteres.',
                    'max_length' => 'O produto deve possuir no máximo 255 caracteres.'
                ]
            ],

            'valor_mensal' => [
                'rules' => 'required|decimal|greater_than[0]',
                'errors' => [
                    'required'     => 'O valor mensal é obrigatório.',
                    'decimal'      => 'O valor mensal deve ser um número válido.',
                    'greater_than' => 'O valor mensal deve ser maior que zero.'
                ]
            ],
            'origem' => [
                'rules' => 'required|in_list[APP,SITE,API]',
                'errors' => [
                    'required' => 'A origem é obrigatória.',
                    'in_list'  => 'Origem inválida. Valores permitidos: APP, SITE ou API.'
                ]
            ]
        ];

        $validation->setRules($rules);

        if (!$validation->run($dados)) {
            return $this->failValidationErrors(
                $validation->getErrors()
            );
        }

        $cliente = $this->clienteModel->find($dados['cliente_id']);

        if (!$cliente) {
            return $this->failValidationErrors([
                'cliente_id' => 'Cliente não encontrado.'
            ]);
        }

        // O estado inicial e a versão são controlados pela aplicação.
        $dados['status'] = 'DRAFT';
        $dados['versao'] = 1;

        $db = db_connect();
        $db->transStart();




        $propostaId = $this->propostaModel->insert($dados);
        $auditoria = [
            'proposta_id' => $propostaId,
            'actor'       => 'system',
            'evento'      => 'CREATED',
            'payload'     => json_encode($dados),
            'created_at'  => date('Y-m-d H:i:s')
        ];

        $this->auditoriaModel->insert($auditoria);

        $resposta = [
            'id' => $propostaId
        ];

        $this->idempotencyModel->insert([
            'idempotency_key'  => $idempotencyKey,
            'operacao'         => 'CREATE_PROPOSAL',
            'request_hash'     => $requestHash,
            'resource_id'      => $propostaId,
            'response_payload' => json_encode($resposta),
            'status_code'      => 201,
            'created_at'       => date('Y-m-d H:i:s')
        ]);

        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->failServerError(
                'Não foi possível criar a proposta.'
            );
        }

        return $this->respondCreated($resposta);
    }
    #[OA\Get(
        path: '/api/v1/propostas/{id}',
        summary: 'Buscar proposta por ID',
        tags: ['Propostas'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Proposta encontrada'
            ),
            new OA\Response(
                response: 404,
                description: 'Proposta não encontrada'
            )
        ]
    )]
    public function show($id = null)
    {
        $proposta = $this->propostaModel->find($id);

        if (!$proposta) {
            return $this->failNotFound(
                'Proposta não encontrada.'
            );
        }

        return $this->respond($proposta);
    }

    #[OA\Patch(
        path: '/api/v1/propostas/{id}',
        summary: 'Atualizar proposta',
        tags: ['Propostas'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            )
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['versao'],
                properties: [
                    new OA\Property(
                        property: 'cliente_id',
                        type: 'integer',
                        example: 1
                    ),
                    new OA\Property(
                        property: 'produto',
                        type: 'string',
                        example: 'Plano Empresarial Premium'
                    ),
                    new OA\Property(
                        property: 'valor_mensal',
                        type: 'number',
                        format: 'float',
                        example: 199.90
                    ),
                    new OA\Property(
                        property: 'origem',
                        type: 'string',
                        enum: ['APP', 'SITE', 'API'],
                        example: 'SITE'
                    ),
                    new OA\Property(
                        property: 'versao',
                        type: 'integer',
                        example: 1
                    )
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Proposta atualizada com sucesso'
            ),
            new OA\Response(
                response: 400,
                description: 'Dados inválidos'
            ),
            new OA\Response(
                response: 404,
                description: 'Proposta não encontrada'
            ),
            new OA\Response(
                response: 409,
                description: 'Conflito de versão'
            )
        ]
    )]
    public function update($id = null)
    {
        $dados = $this->request->getJSON(true);

        $proposta = $this->propostaModel->find($id);

        if (!$proposta) {
            return $this->failNotFound('Proposta não encontrada.');
        }

        $validation = \Config\Services::validation();

        $rules = [
            'cliente_id'   => 'permit_empty|integer',
            'produto'      => 'permit_empty|min_length[2]|max_length[255]',
            'valor_mensal' => 'permit_empty|decimal|greater_than[0]',
            'origem'       => 'permit_empty|in_list[APP,SITE,API]',
            'versao'       => 'required|integer',
        ];

        $validation->setRules($rules);

        if (!$validation->run($dados)) {
            return $this->failValidationErrors(
                $validation->getErrors()
            );
        }

        $camposEditaveis = [
            'cliente_id',
            'produto',
            'valor_mensal',
            'origem'
        ];

        $temAlteracao = false;

        foreach ($camposEditaveis as $campo) {
            if (array_key_exists($campo, $dados)) {
                $temAlteracao = true;
                break;
            }
        }

        if (!$temAlteracao) {
            return $this->failValidationErrors([
                'campos' => 'Informe pelo menos um campo para atualização.'
            ]);
        }

        if ((int) $dados['versao'] !== (int) $proposta['versao']) {
            return $this->fail(
                'Conflito de versão.',
                409
            );
        }

        if (isset($dados['cliente_id'])) {
            $cliente = $this->clienteModel->find($dados['cliente_id']);

            if (!$cliente) {
                return $this->failValidationErrors([
                    'cliente_id' => 'Cliente não encontrado.'
                ]);
            }
        }

        if (array_key_exists('status', $dados)) {
            return $this->failValidationErrors([
                'status' => 'O status deve ser alterado pelos endpoints específicos de transição.'
            ]);
        }

        $dados['versao'] = $proposta['versao'] + 1;

        $db = db_connect();
        $db->transStart();

        $this->propostaModel->update($id, $dados);

        $auditoria = [
            'proposta_id' => $id,
            'actor'       => 'system',
            'evento'      => 'UPDATED_FIELDS',
            'payload'     => json_encode($dados),
            'created_at'  => date('Y-m-d H:i:s')
        ];

        $this->auditoriaModel->insert($auditoria);

        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->failServerError(
                'Não foi possível atualizar a proposta.'
            );
        }

        return $this->respondUpdated([
            'id'     => $id,
            'versao' => $dados['versao']
        ]);
    }

    #[OA\Get(
        path: '/api/v1/propostas/{id}/auditoria',
        summary: 'Consultar auditoria da proposta',
        tags: ['Propostas'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Histórico de auditoria da proposta'
            ),
            new OA\Response(
                response: 404,
                description: 'Proposta não encontrada'
            )
        ]
    )]
    public function auditoria($id = null)
    {
        $proposta = $this->propostaModel->find($id);

        if (!$proposta) {
            return $this->failNotFound('Proposta não encontrada.');
        }

        $auditorias = $this->auditoriaModel
            ->where('proposta_id', $id)
            ->orderBy('created_at', 'ASC')
            ->findAll();

        return $this->respond($auditorias);
    }

    #[OA\Post(
        path: '/api/v1/propostas/{id}/submit',
        summary: 'Submeter proposta',
        tags: ['Propostas'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            ),
            new OA\Parameter(
                name: 'Idempotency-Key',
                in: 'header',
                required: true,
                description: 'Chave única para garantir idempotência do submit',
                schema: new OA\Schema(
                    type: 'string',
                    example: 'propflow-submit-001'
                )
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Proposta submetida com sucesso'
            ),
            new OA\Response(
                response: 404,
                description: 'Proposta não encontrada'
            ),
            new OA\Response(
                response: 409,
                description: 'Transição inválida ou Idempotency-Key em conflito'
            )
        ]
    )]
    public function submit($id = null)
    {
        $idempotencyKey = $this->request->getHeaderLine('Idempotency-Key');

        if (empty($idempotencyKey)) {
            return $this->failValidationErrors([
                'Idempotency-Key' => 'O header Idempotency-Key é obrigatório.'
            ]);
        }

        /*
     * Como o submit não possui body, identificamos a requisição
     * pela proposta que está sendo submetida.
     */
        $requestHash = hash(
            'sha256',
            json_encode([
                'proposta_id' => $id
            ])
        );

        $idempotencia = $this->idempotencyModel
            ->where('idempotency_key', $idempotencyKey)
            ->where('operacao', 'SUBMIT_PROPOSAL')
            ->first();

        if ($idempotencia) {

            if ($idempotencia['request_hash'] !== $requestHash) {
                return $this->fail(
                    'Idempotency-Key já utilizada com dados diferentes.',
                    409
                );
            }

            return $this->respond(
                json_decode($idempotencia['response_payload'], true),
                (int) $idempotencia['status_code']
            );
        }

        $proposta = $this->propostaModel->find($id);

        if (!$proposta) {
            return $this->failNotFound(
                'Proposta não encontrada.'
            );
        }

        if ($proposta['status'] !== 'DRAFT') {
            return $this->fail(
                'A proposta só pode ser submetida quando estiver em DRAFT.',
                409
            );
        }

        $novaVersao = $proposta['versao'] + 1;

        $resposta = [
            'id'     => $id,
            'status' => 'SUBMITTED',
            'versao' => $novaVersao
        ];

        $db = db_connect();
        $db->transStart();

        $this->propostaModel->update($id, [
            'status' => 'SUBMITTED',
            'versao' => $novaVersao
        ]);

        $auditoria = [
            'proposta_id' => $id,
            'actor'       => 'system',
            'evento'      => 'STATUS_CHANGED',
            'payload'     => json_encode([
                'from'   => 'DRAFT',
                'to'     => 'SUBMITTED',
                'versao' => $novaVersao
            ]),
            'created_at' => date('Y-m-d H:i:s')
        ];

        $this->auditoriaModel->insert($auditoria);

        $this->idempotencyModel->insert([
            'idempotency_key'  => $idempotencyKey,
            'operacao'         => 'SUBMIT_PROPOSAL',
            'request_hash'     => $requestHash,
            'resource_id'      => $id,
            'response_payload' => json_encode($resposta),
            'status_code'      => 200,
            'created_at'       => date('Y-m-d H:i:s')
        ]);

        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->failServerError(
                'Não foi possível submeter a proposta.'
            );
        }

        return $this->respond($resposta);
    }

    #[OA\Post(
        path: '/api/v1/propostas/{id}/approve',
        summary: 'Aprovar proposta',
        tags: ['Propostas'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Proposta aprovada com sucesso'
            ),
            new OA\Response(
                response: 404,
                description: 'Proposta não encontrada'
            ),
            new OA\Response(
                response: 409,
                description: 'A proposta não está em SUBMITTED'
            )
        ]
    )]
    public function approve($id = null)
    {
        $proposta = $this->propostaModel->find($id);

        if (!$proposta) {
            return $this->failNotFound('Proposta não encontrada.');
        }

        if ($proposta['status'] !== 'SUBMITTED') {
            return $this->fail(
                'A proposta só pode ser aprovada quando estiver em SUBMITTED.',
                409
            );
        }

        $novaVersao = $proposta['versao'] + 1;

        $db = db_connect();
        $db->transStart();

        $this->propostaModel->update($id, [
            'status' => 'APPROVED',
            'versao' => $novaVersao
        ]);

        $auditoria = [
            'proposta_id' => $id,
            'actor'       => 'system',
            'evento'      => 'STATUS_CHANGED',
            'payload'     => json_encode([
                'from'   => 'SUBMITTED',
                'to'     => 'APPROVED',
                'versao' => $novaVersao
            ]),
            'created_at' => date('Y-m-d H:i:s')
        ];

        $this->auditoriaModel->insert($auditoria);

        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->failServerError(
                'Não foi possível aprovar a proposta.'
            );
        }

        return $this->respond([
            'id'     => $id,
            'status' => 'APPROVED',
            'versao' => $novaVersao
        ]);
    }

    #[OA\Post(
        path: '/api/v1/propostas/{id}/reject',
        summary: 'Rejeitar proposta',
        tags: ['Propostas'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Proposta rejeitada com sucesso'
            ),
            new OA\Response(
                response: 404,
                description: 'Proposta não encontrada'
            ),
            new OA\Response(
                response: 409,
                description: 'A proposta não está em SUBMITTED'
            )
        ]
    )]
    public function reject($id = null)
    {
        $proposta = $this->propostaModel->find($id);

        if (!$proposta) {
            return $this->failNotFound('Proposta não encontrada.');
        }

        if ($proposta['status'] !== 'SUBMITTED') {
            return $this->fail(
                'A proposta só pode ser rejeitada quando estiver em SUBMITTED.',
                409
            );
        }

        $novaVersao = $proposta['versao'] + 1;

        $db = db_connect();
        $db->transStart();

        $this->propostaModel->update($id, [
            'status' => 'REJECTED',
            'versao' => $novaVersao
        ]);

        $auditoria = [
            'proposta_id' => $id,
            'actor'       => 'system',
            'evento'      => 'STATUS_CHANGED',
            'payload'     => json_encode([
                'from'   => 'SUBMITTED',
                'to'     => 'REJECTED',
                'versao' => $novaVersao
            ]),
            'created_at' => date('Y-m-d H:i:s')
        ];

        $this->auditoriaModel->insert($auditoria);

        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->failServerError(
                'Não foi possível rejeitar a proposta.'
            );
        }

        return $this->respond([
            'id'     => $id,
            'status' => 'REJECTED',
            'versao' => $novaVersao
        ]);
    }

    #[OA\Post(
        path: '/api/v1/propostas/{id}/cancel',
        summary: 'Cancelar proposta',
        tags: ['Propostas'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Proposta cancelada com sucesso'
            ),
            new OA\Response(
                response: 404,
                description: 'Proposta não encontrada'
            ),
            new OA\Response(
                response: 409,
                description: 'A proposta não pode ser cancelada no status atual'
            )
        ]
    )]
    public function cancel($id = null)
    {
        $proposta = $this->propostaModel->find($id);

        if (!$proposta) {
            return $this->failNotFound('Proposta não encontrada.');
        }

        $statusPermitidos = ['DRAFT', 'SUBMITTED'];

        if (!in_array($proposta['status'], $statusPermitidos)) {
            return $this->fail(
                'A proposta não pode ser cancelada no status atual.',
                409
            );
        }

        $statusAnterior = $proposta['status'];
        $novaVersao = $proposta['versao'] + 1;

        $db = db_connect();
        $db->transStart();

        $this->propostaModel->update($id, [
            'status' => 'CANCELED',
            'versao' => $novaVersao
        ]);

        $auditoria = [
            'proposta_id' => $id,
            'actor'       => 'system',
            'evento'      => 'STATUS_CHANGED',
            'payload'     => json_encode([
                'from'   => $statusAnterior,
                'to'     => 'CANCELED',
                'versao' => $novaVersao
            ]),
            'created_at' => date('Y-m-d H:i:s')
        ];

        $this->auditoriaModel->insert($auditoria);

        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->failServerError(
                'Não foi possível cancelar a proposta.'
            );
        }

        return $this->respond([
            'id'     => $id,
            'status' => 'CANCELED',
            'versao' => $novaVersao
        ]);
    }

    #[OA\Delete(
        path: '/api/v1/propostas/{id}',
        summary: 'Excluir proposta logicamente',
        tags: ['Propostas'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Proposta excluída logicamente com sucesso'
            ),
            new OA\Response(
                response: 404,
                description: 'Proposta não encontrada'
            ),
            new OA\Response(
                response: 500,
                description: 'Erro ao excluir a proposta'
            )
        ]
    )]
    public function delete($id = null)
    {
        $proposta = $this->propostaModel->find($id);

        if (!$proposta) {
            return $this->failNotFound(
                'Proposta não encontrada.'
            );
        }

        $db = db_connect();
        $db->transStart();

        $this->propostaModel->delete($id);

        $auditoria = [
            'proposta_id' => $id,
            'actor'       => 'system',
            'evento'      => 'DELETED_LOGICAL',
            'payload'     => json_encode([
                'status' => $proposta['status'],
                'versao' => $proposta['versao']
            ]),
            'created_at' => date('Y-m-d H:i:s')
        ];

        $this->auditoriaModel->insert($auditoria);

        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->failServerError(
                'Não foi possível excluir a proposta.'
            );
        }

        return $this->respondDeleted([
            'id'      => $id,
            'message' => 'Proposta excluída com sucesso.'
        ]);
    }
}
