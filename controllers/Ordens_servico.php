<?php

defined('BASEPATH') or exit('No direct script access allowed');


class Ordens_servico extends AdminController
{


    public function __construct()
    {
        parent::__construct();
        $tabela = db_prefix() . 'ordens_servico';
        foreach (['datas_inspecao' => 'TEXT NULL', 'pecas_troca' => 'LONGTEXT NULL', 'itens_indisponiveis' => 'LONGTEXT NULL'] as $campo => $tipo) {
            if ($this->db->table_exists($tabela) && !$this->db->field_exists($campo, $tabela)) {
                $this->db->query("ALTER TABLE `{$tabela}` ADD COLUMN `{$campo}` {$tipo}");
            }
        }
    }

    /** Lista peças cadastradas e o saldo calculado pelo livro de movimentos do estoque. */
    private function os_pecas_disponiveis()
    {
        $pecas = db_prefix() . 'estoque_climatec_pecas';
        $mov = db_prefix() . 'estoque_climatec_movimentos';
        if (!$this->db->table_exists($pecas) || !$this->db->table_exists($mov)
            || !$this->db->field_exists('produto_id', $mov)) {
            return [];
        }
        return $this->db->query("SELECT p.id,p.codigo,p.nome,p.unidade,
            COALESCE(SUM(CASE
                WHEN LOWER(m.tipo) IN ('entrada','entrada_compra','entrada_inicial','ajuste_entrada','devolucao','transferencia_entrada') THEN m.quantidade
                WHEN LOWER(m.tipo) IN ('saida','saida_os','consumo_os','retirada_uso_interno','ajuste_saida','transferencia_saida','perda') THEN -m.quantidade
                ELSE 0 END),0) AS saldo
            FROM `{$pecas}` p LEFT JOIN `{$mov}` m ON m.produto_id=p.id
            WHERE p.ativo=1 GROUP BY p.id, p.codigo, p.nome, p.unidade ORDER BY p.nome ASC")->result();
    }

    /**
 * Retorna somente peças aprovadas para a OS informada.
 */
private function os_pecas_aprovadas($osId)
{
    $solicitacoes = db_prefix() . 'estoque_climatec_solicitacoes';
    $itens = db_prefix() . 'estoque_climatec_solicitacao_itens';
    $pecas = db_prefix() . 'estoque_climatec_pecas';
    $mov = db_prefix() . 'estoque_climatec_movimentos';

    if ((int) $osId <= 0
        || !$this->db->table_exists($solicitacoes)
        || !$this->db->table_exists($itens)
        || !$this->db->table_exists($pecas)
        || !$this->db->table_exists($mov)) {
        return [];
    }

    $sql = "SELECT
                p.id,
                p.codigo,
                p.nome,
                p.unidade,
                SUM(i.quantidade) AS quantidade_aprovada,
                COALESCE(m.saldo, 0) AS saldo
            FROM `{$solicitacoes}` s
            INNER JOIN `{$itens}` i
                ON i.solicitacao_id = s.id
            INNER JOIN `{$pecas}` p
                ON p.id = i.peca_id
            LEFT JOIN (
                SELECT produto_id,
                    SUM(CASE
                        WHEN LOWER(tipo) IN ('entrada','entrada_compra','entrada_inicial','ajuste_entrada','devolucao','transferencia_entrada') THEN quantidade
                        WHEN LOWER(tipo) IN ('saida','saida_os','consumo_os','retirada_uso_interno','ajuste_saida','transferencia_saida','perda') THEN -quantidade
                        ELSE 0
                    END) AS saldo
                FROM `{$mov}`
                GROUP BY produto_id
            ) m ON m.produto_id = p.id
            WHERE s.ordem_servico_id = ?
              AND s.status = 'aceita'
              AND p.ativo = 1
            GROUP BY p.id, p.codigo, p.nome, p.unidade, m.saldo
            ORDER BY p.nome ASC";

    return $this->db->query($sql, [(int) $osId])->result();
}

/**
 * Impede utilizar peças não aprovadas ou quantidades acima da aprovação.
 */
private function os_validar_pecas_aprovadas($osId, $itens)
{
    if (empty($itens)) {
        return true;
    }

    $aprovadas = $this->os_pecas_aprovadas($osId);
    $permitidas = [];

    foreach ($aprovadas as $peca) {
        $permitidas[(int) $peca->id] =
            (float) $peca->quantidade_aprovada;
    }

    foreach ($itens as $item) {
        $id = (int) $item['peca_id'];
        $quantidade = (float) $item['quantidade'];

        if (!isset($permitidas[$id])
            || $quantidade > $permitidas[$id] + 0.0001) {
            return false;
        }
    }

    return true;
}

    private function os_normalizar_datas_inspecao($valores)
    {
        if (!is_array($valores)) { return []; }
        $resultado = [];
        foreach ($valores as $valor) {
            $valor = trim((string) $valor);
            if ($valor !== '' && preg_match('/^\\d{4}-\\d{2}-\\d{2}$/', $valor)) {
                $resultado[] = $valor;
            }
        }
        return array_values(array_unique($resultado));
    }

    private function os_tem_data_futura_inspecao($valores)
{
    if (!is_array($valores)) {
        return false;
    }

    $hoje = date('Y-m-d');

    foreach ($valores as $valor) {
        $valor = trim((string) $valor);

        if (
            preg_match('/^\d{4}-\d{2}-\d{2}$/', $valor)
            && $valor > $hoje
        ) {
            return true;
        }
    }

    return false;
}

    private function os_normalizar_pecas_troca($ids, $quantidades)
    {
        $resultado = [];
        if (!is_array($ids) || !is_array($quantidades)) { return $resultado; }
        $consolidadas = [];
        foreach ($ids as $i => $id) {
            $id = (int) $id;
            $q = isset($quantidades[$i]) ? (float) str_replace(',', '.', $quantidades[$i]) : 0;
            if ($id > 0 && $q > 0) {
                $consolidadas[$id] = ($consolidadas[$id] ?? 0) + $q;
            }
        }
        foreach ($consolidadas as $id => $q) {
            $resultado[] = ['peca_id' => (int) $id, 'quantidade' => round($q, 3)];
        }
        return $resultado;
    }

    /** Sincroniza a quantidade baixada por OS/peça, registrando apenas a diferença. */
    private function os_baixar_pecas_estoque($osId, $itens)
    {
        if (empty($itens)) { return true; }
        $mov = db_prefix() . 'estoque_climatec_movimentos';
        $pecas = db_prefix() . 'estoque_climatec_pecas';
        if (!$this->db->table_exists($mov) || !$this->db->table_exists($pecas)
            || !$this->db->field_exists('produto_id', $mov)
            || !$this->db->field_exists('origem', $mov)
            || !$this->db->field_exists('origem_id', $mov)) {
            return false;
        }

        $this->db->trans_begin();

        // Monta o conjunto completo: inclui também peças anteriormente baixadas
        // que foram removidas da lista atual da OS (quantidade desejada = zero).
        $desejadas = [];
        foreach ($itens as $item) {
            $produtoId = (int) $item['peca_id'];
            if ($produtoId > 0) {
                $desejadas[$produtoId] = round((float) $item['quantidade'], 3);
            }
        }
        $anteriores = $this->db->query(
            "SELECT DISTINCT produto_id FROM `{$mov}` WHERE origem='ordem_servico' AND origem_id=?",
            [(int) $osId]
        )->result_array();
        foreach ($anteriores as $anterior) {
            $produtoId = (int) $anterior['produto_id'];
            if (!array_key_exists($produtoId, $desejadas)) { $desejadas[$produtoId] = 0.0; }
        }

        foreach ($desejadas as $id => $desejada) {
            $id = (int) $id;
            $desejada = round((float) $desejada, 3);
            if ($id <= 0 || $desejada < 0) { $this->db->trans_rollback(); return false; }

            // Serializa baixas concorrentes para a mesma peça.
            $peca = $this->db->query(
                "SELECT * FROM `{$pecas}` WHERE id = ? AND ativo = 1 FOR UPDATE", [$id]
            )->row();
            if (!$peca) { $this->db->trans_rollback(); return false; }

            $saldoRow = $this->db->query("SELECT COALESCE(SUM(CASE
                WHEN LOWER(tipo) IN ('entrada','entrada_compra','entrada_inicial','ajuste_entrada','devolucao','transferencia_entrada') THEN quantidade
                WHEN LOWER(tipo) IN ('saida','saida_os','consumo_os','retirada_uso_interno','ajuste_saida','transferencia_saida','perda') THEN -quantidade ELSE 0 END),0) saldo
                FROM `{$mov}` WHERE produto_id=?", [$id])->row();
            $saldo = (float) ($saldoRow->saldo ?? 0);

            // Soma o efeito líquido já registrado para esta OS e peça.
            $anteriorRow = $this->db->query("SELECT COALESCE(SUM(CASE
                WHEN LOWER(tipo) IN ('saida','saida_os','consumo_os') THEN quantidade
                WHEN LOWER(tipo) IN ('entrada','devolucao') THEN -quantidade ELSE 0 END),0) baixado
                FROM `{$mov}` WHERE origem='ordem_servico' AND origem_id=? AND produto_id=?",
                [(int) $osId, $id])->row();
            $jaBaixado = max(0, (float) ($anteriorRow->baixado ?? 0));
            $diferenca = round($desejada - $jaBaixado, 3);
            if (abs($diferenca) < 0.0005) { continue; }

            $tipo = $diferenca > 0 ? 'saida_os' : 'entrada';
            $quantidade = abs($diferenca);
            if ($diferenca > 0 && $saldo < $quantidade) {
                $this->db->trans_rollback(); return false;
            }
            $saldoPosterior = round($saldo + ($diferenca > 0 ? -$quantidade : $quantidade), 3);
            $dados = [
                'produto_id' => $id, 'tipo' => $tipo, 'quantidade' => $quantidade,
                'saldo_anterior' => $saldo, 'saldo_posterior' => $saldoPosterior,
                'valor_unitario' => isset($peca->custo_medio) ? $peca->custo_medio : null,
                'origem' => 'ordem_servico', 'origem_id' => (int) $osId,
                'observacao' => ($diferenca > 0 ? 'Baixa' : 'Estorno parcial') . ' de peça na OS #' . (int) $osId,
                'registrado_por' => (int) get_staff_user_id(), 'datecreated' => date('Y-m-d H:i:s'),
            ];
            if (!$this->db->insert($mov, $dados)) { $this->db->trans_rollback(); return false; }
        }
        if ($this->db->trans_status() === false) { $this->db->trans_rollback(); return false; }
        $this->db->trans_commit();
        return true;
    }


    /*
    |--------------------------------------------------------------------------
    | VERIFICA SE O USUÁRIO É TÉCNICO
    |--------------------------------------------------------------------------
    */

    private function usuario_e_tecnico()
    {
        $staffid = get_staff_user_id();

        $staff = $this->db
            ->select('staffid')
            ->where('staffid', $staffid)
            ->get(db_prefix() . 'staff')
            ->row();

        if (!$staff) {
            return false;
        }

        $this->db->reset_query();

        $staff_role = $this->db
            ->select('r.name')
            ->from(db_prefix() . 'staff as s')
            ->join(
                db_prefix() . 'roles as r',
                'r.roleid = s.role',
                'left'
            )
            ->where('s.staffid', $staffid)
            ->get()
            ->row();

        $this->db->reset_query();

        if (!$staff_role) {
            return false;
        }

        return trim($staff_role->name) === 'Técnico';
    }


    /*
    |--------------------------------------------------------------------------
    | PEGA O NOME DO TÉCNICO LOGADO
    |--------------------------------------------------------------------------
    */

    private function nome_tecnico_logado()
    {
        $staffid = get_staff_user_id();

        $staff = $this->db
            ->select('firstname, lastname')
            ->where('staffid', $staffid)
            ->get(db_prefix() . 'staff')
            ->row();

        $this->db->reset_query();

        if (!$staff) {
            return '';
        }

        return trim(
            $staff->firstname . ' ' . $staff->lastname
        );
    }


    /*
    |--------------------------------------------------------------------------
    | VERIFICA SE O TÉCNICO PODE ACESSAR A OS
    |--------------------------------------------------------------------------
    */

    private function tecnico_pode_acessar_os($ordem)
    {
        if (!$this->usuario_e_tecnico()) {
            return true;
        }

        $staffid = (int) get_staff_user_id();
        $nome_tecnico = $this->nome_tecnico_logado();

        // Registros novos usam o ID; registros antigos continuam funcionando pelo nome.
        if (isset($ordem->tecnico_id) && !empty($ordem->tecnico_id)) {
            return (int) $ordem->tecnico_id === $staffid;
        }

        return !empty($ordem->tecnico)
            && trim($ordem->tecnico) === trim($nome_tecnico);
    }


    /*
    |--------------------------------------------------------------------------
    | LISTAGEM
    |--------------------------------------------------------------------------
    */

    public function index()
    {

        if (!staff_can('view', 'ordens_servico')) {
            access_denied('ordens_servico');
        }


        /*
        |--------------------------------------------------------------------------
        | CLIENTES
        |--------------------------------------------------------------------------
        */

        $clientes = $this->db
            ->select('userid, company')
            ->where('active', 1)
            ->order_by('company', 'ASC')
            ->get(db_prefix() . 'clients')
            ->result();

        $this->db->reset_query();


        /*
        |--------------------------------------------------------------------------
        | TÉCNICOS
        |--------------------------------------------------------------------------
        */

        $tecnicos = $this->db
            ->select(
                db_prefix() . 'staff.staffid,
                ' .
                db_prefix() . 'staff.firstname,
                ' .
                db_prefix() . 'staff.lastname'
            )
            ->from(db_prefix() . 'staff')
            ->join(
                db_prefix() . 'roles',
                db_prefix() . 'roles.roleid = ' .
                db_prefix() . 'staff.role',
                'left'
            )
            ->where(db_prefix() . 'staff.active', 1)
            ->where_in(
                db_prefix() . 'roles.name',
                [
                    'Técnico',
                    'Encarregado',
                    'Encarregado Técnico'
                ]
            )
            ->order_by(
                db_prefix() . 'staff.firstname',
                'ASC'
            )
            ->get()
            ->result();

        $this->db->reset_query();


        /*
        |--------------------------------------------------------------------------
        | FILTROS
        |--------------------------------------------------------------------------
        */

        
        $filtros = [
            'id_os' => $this->input->get('id_os'),
            'empresa' => $this->input->get('empresa'),
            'tecnico' => $this->input->get('tecnico'),
            'status' => $this->input->get('status'),
            'aviso' => $this->input->get('aviso'),
            'valor_min' => $this->input->get('valor_min'),
            'valor_max' => $this->input->get('valor_max'),
            'data_prevista_inicio' =>
                $this->input->get('data_prevista_inicio'),
            'data_prevista_fim' =>
                $this->input->get('data_prevista_fim'),
            'data_realizada_inicio' =>
                $this->input->get('data_realizada_inicio'),
            'data_realizada_fim' =>
                $this->input->get('data_realizada_fim'),
        ];


        /*
        |--------------------------------------------------------------------------
        | DEFINE SE O USUÁRIO É TÉCNICO
        |--------------------------------------------------------------------------
        */

        $usuario_e_tecnico = $this->usuario_e_tecnico();

        $nome_tecnico_logado = '';

        if ($usuario_e_tecnico) {
            $nome_tecnico_logado =
                $this->nome_tecnico_logado();
        }


        /*
        |--------------------------------------------------------------------------
        | IMPORTANTE:
        | LIMPA O QUERY BUILDER ANTES DA CONSULTA PRINCIPAL
        |--------------------------------------------------------------------------
        */

        $this->db->reset_query();


        /*
        |--------------------------------------------------------------------------
        | CONSULTA PRINCIPAL
        |--------------------------------------------------------------------------
        */

        $this->db
            ->select('*')
            ->from(db_prefix() . 'ordens_servico');


        /*
        |--------------------------------------------------------------------------
        | RESTRIÇÃO DO TÉCNICO
        |--------------------------------------------------------------------------
        */

        if ($usuario_e_tecnico) {
            $staffid_logado = (int) get_staff_user_id();

            $this->db->group_start();
            $this->db->where('tecnico_id', $staffid_logado);
            $this->db->or_group_start();
            $this->db->where('tecnico_id IS NULL', null, false);
            $this->db->where('tecnico', $nome_tecnico_logado);
            $this->db->group_end();
            $this->db->group_end();
        }


        
        /*
        |--------------------------------------------------------------------------
        | FILTRO ID DA ORDEM DE SERVIÇO
        |--------------------------------------------------------------------------
        */

        if (
            $filtros['id_os'] !== null
            && $filtros['id_os'] !== ''
        ) {
            $id_os_informado = trim((string) $filtros['id_os']);

            if (
                ctype_digit($id_os_informado)
                && (int) $id_os_informado > 0
            ) {
                $this->db->where(
                    'id',
                    (int) $id_os_informado
                );
            } else {
                // Entrada inválida: não retornar todas as ordens por engano.
                $this->db->where('id', 0);
            }
        }


        /*
        |--------------------------------------------------------------------------
        | FILTRO EMPRESA
        |--------------------------------------------------------------------------
        */

        if (!empty($filtros['empresa'])) {
            $empresa_nome_filtro = null;

            foreach ($clientes as $cliente_item) {
                if ((int) $cliente_item->userid === (int) $filtros['empresa']) {
                    $empresa_nome_filtro = $cliente_item->company;
                    break;
                }
            }

            $this->db->group_start();
            $this->db->where('empresa_id', (int) $filtros['empresa']);

            // Compatibilidade com ordens antigas que ainda não têm ID.
            if ($empresa_nome_filtro !== null) {
                $this->db->or_group_start();
                $this->db->where('empresa_id IS NULL', null, false);
                $this->db->where('empresa', $empresa_nome_filtro);
                $this->db->group_end();
            }
            $this->db->group_end();
        }


        /*
        |--------------------------------------------------------------------------
        | FILTRO TÉCNICO
        |--------------------------------------------------------------------------
        */

        if (!empty($filtros['tecnico']) && !$usuario_e_tecnico) {
            $tecnico_nome_filtro = null;

            foreach ($tecnicos as $tecnico_item) {
                if ((int) $tecnico_item->staffid === (int) $filtros['tecnico']) {
                    $tecnico_nome_filtro = trim($tecnico_item->firstname . ' ' . $tecnico_item->lastname);
                    break;
                }
            }

            $this->db->group_start();
            $this->db->where('tecnico_id', (int) $filtros['tecnico']);

            // Compatibilidade com ordens antigas que ainda não têm ID.
            if ($tecnico_nome_filtro !== null) {
                $this->db->or_group_start();
                $this->db->where('tecnico_id IS NULL', null, false);
                $this->db->where('tecnico', $tecnico_nome_filtro);
                $this->db->group_end();
            }
            $this->db->group_end();
        }


        /*
        |--------------------------------------------------------------------------
        | FILTRO STATUS
        |--------------------------------------------------------------------------
        */

        if (!empty($filtros['status'])) {

            $status_permitidos = [
                'Aberto',
                'Pendente',
                'Concluída',
                'Cancelado'
            ];

            if (
                in_array(
                    $filtros['status'],
                    $status_permitidos,
                    true
                )
            ) {
                // A migração preservou alguns status em minúsculas.
                $variantes_status = [
                    'Aberto' => ['Aberto', 'aberto'],
                    'Pendente' => ['Pendente', 'pendente'],
                    'Concluída' => ['Concluída', 'concluída', 'Concluida', 'concluida', 'Concluído', 'concluído', 'Concluido', 'concluido'],
                    'Cancelado' => ['Cancelado', 'cancelado'],
                ];

                $this->db->where_in(
                    'status',
                    $variantes_status[$filtros['status']]
                );
            }
        }


        /*
        |--------------------------------------------------------------------------
        | FILTRO VALOR MÍNIMO
        |--------------------------------------------------------------------------
        */

        if (
            $filtros['valor_min'] !== null
            &&
            $filtros['valor_min'] !== ''
        ) {

            $this->db->where(
                'valor >=',
                (float) $filtros['valor_min']
            );
        }


        /*
        |--------------------------------------------------------------------------
        | FILTRO VALOR MÁXIMO
        |--------------------------------------------------------------------------
        */

        if (
            $filtros['valor_max'] !== null
            &&
            $filtros['valor_max'] !== ''
        ) {

            $this->db->where(
                'valor <=',
                (float) $filtros['valor_max']
            );
        }


        /*
        |--------------------------------------------------------------------------
        | FILTRO DATA PREVISTA INICIAL
        |--------------------------------------------------------------------------
        */

        if (!empty($filtros['data_prevista_inicio'])) {

            $this->db->where(
                'data_prevista >=',
                $filtros['data_prevista_inicio']
            );
        }


        /*
        |--------------------------------------------------------------------------
        | FILTRO DATA PREVISTA FINAL
        |--------------------------------------------------------------------------
        */

        if (!empty($filtros['data_prevista_fim'])) {

            $this->db->where(
                'data_prevista <=',
                $filtros['data_prevista_fim']
            );
        }


        /*
        |--------------------------------------------------------------------------
        | FILTRO DATA REALIZADA INICIAL
        |--------------------------------------------------------------------------
        */

        if (!empty($filtros['data_realizada_inicio'])) {

            $this->db->where(
                'data_realizada >=',
                $filtros['data_realizada_inicio']
            );
        }


        /*
        |--------------------------------------------------------------------------
        | FILTRO DATA REALIZADA FINAL
        |--------------------------------------------------------------------------
        */

        if (!empty($filtros['data_realizada_fim'])) {

            $this->db->where(
                'data_realizada <=',
                $filtros['data_realizada_fim']
            );
        }


        /*
        |--------------------------------------------------------------------------
        | FILTRO AVISO
        |--------------------------------------------------------------------------
        */

        if (
            !empty($filtros['aviso'])
        ) {

            $hoje = date('Y-m-d');

            $limite_proximo = date(
                'Y-m-d',
                strtotime('+5 days')
            );


            if (
                $filtros['aviso'] === 'atrasada'
            ) {

                $this->db->where(
                    'data_prevista <',
                    $hoje
                );

                $this->db->where(
                    'data_realizada IS NULL',
                    null,
                    false
                );

                $this->db->where_not_in(
                    'status',
                    ['Concluída', 'concluída', 'Concluida', 'concluida', 'Concluído', 'concluído', 'Concluido', 'concluido', 'Cancelado', 'cancelado']
                );

            } elseif (
                $filtros['aviso'] === 'proxima'
            ) {

                $this->db->where(
                    'data_prevista >=',
                    $hoje
                );

                $this->db->where(
                    'data_prevista <=',
                    $limite_proximo
                );

                $this->db->where(
                    'data_realizada IS NULL',
                    null,
                    false
                );

                $this->db->where_not_in(
                    'status',
                    ['Concluída', 'concluída', 'Concluida', 'concluida', 'Concluído', 'concluído', 'Concluido', 'concluido', 'Cancelado', 'cancelado']
                );
            } elseif (
                $filtros['aviso'] === 'dentro_prazo'
            ) {
                // OS ativas com vencimento além da janela de alerta de 5 dias.
                $this->db->where(
                    'data_prevista >',
                    $limite_proximo
                );

                $this->db->where(
                    'data_realizada IS NULL',
                    null,
                    false
                );

                $this->db->where_not_in(
                    'status',
                    ['Concluída', 'concluída', 'Concluida', 'concluida', 'Concluído', 'concluído', 'Concluido', 'concluido', 'Cancelado', 'cancelado']
                );
            }
        }


        /*
        |--------------------------------------------------------------------------
        | ORDENAÇÃO
        |--------------------------------------------------------------------------
        */

       
$this->db->order_by(
    'data_prevista',
    'ASC'
);

// Quantidade de OS exibidas por página
$por_pagina = 10;

// Página solicitada
$pagina_atual = max(
    1,
    (int) $this->input->get('pagina')
);

// Guarda a consulta com todos os filtros aplicados
$sql_base = $this->db->get_compiled_select('', false);

// Conta quantas OS existem com os filtros atuais
$resultado_total = $this->db->query(
    "SELECT COUNT(*) AS total
     FROM ({$sql_base}) AS total_os"
)->row();

$total_ordens = (int) $resultado_total->total;

// Calcula o total de páginas
$total_paginas = max(
    1,
    (int) ceil($total_ordens / $por_pagina)
);

// Impede solicitar uma página inexistente
$pagina_atual = min(
    $pagina_atual,
    $total_paginas
);

// Calcula de onde a consulta deve começar
$offset = ($pagina_atual - 1) * $por_pagina;

// Busca somente as OS da página atual
$ordens = $this->db->query(
    $sql_base . " LIMIT {$offset}, {$por_pagina}"
)->result();

$this->db->reset_query();

        /*
        |--------------------------------------------------------------------------
        | INTEGRAÇÃO COM ESTOQUE CLIMATEC
        |--------------------------------------------------------------------------
        | O módulo de OS não cria nem altera tabelas do estoque. A consulta só é
        | executada quando as três tabelas do módulo Estoque ClimaTec existem.
        */
        $resumo_estoque = [];
        $tabela_solicitacoes = db_prefix() . 'estoque_climatec_solicitacoes';
        $tabela_itens = db_prefix() . 'estoque_climatec_solicitacao_itens';
        $tabela_produtos = db_prefix() . 'estoque_climatec_pecas';
        $estoque_ativo = (
            $this->db->table_exists($tabela_solicitacoes)
            && $this->db->table_exists($tabela_itens)
            && $this->db->table_exists($tabela_produtos)
        );
        
if ($estoque_ativo && !empty($ordens)) {

    // IDs das OS exibidas nesta página
    $ids_os_pagina = array_map(function ($ordem) {
        return (int) $ordem->id;
    }, $ordens);

    // Consulta somente solicitações dessas OS
    $ids_sql = implode(',', $ids_os_pagina);

    $resumos = $this->db->query(
        "SELECT s.ordem_servico_id AS os_id,
            COUNT(DISTINCT s.id) AS total_solicitacoes,
            COUNT(i.id) AS total_itens
         FROM `{$tabela_solicitacoes}` s
         LEFT JOIN `{$tabela_itens}` i ON i.solicitacao_id = s.id
         WHERE s.status IN ('aguardando_analise','aceita')
         AND s.ordem_servico_id IN ({$ids_sql})
         GROUP BY s.ordem_servico_id"
    )->result();

    foreach ($resumos as $resumo) {
        $resumo_estoque[(int) $resumo->os_id] = $resumo;
    }
}


        // Mapas de nomes atuais: alterações no cadastro aparecem também nas OS antigas.
        $nomes_empresas = [];
        foreach ($clientes as $cliente_item) {
            $nomes_empresas[(int) $cliente_item->userid] = $cliente_item->company;
        }

        $nomes_tecnicos = [];
        foreach ($tecnicos as $tecnico_item) {
            $nomes_tecnicos[(int) $tecnico_item->staffid] = trim(
                $tecnico_item->firstname . ' ' . $tecnico_item->lastname
            );
        }

        foreach ($ordens as $ordem_item) {
            $ordem_item->estoque_pendente = isset($resumo_estoque[(int) $ordem_item->id])
                ? $resumo_estoque[(int) $ordem_item->id]
                : null;
            if (!empty($ordem_item->itens_indisponiveis)) {
                $ordem_item->estoque_pendente = $ordem_item->estoque_pendente ?: (object) ['total_solicitacoes' => 0, 'total_itens' => 0];
            }

            $empresa_id_item = isset($ordem_item->empresa_id) ? (int) $ordem_item->empresa_id : 0;
            $tecnico_id_item = isset($ordem_item->tecnico_id) ? (int) $ordem_item->tecnico_id : 0;

            $ordem_item->empresa_exibicao = (
                $empresa_id_item && isset($nomes_empresas[$empresa_id_item])
            ) ? $nomes_empresas[$empresa_id_item] : $ordem_item->empresa;

            $ordem_item->tecnico_exibicao = (
                $tecnico_id_item && isset($nomes_tecnicos[$tecnico_id_item])
            ) ? $nomes_tecnicos[$tecnico_id_item] : $ordem_item->tecnico;
        }


        /*
        |--------------------------------------------------------------------------
        | DADOS DA VIEW
        |--------------------------------------------------------------------------
        */

       
$data = [
    'title' => 'Ordens de Serviço',
    'ordens' => $ordens,
    'clientes' => $clientes,
    'tecnicos' => $tecnicos,
    'filtros' => $filtros,
    'estoque_ativo' => $estoque_ativo,

    // Dados da paginação
    'pagina_atual' => $pagina_atual,
    'total_paginas' => $total_paginas,
    'total_ordens' => $total_ordens,
];
  

        $this->load->view(
            'ordens_servico/manage',
            $data
        );
    }


    /*
    |--------------------------------------------------------------------------
    | CRIAR
    |--------------------------------------------------------------------------
    */

    public function create()
    {

        if (!staff_can('create', 'ordens_servico')) {
            access_denied('ordens_servico');
        }


        /*
        |--------------------------------------------------------------------------
        | POST
        |--------------------------------------------------------------------------
        */

        if ($this->input->post()) {

            $post = $this->input->post();


            /*
            |--------------------------------------------------------------------------
            | EMPRESA
            |--------------------------------------------------------------------------
            */

            if (
                !isset($post['empresa'])
                ||
                empty($post['empresa'])
            ) {

                set_alert(
                    'danger',
                    'Selecione uma empresa.'
                );

                redirect(
                    admin_url(
                        'ordens_servico/create'
                    )
                );
            }


            $cliente = $this->db
                ->where(
                    'userid',
                    $post['empresa']
                )
                ->where(
                    'active',
                    1
                )
                ->get(
                    db_prefix() . 'clients'
                )
                ->row();

            $this->db->reset_query();


            if (!$cliente) {

                set_alert(
                    'danger',
                    'A empresa selecionada é inválida.'
                );

                redirect(
                    admin_url(
                        'ordens_servico/create'
                    )
                );
            }


            /*
            |--------------------------------------------------------------------------
            | TÉCNICO
            |--------------------------------------------------------------------------
            */

            $nome_tecnico = null;

            if (
                isset($post['tecnico'])
                &&
                !empty($post['tecnico'])
            ) {

                $tecnico = $this->db
                    ->select(
                        'firstname, lastname'
                    )
                    ->where(
                        'staffid',
                        $post['tecnico']
                    )
                    ->where(
                        'active',
                        1
                    )
                    ->get(
                        db_prefix() . 'staff'
                    )
                    ->row();

                $this->db->reset_query();


                if (!$tecnico) {

                    set_alert(
                        'danger',
                        'O técnico selecionado é inválido.'
                    );

                    redirect(
                        admin_url(
                            'ordens_servico/create'
                        )
                    );
                }


                $nome_tecnico = trim(
                    $tecnico->firstname .
                    ' ' .
                    $tecnico->lastname
                );
            }


            /*
            |--------------------------------------------------------------------------
            | DATA PREVISTA
            |--------------------------------------------------------------------------
            */

            $data_prevista = null;

            if (
                isset($post['data_prevista'])
                &&
                !empty($post['data_prevista'])
            ) {

                $data_prevista =
                    $post['data_prevista'];

                $hoje = date('Y-m-d');

                if (
                    $data_prevista < $hoje
                ) {

                    set_alert(
                        'danger',
                        'A data prevista não pode ser anterior à data de hoje.'
                    );

                    redirect(
                        admin_url(
                            'ordens_servico/create'
                        )
                    );
                }
            }


            /*
            |--------------------------------------------------------------------------
            | DATA REALIZADA
            |--------------------------------------------------------------------------
            */

            $data_realizada = null;

            if (
                isset($post['data_realizada'])
                &&
                !empty($post['data_realizada'])
            ) {

                $data_realizada =
                    $post['data_realizada'];

                $hoje = date('Y-m-d');

                if (
                    $data_realizada > $hoje
                ) {

                    set_alert(
                        'danger',
                        'A data realizada não pode ser futura.'
                    );

                    redirect(
                        admin_url(
                            'ordens_servico/create'
                        )
                    );
                }
            }


            $datas_inspecao_post = $this->input->post('data_inspecao');

            if ($this->os_tem_data_futura_inspecao($datas_inspecao_post)) {
                set_alert('danger', 'A data da inspeção não pode ser futura.');
                redirect(admin_url('ordens_servico/create'));
            }

            $datas_inspecao = $this->os_normalizar_datas_inspecao($datas_inspecao_post);
            $pecas_troca = $this->os_normalizar_pecas_troca($this->input->post('peca_troca_id'), $this->input->post('peca_troca_quantidade'));
            $itens_indisponiveis = trim((string) $this->input->post('pecas_indisponiveis', false));

            // A aprovação é vinculada ao ID da OS; uma OS nova ainda não possui
            // solicitação aprovada. As peças devem ser solicitadas após salvar.
            if (!empty($pecas_troca)) {
                set_alert('warning', 'Crie a Ordem de Serviço primeiro. Depois solicite as peças e aguarde a aprovação do estoque.');
                redirect(admin_url('ordens_servico/create'));
            }

            /*
            |--------------------------------------------------------------------------
            | STATUS AUTOMÁTICO
            |--------------------------------------------------------------------------
            */

            $status_solicitado = isset($post['status'])
    ? trim($post['status'])
    : '';

if ($status_solicitado === 'Cancelado') {

    $status = 'Cancelado';

} elseif (!empty($data_realizada)) {

    $status = 'Concluída';

} elseif (!empty($datas_inspecao) || !empty($pecas_troca) || $itens_indisponiveis !== '') {

    $status = 'Pendente';

} elseif (
    empty($nome_tecnico)
    ||
    empty($data_prevista)
) {

    $status = 'Aberto';

} else {

    $status = 'Pendente';
}


            /*
            |--------------------------------------------------------------------------
            | OBSERVAÇÃO
            |--------------------------------------------------------------------------
            */

            $observacao = null;

            if (
                isset($post['observacao'])
                &&
                trim($post['observacao']) !== ''
            ) {

                $observacao =
                    trim($post['observacao']);
            }


            /*
            |--------------------------------------------------------------------------
            | VALOR
            |--------------------------------------------------------------------------
            */

            $valor = null;

            if (
                staff_can(
                    'view_value',
                    'ordens_servico'
                )
                &&
                isset($post['valor'])
                &&
                $post['valor'] !== ''
            ) {

                $valor =
                    str_replace(
                        ',',
                        '.',
                        $post['valor']
                    );
            }


            /*
            |--------------------------------------------------------------------------
            | INSERÇÃO
            |--------------------------------------------------------------------------
            */

            $dados = [
                'empresa_id'     => (int) $cliente->userid,
                'tecnico_id'     => !empty($post['tecnico']) ? (int) $post['tecnico'] : null,
                'empresa'        => $cliente->company,
                'tecnico'        => $nome_tecnico,
                'data_prevista'  => $data_prevista,
                'data_realizada' => $data_realizada,
                'datas_inspecao' => !empty($datas_inspecao) ? json_encode($datas_inspecao) : null,
                'pecas_troca'    => !empty($pecas_troca) ? json_encode($pecas_troca) : null,
                'itens_indisponiveis' => $itens_indisponiveis !== '' ? $itens_indisponiveis : null,
                'status'         => $status,
                'observacao'     => $observacao,
                'valor'          => $valor,
                'datecreated'    => date('Y-m-d H:i:s'),
            ];


            $this->db->insert(
                db_prefix() . 'ordens_servico',
                $dados
            );


            $novaOsId = (int) $this->db->insert_id();
            if (!empty($data_realizada) && !empty($pecas_troca)
                && !$this->os_baixar_pecas_estoque($novaOsId, $pecas_troca)) {
                $this->db->where('id', $novaOsId)->update(db_prefix() . 'ordens_servico', [
                    'data_realizada' => null, 'status' => 'Pendente'
                ]);
                set_alert('warning', 'A OS foi criada como Pendente porque não foi possível baixar todas as peças. Confira o saldo do estoque antes de concluir.');
                redirect(admin_url('ordens_servico/edit/' . $novaOsId));
            }

            set_alert(
                'success',
                'Ordem de serviço criada com sucesso.'
            );

            redirect(
                admin_url(
                    'ordens_servico'
                )
            );
        }


        /*
        |--------------------------------------------------------------------------
        | DADOS DO FORMULÁRIO
        |--------------------------------------------------------------------------
        */

        $clientes = $this->db
            ->select('userid, company')
            ->where('active', 1)
            ->order_by('company', 'ASC')
            ->get(db_prefix() . 'clients')
            ->result();

        $this->db->reset_query();


        $tecnicos = $this->db
            ->select(
                db_prefix() . 'staff.staffid,
                ' .
                db_prefix() . 'staff.firstname,
                ' .
                db_prefix() . 'staff.lastname'
            )
            ->from(db_prefix() . 'staff')
            ->join(
                db_prefix() . 'roles',
                db_prefix() . 'roles.roleid = ' .
                db_prefix() . 'staff.role',
                'left'
            )
            ->where(
                db_prefix() . 'staff.active',
                1
            )
            ->where_in(
                db_prefix() . 'roles.name',
                [
                    'Técnico',
                    'Encarregado',
                    'Encarregado Técnico'
                ]
            )
            ->order_by(
                db_prefix() . 'staff.firstname',
                'ASC'
            )
            ->get()
            ->result();

        $this->db->reset_query();


        $data = [
            'title' => 'Nova Ordem de Serviço',
            'clientes' => $clientes,
            'tecnicos' => $tecnicos,
            'pecas_estoque' => [],
        ];


        $this->load->view(
            'ordens_servico/form',
            $data
        );
    }


    /*
    |--------------------------------------------------------------------------
    | EDITAR
    |--------------------------------------------------------------------------
    */

    public function edit($id)
    {

        $ordem = $this->db
            ->where(
                'id',
                $id
            )
            ->get(
                db_prefix() . 'ordens_servico'
            )
            ->row();

        $this->db->reset_query();


        if (!$ordem) {

            show_404();
        }


        /*
        |--------------------------------------------------------------------------
        | ORDEM CONCLUÍDA
        |--------------------------------------------------------------------------
        */

        if (
            in_array(
                mb_strtolower(trim((string) $ordem->status), 'UTF-8'),
                ['concluída', 'concluida', 'concluído', 'concluido'],
                true
            )
            &&
            !is_admin()
        ) {

            access_denied(
                'ordens_servico'
            );
        }


        /*
        |--------------------------------------------------------------------------
        | TÉCNICO SÓ ACESSA A PRÓPRIA OS
        |--------------------------------------------------------------------------
        */

        if (
            !$this->tecnico_pode_acessar_os(
                $ordem
            )
        ) {

            access_denied(
                'ordens_servico'
            );
        }


        if (!staff_can('edit', 'ordens_servico')) {

            access_denied(
                'ordens_servico'
            );
        }


        /*
        |--------------------------------------------------------------------------
        | POST
        |--------------------------------------------------------------------------
        */

        if ($this->input->post()) {

            $post = $this->input->post();


            /*
            |--------------------------------------------------------------------------
            | EMPRESA
            |--------------------------------------------------------------------------
            */

            $empresa_atual = $ordem->empresa;
            $empresa_id_atual = !empty($ordem->empresa_id) ? (int) $ordem->empresa_id : null;


            if (
                isset($post['empresa'])
                &&
                !empty($post['empresa'])
            ) {

                $cliente = $this->db
                    ->where(
                        'userid',
                        $post['empresa']
                    )
                    ->where(
                        'active',
                        1
                    )
                    ->get(
                        db_prefix() . 'clients'
                    )
                    ->row();

                $this->db->reset_query();


                if (!$cliente) {

                    set_alert(
                        'danger',
                        'A empresa selecionada é inválida.'
                    );

                    redirect(
                        admin_url(
                            'ordens_servico/edit/'
                            . $id
                        )
                    );
                }


                $empresa_atual = $cliente->company;
                $empresa_id_atual = (int) $cliente->userid;
            }


            /*
            |--------------------------------------------------------------------------
            | TÉCNICO ATUAL
            |--------------------------------------------------------------------------
            */

            $nome_tecnico_atual = $ordem->tecnico;
            $tecnico_id_atual = !empty($ordem->tecnico_id) ? (int) $ordem->tecnico_id : null;


            if (
                staff_can(
                    'manage_schedule',
                    'ordens_servico'
                )
                &&
                !$this->usuario_e_tecnico()
            ) {

                if (
                    isset($post['tecnico'])
                    &&
                    !empty($post['tecnico'])
                ) {

                    $tecnico = $this->db
                        ->select(
                            'firstname, lastname'
                        )
                        ->where(
                            'staffid',
                            $post['tecnico']
                        )
                        ->where(
                            'active',
                            1
                        )
                        ->get(
                            db_prefix() . 'staff'
                        )
                        ->row();

                    $this->db->reset_query();


                    if (!$tecnico) {

                        set_alert(
                            'danger',
                            'O técnico selecionado é inválido.'
                        );

                        redirect(
                            admin_url(
                                'ordens_servico/edit/'
                                . $id
                            )
                        );
                    }


                    $nome_tecnico_atual = trim(
                        $tecnico->firstname . ' ' . $tecnico->lastname
                    );
                    $tecnico_id_atual = (int) $post['tecnico'];

                } else {
                    $nome_tecnico_atual = null;
                    $tecnico_id_atual = null;
                }
            }


            /*
            |--------------------------------------------------------------------------
            | DATA PREVISTA
            |--------------------------------------------------------------------------
            */

            $data_prevista =
                $ordem->data_prevista;


            if (
                isset($post['data_prevista'])
            ) {

                $data_prevista =
                    !empty($post['data_prevista'])
                    ? $post['data_prevista']
                    : null;
            }


            if (!empty($data_prevista)) {

                $hoje = date('Y-m-d');

                if (
                    $data_prevista < $hoje
                    &&
                    !in_array(
                        mb_strtolower(trim((string) $ordem->status), 'UTF-8'),
                        ['concluída', 'concluida', 'concluído', 'concluido'],
                        true
                    )
                ) {

                    set_alert(
                        'danger',
                        'A data prevista não pode ser anterior à data de hoje.'
                    );

                    redirect(
                        admin_url(
                            'ordens_servico/edit/'
                            . $id
                        )
                    );
                }
            }


            /*
            |--------------------------------------------------------------------------
            | DATA REALIZADA
            |--------------------------------------------------------------------------
            */

            $data_realizada =
                $ordem->data_realizada;


            if (
                isset($post['data_realizada'])
            ) {

                $data_realizada =
                    !empty($post['data_realizada'])
                    ? $post['data_realizada']
                    : null;
            }


            if (!empty($data_realizada)) {

                $hoje = date('Y-m-d');

                if (
                    $data_realizada > $hoje
                ) {

                    set_alert(
                        'danger',
                        'A data realizada não pode ser futura.'
                    );

                    redirect(
                        admin_url(
                            'ordens_servico/edit/'
                            . $id
                        )
                    );
                }
            }


           $datas_inspecao_post = $this->input->post('data_inspecao');

if ($this->os_tem_data_futura_inspecao($datas_inspecao_post)) {
    set_alert('danger', 'A data da inspeção não pode ser futura.');
    redirect(admin_url('ordens_servico/edit/' . $id));
}

$datas_inspecao = $this->os_normalizar_datas_inspecao($datas_inspecao_post);

$pecas_troca = $this->os_normalizar_pecas_troca(
    $this->input->post('peca_troca_id'),
    $this->input->post('peca_troca_quantidade')
);

$itens_indisponiveis = trim(
    (string) $this->input->post('pecas_indisponiveis', false)
);

$osConcluidaBloqueada = !empty($ordem->data_realizada)
    || in_array(
        mb_strtolower(trim((string) $ordem->status), 'UTF-8'),
        ['concluída', 'concluida', 'concluído', 'concluido'],
        true
    );

if ($osConcluidaBloqueada) {

    if (empty($this->input->post('data_realizada'))) {
        $data_realizada = $ordem->data_realizada;
    }

    $datasInspecaoSalvas = json_decode(
        (string) ($ordem->datas_inspecao ?? ''),
        true
    );

    $pecasTrocaSalvas = json_decode(
        (string) ($ordem->pecas_troca ?? ''),
        true
    );

    if (empty($datas_inspecao) && is_array($datasInspecaoSalvas)) {
        $datas_inspecao = $datasInspecaoSalvas;
    }

    if (empty($pecas_troca) && is_array($pecasTrocaSalvas)) {
        $pecas_troca = $pecasTrocaSalvas;
    }

    if ($itens_indisponiveis === '') {
        $itens_indisponiveis = (string) ($ordem->itens_indisponiveis ?? '');
    }
}

if (
    !$osConcluidaBloqueada
    && !$this->os_validar_pecas_aprovadas($id, $pecas_troca)
) {
    set_alert(
        'danger',
        'Só é permitido utilizar peças aprovadas pelo estoque, respeitando a quantidade autorizada.'
    );

    redirect(admin_url('ordens_servico/edit/' . $id));
}

            /*
            |--------------------------------------------------------------------------
            | STATUS AUTOMÁTICO
            |--------------------------------------------------------------------------
            */

            $status_solicitado = isset($post['status'])
    ? trim($post['status'])
    : '';

if (
    $status_solicitado === 'Cancelado'
    ||
    (
        $status_solicitado === ''
        &&
        $ordem->status === 'Cancelado'
    )
) {

    $status = 'Cancelado';

} elseif (!empty($data_realizada)) {

    $status = 'Concluída';

} elseif (!empty($datas_inspecao) || !empty($pecas_troca) || $itens_indisponiveis !== '') {

    $status = 'Pendente';

} elseif (
    empty($nome_tecnico_atual)
    ||
    empty($data_prevista)
) {

    $status = 'Aberto';

} else {

    $status = 'Pendente';
}


            /*
            |--------------------------------------------------------------------------
            | OBSERVAÇÃO
            |--------------------------------------------------------------------------
            */

            $observacao =
                $ordem->observacao;


            if (
                staff_can(
                    'add_observation',
                    'ordens_servico'
                )
                &&
                isset($post['observacao'])
            ) {

                $observacao =
                    trim($post['observacao']);

                if ($observacao === '') {
                    $observacao = null;
                }
            }


            /*
            |--------------------------------------------------------------------------
            | VALOR
            |--------------------------------------------------------------------------
            */

            $valor =
                $ordem->valor;


            if (
                staff_can(
                    'view_value',
                    'ordens_servico'
                )
                &&
                isset($post['valor'])
            ) {

                if (
                    $post['valor'] === ''
                ) {

                    $valor = null;

                } else {

                    $valor =
                        str_replace(
                            ',',
                            '.',
                            $post['valor']
                        );
                }
            }


            /*
            |--------------------------------------------------------------------------
            | ATUALIZAÇÃO
            |--------------------------------------------------------------------------
            */

            $dados = [
                'empresa_id'     => $empresa_id_atual,
                'tecnico_id'     => $tecnico_id_atual,
                'empresa'        => $empresa_atual,
                'tecnico'        => $nome_tecnico_atual,
                'data_prevista'  => $data_prevista,
                'data_realizada' => $data_realizada,
                'datas_inspecao' => !empty($datas_inspecao) ? json_encode($datas_inspecao) : null,
                'pecas_troca'    => !empty($pecas_troca) ? json_encode($pecas_troca) : null,
                'itens_indisponiveis' => $itens_indisponiveis !== '' ? $itens_indisponiveis : null,
                'status'         => $status,
                'observacao'     => $observacao,
                'valor'          => $valor,
            ];


            $this->db
                ->where(
                    'id',
                    $id
                )
                ->update(
                    db_prefix() . 'ordens_servico',
                    $dados
                );

            if (!empty($data_realizada) && !empty($pecas_troca)
                && !$this->os_baixar_pecas_estoque((int) $id, $pecas_troca)) {
                $this->db->where('id', (int) $id)->update(db_prefix() . 'ordens_servico', [
                    'data_realizada' => null, 'status' => 'Pendente'
                ]);
                set_alert('warning', 'A OS permaneceu Pendente porque não foi possível baixar todas as peças. Verifique o saldo e tente novamente.');
                redirect(admin_url('ordens_servico/edit/' . $id));
            }

            if ($this->input->post('acao_pos_salvar') === 'solicitar_pecas') {

                set_alert(
                    'success',
                    'Ordem de serviço salva com sucesso. Agora você pode solicitar as peças.'
                );

                redirect(
                    admin_url('estoque_climatec/nova_solicitacao/' . (int) $id)
                );

            } else {

                set_alert(
                    'success',
                    'Ordem de serviço atualizada com sucesso.'
                );

                redirect(
                    admin_url('ordens_servico')
                );
            }
        }


        /*
        |--------------------------------------------------------------------------
        | DADOS DO FORMULÁRIO
        |--------------------------------------------------------------------------
        */

        $clientes = $this->db
            ->select('userid, company')
            ->where('active', 1)
            ->order_by('company', 'ASC')
            ->get(db_prefix() . 'clients')
            ->result();

        $this->db->reset_query();


        $tecnicos = $this->db
            ->select(
                db_prefix() . 'staff.staffid,
                ' .
                db_prefix() . 'staff.firstname,
                ' .
                db_prefix() . 'staff.lastname'
            )
            ->from(db_prefix() . 'staff')
            ->join(
                db_prefix() . 'roles',
                db_prefix() . 'roles.roleid = ' .
                db_prefix() . 'staff.role',
                'left'
            )
            ->where(
                db_prefix() . 'staff.active',
                1
            )
            ->where_in(
                db_prefix() . 'roles.name',
                [
                    'Técnico',
                    'Encarregado',
                    'Encarregado Técnico'
                ]
            )
            ->order_by(
                db_prefix() . 'staff.firstname',
                'ASC'
            )
            ->get()
            ->result();

        $this->db->reset_query();


        $data = [
            'title' => 'Editar Ordem de Serviço',
            'ordem' => $ordem,
            'clientes' => $clientes,
            'tecnicos' => $tecnicos,
            'pecas_estoque' => $this->os_pecas_aprovadas($id),
        ];


        $this->load->view(
            'ordens_servico/form',
            $data
        );
    }


    /*
    |--------------------------------------------------------------------------
    | EXCLUIR
    |--------------------------------------------------------------------------
    */

    public function delete($id)
    {

        if (
            !staff_can(
                'delete',
                'ordens_servico'
            )
        ) {

            access_denied(
                'ordens_servico'
            );
        }


        $ordem = $this->db
            ->where(
                'id',
                $id
            )
            ->get(
                db_prefix() . 'ordens_servico'
            )
            ->row();

        $this->db->reset_query();


        if (!$ordem) {

            show_404();
        }


        // Não excluir uma OS que já tenha solicitações ou movimentos vinculados:
        // isso preserva o histórico e a rastreabilidade do estoque.
        $tSolicitacoes = db_prefix() . 'estoque_climatec_solicitacoes';
        $tMovimentos = db_prefix() . 'estoque_climatec_movimentos';
        $temSolicitacoes = $this->db->table_exists($tSolicitacoes)
            && $this->db->where('ordem_servico_id', (int) $id)->count_all_results($tSolicitacoes) > 0;
        $this->db->reset_query();
        $temMovimentos = $this->db->table_exists($tMovimentos)
            && $this->db->where('origem', 'ordem_servico')->where('origem_id', (int) $id)->count_all_results($tMovimentos) > 0;
        $this->db->reset_query();
        if ($temSolicitacoes || $temMovimentos) {
            set_alert('warning', 'Esta OS possui solicitações ou movimentações vinculadas ao estoque e não pode ser excluída. Preserve o histórico.');
            redirect(admin_url('ordens_servico'));
        }

        /*
        |--------------------------------------------------------------------------
        | CONCLUÍDA: SOMENTE ADMIN
        |--------------------------------------------------------------------------
        */

        if (
            in_array(
                mb_strtolower(trim((string) $ordem->status), 'UTF-8'),
                ['concluída', 'concluida', 'concluído', 'concluido'],
                true
            )
            &&
            !is_admin()
        ) {

            access_denied(
                'ordens_servico'
            );
        }


        /*
        |--------------------------------------------------------------------------
        | TÉCNICO SÓ PODE EXCLUIR A PRÓPRIA OS
        |--------------------------------------------------------------------------
        */

        if (
            !$this->tecnico_pode_acessar_os(
                $ordem
            )
        ) {

            access_denied(
                'ordens_servico'
            );
        }


        $this->db
            ->where(
                'id',
                $id
            )
            ->delete(
                db_prefix() . 'ordens_servico'
            );


        set_alert(
            'success',
            'Ordem de serviço excluída com sucesso.'
        );


        redirect(
            admin_url(
                'ordens_servico'
            )
        );
    }
}