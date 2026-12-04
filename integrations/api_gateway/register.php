
<?php

defined('BASEPATH') or exit('No direct script access allowed');

hooks()->add_action('api_register_resources', function ($registry) {

    /*
     * ORDENS DE SERVIÇO
     * Rota existente — preservada.
     */
    $registry->add([
        'module' => 'ordens_servico',
        'resource' => 'ordens',
        'mode' => 'declarative',
        'operations' => ['list'],
        'capabilities' => [
            'list' => 'ordens_servico:ordens:list',
        ],
        'scope' => 'none',
        'service' => 'Ordens_servico_api_service',
        'service_file' => 'integrations/api_gateway/Ordens_servico_api_service.php',
        'service_map' => [
            'list' => [
                'method' => 'listar',
                'args' => 'none',
            ],
        ],
        'fields' => [
            'id',
            'empresa_id',
            'tecnico_id',
            'empresa',
            'tecnico',
            'data_prevista',
            'data_realizada',
            'datas_inspecao',
            'pecas_troca',
            'itens_indisponiveis',
            'status',
            'observacao',
            'datecreated',
            'valor',
        ],
        'sort' => [
            'id',
            'empresa',
            'tecnico',
            'data_prevista',
            'data_realizada',
            'status',
            'datecreated',
        ],
        'default_sort' => 'id',
        'default_direction' => 'desc',
    ]);

    /*
     * SERVIÇO DOS CADASTROS DO PERFEX
     */
    $servicoCadastros = [
        'service' => 'Ordens_servico_cadastros_api_service',
        'service_file' => 'integrations/api_gateway/Ordens_servico_cadastros_api_service.php',
    ];

    /*
     * CLIENTES
     */
    $registry->add(array_merge($servicoCadastros, [
        'module' => 'ordens_servico',
        'resource' => 'clientes',
        'mode' => 'declarative',
        'operations' => ['list'],
        'capabilities' => [
            'list' => 'ordens_servico:clientes:list',
        ],
        'scope' => 'none',
        'service_map' => [
            'list' => [
                'method' => 'listar_clientes',
                'args' => 'none',
            ],
        ],
        'fields' => [
            'id',
            'company',
            'phonenumber',
            'city',
            'state',
            'active',
            'datecreated',
        ],
        'sort' => [
            'id',
            'company',
            'city',
            'state',
            'active',
            'datecreated',
        ],
        'default_sort' => 'id',
        'default_direction' => 'asc',
    ]));

    /*
     * COLABORADORES
     */
    $registry->add(array_merge($servicoCadastros, [
        'module' => 'ordens_servico',
        'resource' => 'colaboradores',
        'mode' => 'declarative',
        'operations' => ['list'],
        'capabilities' => [
            'list' => 'ordens_servico:colaboradores:list',
        ],
        'scope' => 'none',
        'service_map' => [
            'list' => [
                'method' => 'listar_colaboradores',
                'args' => 'none',
            ],
        ],
        'fields' => [
            'id',
            'firstname',
            'lastname',
            'email',
            'phonenumber',
            'active',
            'funcao_id',
            'funcao',
        ],
        'sort' => [
            'id',
            'firstname',
            'lastname',
            'active',
            'funcao',
        ],
        'default_sort' => 'id',
        'default_direction' => 'asc',
    ]));

    /*
     * FUNÇÕES
     */
    $registry->add(array_merge($servicoCadastros, [
        'module' => 'ordens_servico',
        'resource' => 'funcoes',
        'mode' => 'declarative',
        'operations' => ['list'],
        'capabilities' => [
            'list' => 'ordens_servico:funcoes:list',
        ],
        'scope' => 'none',
        'service_map' => [
            'list' => [
                'method' => 'listar_funcoes',
                'args' => 'none',
            ],
        ],
        'fields' => [
            'id',
            'name',
        ],
        'sort' => [
            'id',
            'name',
        ],
        'default_sort' => 'id',
        'default_direction' => 'asc',
    ]));

});
