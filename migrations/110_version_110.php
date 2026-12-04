<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Estrutura inicial e atualização compatível do módulo Ordens de Serviço.
 * A migração é idempotente: pode ser executada sem recriar ou apagar dados.
 */
class Migration_Version_110 extends App_module_migration
{
    public function up()
    {
        $CI = &get_instance();
        $table = db_prefix() . 'ordens_servico';

        if (!$CI->db->table_exists($table)) {
            $CI->db->query("CREATE TABLE `{$table}` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `empresa_id` INT(11) NULL,
                `tecnico_id` INT(11) NULL,
                `empresa` VARCHAR(191) NOT NULL,
                `tecnico` VARCHAR(191) NOT NULL,
                `data_prevista` DATE NULL,
                `data_realizada` DATE NULL,
                `datas_inspecao` TEXT NULL,
                `pecas_troca` LONGTEXT NULL,
                `itens_indisponiveis` LONGTEXT NULL,
                `status` VARCHAR(50) NOT NULL DEFAULT 'Pendente',
                `observacao` TEXT NULL,
                `valor` DECIMAL(10,2) NULL,
                `datecreated` DATETIME NOT NULL,
                PRIMARY KEY (`id`),
                KEY `empresa_id` (`empresa_id`),
                KEY `tecnico_id` (`tecnico_id`),
                KEY `status` (`status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
            return;
        }

        // Adiciona somente campos ausentes, preservando integralmente os registros existentes.
        $columns = [
            'empresa_id'         => 'INT(11) NULL',
            'tecnico_id'         => 'INT(11) NULL',
            'empresa'            => 'VARCHAR(191) NOT NULL DEFAULT \'\'',
            'tecnico'            => 'VARCHAR(191) NOT NULL DEFAULT \'\'',
            'data_prevista'      => 'DATE NULL',
            'data_realizada'     => 'DATE NULL',
            'datas_inspecao'     => 'TEXT NULL',
            'pecas_troca'        => 'LONGTEXT NULL',
            'itens_indisponiveis'=> 'LONGTEXT NULL',
            'status'             => "VARCHAR(50) NOT NULL DEFAULT 'Pendente'",
            'observacao'         => 'TEXT NULL',
            'valor'              => 'DECIMAL(10,2) NULL',
            'datecreated'        => 'DATETIME NULL',
        ];

        foreach ($columns as $column => $definition) {
            if (!$CI->db->field_exists($column, $table)) {
                $CI->db->query("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}");
            }
        }

        // Índices são criados apenas quando ainda não existem.
        $indexes = ['empresa_id' => 'empresa_id', 'tecnico_id' => 'tecnico_id', 'status' => 'status'];
        foreach ($indexes as $index => $column) {
            $exists = $CI->db->query("SHOW INDEX FROM `{$table}` WHERE Key_name = ?", [$index])->num_rows() > 0;
            if (!$exists && $CI->db->field_exists($column, $table)) {
                $CI->db->query("ALTER TABLE `{$table}` ADD INDEX `{$index}` (`{$column}`)");
            }
        }
    }
}
