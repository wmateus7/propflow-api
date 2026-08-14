<?php

namespace App\Controllers\Api\V1;

use App\Models\ClienteModel;
use CodeIgniter\RESTful\ResourceController;
use OpenApi\Attributes as OA;


class ClienteController extends ResourceController
{
    protected $format = 'json';
    private ClienteModel $clienteModel;


    public function __construct()
    {
        $this->clienteModel = new ClienteModel();
        helper('document');
    }

    #[OA\Get(
        path: '/api/v1/clientes',
        summary: 'Listar clientes',
        tags: ['Clientes'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Lista de clientes retornada com sucesso'
            )
        ]
    )]
    public function index()
    {
        $result = $this->clienteModel->findAll();

        return $this->respond($result);
    }

    #[OA\Get(
        path: '/api/v1/clientes/{id}',
        summary: 'Buscar cliente por ID',
        tags: ['Clientes'],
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
                description: 'Cliente encontrado'
            ),
            new OA\Response(
                response: 404,
                description: 'Cliente não encontrado'
            )
        ]
    )]
    public function show($id = null)
    {
        $cliente = $this->clienteModel->find($id);

        if ($cliente) {
            return $this->respond($cliente);
        }

        return $this->failNotFound("Cliente não encontrado.");
    }

    #[OA\Post(
        path: '/api/v1/clientes',
        summary: 'Cadastrar cliente',
        tags: ['Clientes'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['nome', 'email', 'documento'],
                properties: [
                    new OA\Property(
                        property: 'nome',
                        type: 'string',
                        example: 'João da Silva'
                    ),
                    new OA\Property(
                        property: 'email',
                        type: 'string',
                        format: 'email',
                        example: 'joao@email.com'
                    ),
                    new OA\Property(
                        property: 'documento',
                        type: 'string',
                        description: 'CPF ou CNPJ',
                        example: '52998224725'
                    )
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: 'Cliente cadastrado com sucesso'
            ),
            new OA\Response(
                response: 400,
                description: 'Dados inválidos, CPF/CNPJ inválido ou cliente duplicado'
            )
        ]
    )]
    public function create()
    {
        $dados = $this->request->getJSON(true);
        $documento = $dados['documento'] ?? '';

        // Normaliza CPF/CNPJ para evitar armazenar
        // o mesmo documento em formatos diferentes.
        $dados['documento'] = preg_replace('/\D/', '', $documento);

        if (!validarCpfCnpj($dados['documento'])) {
            return $this->failValidationErrors([
                'documento' => 'CPF ou CNPJ inválido.'
            ]);
        }

        $emailExistente = $this->clienteModel->where('email', $dados['email'])->first();
        $documentoExistente = $this->clienteModel->where('documento', $dados['documento'])->first();

        if ($emailExistente) {
            return $this->failValidationErrors([
                'email' => 'E-mail já cadastrado.'
            ]);
        }
        if ($documentoExistente) {
            return $this->failValidationErrors([
                'documento' => 'Documento já cadastrado.'
            ]);
        }

        $clienteId = $this->clienteModel->insert($dados);

        // Mantenho o ID retornado pelo insert caso seja necessário
        // trabalhar com o registro recém-criado posteriormente.
        return $this->respondCreated([
            'id' => $clienteId
        ]);
    }
}
