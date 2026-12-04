
<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Serviço de consulta dos cadastros do Perfex CRM.
 * Utilizado pelo Dashboard ClimaTec através do API Gateway.
 *
 * Operações exclusivamente de leitura.
 */
class Ordens_servico_cadastros_api_service
{
    /**
     * Lista os clientes cadastrados.
     */
    public function listar_clientes()
    {
        $CI = &get_instance();

        $tabela = db_prefix() . 'clients';

        $CI->db->select([
            'userid AS id',
            'company',
            'phonenumber',
            'city',
            'state',
            'active',
            'datecreated',
        ]);

        $CI->db->from($tabela);
        $CI->db->order_by('company', 'ASC');

        $clientes = $CI->db->get()->result_array();

        foreach ($clientes as &$cliente) {
            $cliente['id'] = (int) $cliente['id'];
            $cliente['active'] = (int) $cliente['active'];
            $cliente['company'] = (string) ($cliente['company'] ?? '');
            $cliente['phonenumber'] = (string) ($cliente['phonenumber'] ?? '');
            $cliente['city'] = (string) ($cliente['city'] ?? '');
            $cliente['state'] = (string) ($cliente['state'] ?? '');
        }

        return $clientes;
    }

    /**
     * Lista os colaboradores e suas respectivas funções.
     */
    public function listar_colaboradores()
    {
        $CI = &get_instance();

        $CI->db->select([
            's.staffid AS id',
            's.firstname',
            's.lastname',
            's.email',
            's.phonenumber',
            's.active',
            's.role AS funcao_id',
            'r.name AS funcao',
        ]);

        $CI->db->from(db_prefix() . 'staff s');

        $CI->db->join(
            db_prefix() . 'roles r',
            'r.roleid = s.role',
            'left'
        );

        $CI->db->where('s.is_not_staff', 0);
        $CI->db->order_by('s.firstname', 'ASC');

        $colaboradores = $CI->db->get()->result_array();

        foreach ($colaboradores as &$colaborador) {
            $colaborador['id'] = (int) $colaborador['id'];
            $colaborador['active'] = (int) $colaborador['active'];
            $colaborador['funcao_id'] = (int) ($colaborador['funcao_id'] ?? 0);
            $colaborador['firstname'] = (string) ($colaborador['firstname'] ?? '');
            $colaborador['lastname'] = (string) ($colaborador['lastname'] ?? '');
            $colaborador['email'] = (string) ($colaborador['email'] ?? '');
            $colaborador['phonenumber'] = (string) ($colaborador['phonenumber'] ?? '');
            $colaborador['funcao'] = (string) ($colaborador['funcao'] ?? '');
        }

        return $colaboradores;
    }

    /**
     * Lista as funções cadastradas no Perfex.
     */
    public function listar_funcoes()
    {
        $CI = &get_instance();

        $CI->db->select([
            'roleid AS id',
            'name',
        ]);

        $CI->db->from(db_prefix() . 'roles');
        $CI->db->order_by('name', 'ASC');

        $funcoes = $CI->db->get()->result_array();

        foreach ($funcoes as &$funcao) {
            $funcao['id'] = (int) $funcao['id'];
            $funcao['name'] = (string) ($funcao['name'] ?? '');
        }

        return $funcoes;
    }
}
