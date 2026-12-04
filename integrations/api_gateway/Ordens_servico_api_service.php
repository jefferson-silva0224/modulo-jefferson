
<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Serviço de consulta das Ordens de Serviço.
 * Utilizado pelo API Gateway do Dashboard ClimaTec.
 *
 * Operação exclusivamente de leitura.
 * A autorização é realizada pelo API Gateway através da capability
 * ordens_servico:ordens:list.
 */
class Ordens_servico_api_service
{
    /**
     * Lista as Ordens de Serviço cadastradas.
     */
    public function listar()
    {
        $CI = &get_instance();

        $tabela = db_prefix() . 'ordens_servico';

        if (!$CI->db->table_exists($tabela)) {
            return [];
        }

        $CI->db->select([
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
        ]);

        $CI->db->from($tabela);
        $CI->db->order_by('id', 'DESC');

        $ordens = $CI->db->get()->result_array();

        $resultado = [];

        foreach ($ordens as $ordem) {
            $resultado[] = [
                'id' => (int) $ordem['id'],
                'empresa_id' => (int) ($ordem['empresa_id'] ?? 0),
                'tecnico_id' => (int) ($ordem['tecnico_id'] ?? 0),
                'empresa' => (string) ($ordem['empresa'] ?? ''),
                'tecnico' => (string) ($ordem['tecnico'] ?? ''),
                'data_prevista' => $ordem['data_prevista'] ?? null,
                'data_realizada' => $ordem['data_realizada'] ?? null,
                'datas_inspecao' => $ordem['datas_inspecao'] ?? null,
                'pecas_troca' => $ordem['pecas_troca'] ?? null,
                'itens_indisponiveis' => $ordem['itens_indisponiveis'] ?? null,
                'status' => (string) ($ordem['status'] ?? 'Aberto'),
                'observacao' => (string) ($ordem['observacao'] ?? ''),
                'datecreated' => $ordem['datecreated'] ?? null,
            ];
        }

        return $resultado;
    }
}
