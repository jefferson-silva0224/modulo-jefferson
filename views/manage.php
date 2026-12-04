<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>

<?php init_head(); ?>

<div id="wrapper">

    <div class="content">

        <div class="row">

            <div class="col-md-12">

                <div class="panel_s">

                    <div class="panel-body">

                        <div class="clearfix">

                            <div class="pull-left">

                                <h4 class="no-margin">
                                    Ordens de Serviço
                                </h4>

                            </div>


                            <?php if (
                                staff_can(
                                    'create',
                                    'ordens_servico'
                                )
                            ): ?>

                                <div class="pull-right">

                                    <a
                                        href="<?php
                                            echo admin_url(
                                                'ordens_servico/create'
                                            );
                                        ?>"
                                        class="btn btn-primary"
                                    >
                                        <i class="fa fa-plus"></i>
                                        Nova Ordem de Serviço
                                    </a>

                                </div>

                            <?php endif; ?>

                        </div>

                        <hr>


                        <!-- ==========================================
                             FILTROS DE PESQUISA
                             ========================================== -->

                        <div
                            class="panel panel-default"
                            style="margin-bottom: 20px;"
                        >

                            <div class="panel-heading">

                                <strong>
                                    <i class="fa fa-filter"></i>
                                    Filtros de pesquisa
                                </strong>

                            </div>


                            <div class="panel-body">

                                <form
                                    method="get"
                                    action="<?php
                                        echo admin_url(
                                            'ordens_servico'
                                        );
                                    ?>"
                                >

                                    <div class="row">

                                        
                                        <!-- ID DA ORDEM DE SERVIÇO -->
                                        <div class="col-md-3">
                                            <div class="form-group">
                                                <label for="id_os">ID da OS</label>

                                                <input
                                                    type="number"
                                                    id="id_os"
                                                    name="id_os"
                                                    class="form-control"
                                                    min="1"
                                                    step="1"
                                                    placeholder="Ex.: 125"
                                                    value="<?php
                                                        echo html_escape($filtros['id_os'] ?? '');
                                                    ?>"
                                                >
                                            </div>
                                        </div>
                                        <!-- EMPRESA -->
                                        <div class="col-md-3">

                                            <div class="form-group">

                                                <label>
                                                    Empresa
                                                </label>

                                                <select
                                                    name="empresa"
                                                    class="form-control"
                                                >

                                                    <option value="">
                                                        Todas
                                                    </option>

                                                    <?php foreach (
                                                        $clientes as $cliente
                                                    ): ?>

                                                        <option
                                                            value="<?php
                                                                echo (int) $cliente->userid;
                                                            ?>"
                                                            <?php
                                                            echo (
                                                                isset(
                                                                    $filtros['empresa']
                                                                )
                                                                &&
                                                                $filtros['empresa']
                                                                == $cliente->userid
                                                            )
                                                                ? 'selected'
                                                                : '';
                                                            ?>
                                                        >
                                                            <?php
                                                            echo html_escape(
                                                                $cliente->company
                                                            );
                                                            ?>
                                                        </option>

                                                    <?php endforeach; ?>

                                                </select>

                                            </div>

                                        </div>


                                        <!-- TÉCNICO -->
                                        <div class="col-md-3">

                                            <div class="form-group">

                                                <label>
                                                    Técnico
                                                </label>

                                                <select
                                                    name="tecnico"
                                                    class="form-control"
                                                >

                                                    <option value="">
                                                        Todos
                                                    </option>

                                                    <?php foreach (
                                                        $tecnicos as $tecnico
                                                    ): ?>

                                                        <?php
                                                        $nome_tecnico =
                                                            trim(
                                                                $tecnico->firstname .
                                                                ' ' .
                                                                $tecnico->lastname
                                                            );
                                                        ?>

                                                        <option
                                                            value="<?php
                                                                echo (int) $tecnico->staffid;
                                                            ?>"
                                                            <?php
                                                            echo (
                                                                isset(
                                                                    $filtros['tecnico']
                                                                )
                                                                &&
                                                                $filtros['tecnico']
                                                                == $tecnico->staffid
                                                            )
                                                                ? 'selected'
                                                                : '';
                                                            ?>
                                                        >
                                                            <?php
                                                            echo html_escape(
                                                                $nome_tecnico
                                                            );
                                                            ?>
                                                        </option>

                                                    <?php endforeach; ?>

                                                </select>

                                            </div>

                                        </div>


                                        <!-- STATUS -->
                                        <div class="col-md-3">

                                            <div class="form-group">

                                                <label>
                                                    Status
                                                </label>

                                                <select
                                                    name="status"
                                                    class="form-control"
                                                >

                                                    <option value="">
                                                        Todos
                                                    </option>


                                                    <!-- ABERTO -->
                                                    <option
                                                        value="Aberto"
                                                        <?php
                                                        echo (
                                                            isset(
                                                                $filtros['status']
                                                            )
                                                            &&
                                                            $filtros['status']
                                                            === 'Aberto'
                                                        )
                                                            ? 'selected'
                                                            : '';
                                                        ?>
                                                    >
                                                        Aberto
                                                    </option>


                                                    <!-- PENDENTE -->
                                                    <option
                                                        value="Pendente"
                                                        <?php
                                                        echo (
                                                            isset(
                                                                $filtros['status']
                                                            )
                                                            &&
                                                            $filtros['status']
                                                            === 'Pendente'
                                                        )
                                                            ? 'selected'
                                                            : '';
                                                        ?>
                                                    >
                                                        Pendente
                                                    </option>


                                                    <!-- CONCLUÍDA -->
                                                    <option
                                                        value="Concluída"
                                                        <?php
                                                        echo (
                                                            isset(
                                                                $filtros['status']
                                                            )
                                                            &&
                                                            $filtros['status']
                                                            === 'Concluída'
                                                        )
                                                            ? 'selected'
                                                            : '';
                                                        ?>
                                                    >
                                                        Concluída
                                                    </option>

                                                    <!-- CANCELADO -->
                                                    <option
                                                        value="Cancelado"
                                                        <?php
                                                        echo (
                                                            isset($filtros['status'])
                                                            &&
                                                            $filtros['status'] === 'Cancelado'
                                                        )
                                                            ? 'selected'
                                                            : '';
                                                        ?>
                                                    >
                                                        Cancelado
                                                    </option>

                                                </select>

                                            </div>

                                        </div>


                                        <!-- AVISO -->
                                        <div class="col-md-3">

                                            <div class="form-group">

                                                <label>
                                                    Aviso
                                                </label>

                                                <select
                                                    name="aviso"
                                                    class="form-control"
                                                >

                                                    <option value="">
                                                        Todos
                                                    </option>

                                                    <option
                                                        value="atrasada"
                                                        <?php
                                                        echo (
                                                            isset(
                                                                $filtros['aviso']
                                                            )
                                                            &&
                                                            $filtros['aviso']
                                                            === 'atrasada'
                                                        )
                                                            ? 'selected'
                                                            : '';
                                                        ?>
                                                    >
                                                        Atrasada
                                                    </option>

                                                    <option
                                                        value="proxima"
                                                        <?php
                                                        echo (
                                                            isset(
                                                                $filtros['aviso']
                                                            )
                                                            &&
                                                            $filtros['aviso']
                                                            === 'proxima'
                                                        )
                                                            ? 'selected'
                                                            : '';
                                                        ?>
                                                    >
                                                        Próxima do vencimento
                                                    </option>

                                                    <option
                                                        value="dentro_prazo"
                                                        <?php
                                                        echo (
                                                            isset($filtros['aviso'])
                                                            &&
                                                            $filtros['aviso'] === 'dentro_prazo'
                                                        ) ? 'selected' : '';
                                                        ?>
                                                    >
                                                        Dentro do prazo
                                                    </option>

                                                </select>

                                            </div>

                                        </div>

                                    </div>


                                    <div class="row">


                                        <!-- VALOR MÍNIMO -->
                                        <div class="col-md-3">

                                            <div class="form-group">

                                                <label>
                                                    Valor mínimo
                                                </label>

                                                <div class="input-group">

                                                    <span class="input-group-addon">
                                                        R$
                                                    </span>

                                                    <input
                                                        type="number"
                                                        step="0.01"
                                                        min="0"
                                                        name="valor_min"
                                                        class="form-control"
                                                        placeholder="Ex.: 1000"
                                                        value="<?php
                                                            echo html_escape(
                                                                $filtros['valor_min'] ?? ''
                                                            );
                                                        ?>"
                                                    >

                                                </div>

                                            </div>

                                        </div>


                                        <!-- VALOR MÁXIMO -->
                                        <div class="col-md-3">

                                            <div class="form-group">

                                                <label>
                                                    Valor máximo
                                                </label>

                                                <div class="input-group">

                                                    <span class="input-group-addon">
                                                        R$
                                                    </span>

                                                    <input
                                                        type="number"
                                                        step="0.01"
                                                        min="0"
                                                        name="valor_max"
                                                        class="form-control"
                                                        placeholder="Ex.: 5000"
                                                        value="<?php
                                                            echo html_escape(
                                                                $filtros['valor_max'] ?? ''
                                                            );
                                                        ?>"
                                                    >

                                                </div>

                                            </div>

                                        </div>


                                        <!-- DATA PREVISTA INICIAL -->
                                        <div class="col-md-3">

                                            <div class="form-group">

                                                <label>
                                                    Data prevista — de
                                                </label>

                                                <input
                                                    type="date"
                                                    name="data_prevista_inicio"
                                                    class="form-control"
                                                    value="<?php
                                                        echo html_escape(
                                                            $filtros['data_prevista_inicio'] ?? ''
                                                        );
                                                    ?>"
                                                >

                                            </div>

                                        </div>


                                        <!-- DATA PREVISTA FINAL -->
                                        <div class="col-md-3">

                                            <div class="form-group">

                                                <label>
                                                    Data prevista — até
                                                </label>

                                                <input
                                                    type="date"
                                                    name="data_prevista_fim"
                                                    class="form-control"
                                                    value="<?php
                                                        echo html_escape(
                                                            $filtros['data_prevista_fim'] ?? ''
                                                        );
                                                    ?>"
                                                >

                                            </div>

                                        </div>

                                    </div>


                                    <div class="row">


                                        <!-- DATA REALIZADA INICIAL -->
                                        <div class="col-md-3">

                                            <div class="form-group">

                                                <label>
                                                    Data realizada — de
                                                </label>

                                                <input
                                                    type="date"
                                                    name="data_realizada_inicio"
                                                    class="form-control"
                                                    value="<?php
                                                        echo html_escape(
                                                            $filtros['data_realizada_inicio'] ?? ''
                                                        );
                                                    ?>"
                                                >

                                            </div>

                                        </div>


                                        <!-- DATA REALIZADA FINAL -->
                                        <div class="col-md-3">

                                            <div class="form-group">

                                                <label>
                                                    Data realizada — até
                                                </label>

                                                <input
                                                    type="date"
                                                    name="data_realizada_fim"
                                                    class="form-control"
                                                    value="<?php
                                                        echo html_escape(
                                                            $filtros['data_realizada_fim'] ?? ''
                                                        );
                                                    ?>"
                                                >

                                            </div>

                                        </div>


                                        <!-- BOTÕES -->
                                        <div class="col-md-6">

                                            <div
                                                class="form-group"
                                                style="margin-top: 25px;"
                                            >

                                                <button
                                                    type="submit"
                                                    class="btn btn-primary"
                                                >
                                                    <i class="fa fa-search"></i>
                                                    Pesquisar
                                                </button>


                                                <a
                                                    href="<?php
                                                        echo admin_url(
                                                            'ordens_servico'
                                                        );
                                                    ?>"
                                                    class="btn btn-default"
                                                >
                                                    <i class="fa fa-refresh"></i>
                                                    Limpar filtros
                                                </a>

                                            </div>

                                        </div>

                                    </div>

                                </form>

                            </div>

                        </div>


                        <!-- ==========================================
                             TABELA
                             ========================================== -->

                        <div class="table-responsive">

                            <table
                                class="table table-bordered"
                                style="table-layout: fixed; width: 100%;"
                            >

                                <thead>

                                    <tr>

                                        <th style="width: 5%;">
                                            ID
                                        </th>

                                        <th style="width: 13%;">
                                            Empresa
                                        </th>

                                        <th style="width: 10%;">
                                            Técnico
                                        </th>

                                        <th style="width: 10%;">
                                            Data prevista
                                        </th>
                                        <th style="width: 10%;">Data inspeção</th>

                                        <th style="width: 10%;">
                                            Data realizada
                                        </th>

                                        <th style="width: 9%;">
                                            Status
                                        </th>

                                        <th style="width: 19%;">
                                            Observação
                                        </th>

                                        <th style="width: 11%;">
                                            Peças
                                        </th>

                                        <?php if (
                                            staff_can(
                                                'view_value',
                                                'ordens_servico'
                                            )
                                        ): ?>

                                            <th style="width: 9%;">
                                                Valor
                                            </th>

                                        <?php endif; ?>

                                        <th style="width: 9%;">
                                            Aviso
                                        </th>

                                        <th style="width: 12%;">
                                            Ações
                                        </th>

                                    </tr>

                                </thead>


                                <tbody>

                                    <?php if (!empty($ordens)): ?>

                                        <?php foreach (
                                            $ordens as $ordem
                                        ): ?>

                                            <?php

                                            /*
                                             * =====================================================
                                             * CÁLCULO DO AVISO
                                             * =====================================================
                                             *
                                             * Só calculamos a diferença de dias se existir
                                             * uma data prevista.
                                             *
                                             * Quando data_prevista for NULL:
                                             *
                                             *     $dias = null
                                             *
                                             * Assim a OS não será considerada atrasada
                                             * nem próxima do vencimento.
                                             */

                                            // Normaliza status antigos importados em minúsculas.
                                            $status_normalizado = mb_strtolower(
                                                trim((string) $ordem->status),
                                                'UTF-8'
                                            );

                                            $status_concluido = in_array(
                                                $status_normalizado,
                                                ['concluída', 'concluida', 'concluído', 'concluido'],
                                                true
                                            );

                                            $status_cancelado = (
                                                $status_normalizado === 'cancelado'
                                            );

                                            $dias = null;

                                            if (
                                                !empty(
                                                    $ordem->data_prevista
                                                )
                                            ) {

                                                $hoje = new DateTime('today');

                                                $prevista = new DateTime(
                                                    $ordem->data_prevista
                                                );

                                                $dias = (int) $hoje
                                                    ->diff($prevista)
                                                    ->format('%r%a');
                                            }

                                            ?>


                                            <tr>

                                                <!-- ID -->
                                                <td>
                                                    <?php
                                                    echo (int) $ordem->id;
                                                    ?>
                                                </td>


                                                <!-- EMPRESA -->
                                                <td
                                                    style="
                                                        word-wrap: break-word;
                                                        overflow-wrap: break-word;
                                                    "
                                                >
                                                    <?php
                                                    echo html_escape(
                                                        isset($ordem->empresa_exibicao)
                                                            ? $ordem->empresa_exibicao
                                                            : $ordem->empresa
                                                    );
                                                    ?>
                                                </td>


                                                <!-- TÉCNICO -->
                                                <td
                                                    style="
                                                        word-wrap: break-word;
                                                        overflow-wrap: break-word;
                                                    "
                                                >

                                                    <?php if (
                                                        !empty(
                                                            isset($ordem->tecnico_exibicao)
                                                                ? $ordem->tecnico_exibicao
                                                                : $ordem->tecnico
                                                        )
                                                    ): ?>

                                                        <?php
                                                        echo html_escape(
                                                            isset($ordem->tecnico_exibicao)
                                                                ? $ordem->tecnico_exibicao
                                                                : $ordem->tecnico
                                                        );
                                                        ?>

                                                    <?php else: ?>

                                                        -

                                                    <?php endif; ?>

                                                </td>


                                                <!-- DATA PREVISTA -->
                                                <td>

                                                    <?php if (
                                                        !empty(
                                                            $ordem->data_prevista
                                                        )
                                                    ): ?>

                                                        <?php
                                                        echo date(
                                                            'd/m/Y',
                                                            strtotime(
                                                                $ordem->data_prevista
                                                            )
                                                        );
                                                        ?>

                                                    <?php else: ?>

                                                        -

                                                    <?php endif; ?>

                                                </td>


                                                <!-- DATA(S) INSPEÇÃO: coluna sem valor exibido quando não preenchida -->
                                                <td>
                                                    <?php
                                                    $datasInspecaoLista = json_decode((string) ($ordem->datas_inspecao ?? ''), true);
                                                    if (is_array($datasInspecaoLista) && !empty($datasInspecaoLista)) {
                                                        echo html_escape(implode(', ', $datasInspecaoLista));
                                                    }
                                                    ?>
                                                </td>

                                                <!-- DATA REALIZADA -->
                                                <td>

                                                    <?php if (
                                                        !empty(
                                                            $ordem->data_realizada
                                                        )
                                                    ): ?>

                                                        <?php
                                                        echo date(
                                                            'd/m/Y',
                                                            strtotime(
                                                                $ordem->data_realizada
                                                            )
                                                        );
                                                        ?>

                                                    <?php else: ?>

                                                        -

                                                    <?php endif; ?>

                                                </td>


                                                <!-- STATUS -->
                                                <td>

                                                    <?php
                                                    $status_exibicao = [
                                                        'aberto' => 'Aberto',
                                                        'pendente' => 'Pendente',
                                                        'em andamento' => 'Em andamento',
                                                        'concluída' => 'Concluída',
                                                        'concluida' => 'Concluída',
                                                        'concluído' => 'Concluída',
                                                        'concluido' => 'Concluída',
                                                        'cancelado' => 'Cancelado',
                                                    ];
                                                    if (!empty($ordem->estoque_pendente) && !$status_concluido && !$status_cancelado) {
                                                        echo '<span class="label label-warning">Aguardando peça</span>';
                                                        echo '<div class="text-muted mtop5">' . html_escape($status_exibicao[mb_strtolower(trim((string) $ordem->status), 'UTF-8')] ?? $ordem->status) . '</div>';
                                                    } else {
                                                        echo html_escape(
                                                            $status_exibicao[mb_strtolower(trim((string) $ordem->status), 'UTF-8')]
                                                            ?? $ordem->status
                                                        );
                                                    }
                                                    ?>

                                                </td>


                                                <!-- OBSERVAÇÃO -->
                                                <td
                                                    style="
                                                        max-width: 250px;
                                                        width: 250px;
                                                        white-space: normal;
                                                        word-break: break-word;
                                                        overflow-wrap: anywhere;
                                                    "
                                                >

                                                    <?php if (
                                                        !empty(
                                                            $ordem->observacao
                                                        )
                                                    ): ?>

                                                        <?php

                                                        $observacao =
                                                            $ordem->observacao;

                                                        $observacao_curta =
                                                            mb_strlen(
                                                                $observacao
                                                            ) > 80
                                                            ? mb_substr(
                                                                $observacao,
                                                                0,
                                                                80
                                                            ) . '...'
                                                            : $observacao;

                                                        ?>

                                                        <div
                                                            style="
                                                                margin-bottom: 6px;
                                                            "
                                                        >

                                                            <?php
                                                            echo nl2br(
                                                                html_escape(
                                                                    $observacao_curta
                                                                )
                                                            );
                                                            ?>

                                                        </div>


                                                        <?php if (
                                                            mb_strlen(
                                                                $observacao
                                                            ) > 80
                                                        ): ?>

                                                            <button
                                                                type="button"
                                                                class="btn btn-default btn-xs"
                                                                data-toggle="modal"
                                                                data-target="#modal_observacao_<?php
                                                                    echo (int) $ordem->id;
                                                                ?>"
                                                            >

                                                                <i
                                                                    class="fa fa-eye"
                                                                ></i>

                                                                Ver observação

                                                            </button>

                                                        <?php endif; ?>

                                                    <?php else: ?>

                                                        -

                                                    <?php endif; ?>

                                                </td>

                                                <!-- PEÇAS / ESTOQUE CLIMATEC -->
                                                <td style="text-align: center; white-space: normal; vertical-align: middle;">
                                                    <?php if (!empty($ordem->estoque_pendente)): ?>
                                                        <span class="label label-warning">Aguardando peça</span>
                                                        <div class="mtop5">
                                                            <a class="btn btn-default btn-xs" href="<?= admin_url('estoque_climatec/detalhes/' . (int) $ordem->id); ?>">Mais detalhes</a>
                                                        </div>
                                                    <?php elseif (!empty($estoque_ativo)): ?>
                                                        <span class="text-muted">Sem pendência</span>
                                                        <?php if (is_admin() || staff_can('request_parts', 'estoque_climatec')): ?>
                                                            <div class="mtop5">
                                                                <a class="btn btn-default btn-xs" href="<?= admin_url('estoque_climatec/nova_solicitacao/' . (int) $ordem->id); ?>">Solicitar peça</a>
                                                            </div>
                                                        <?php endif; ?>
                                                    <?php else: ?>
                                                        <span class="text-muted">Estoque indisponível</span>
                                                    <?php endif; ?>
                                                </td>

                                                <!-- VALOR -->
                                                <?php if (
                                                    staff_can(
                                                        'view_value',
                                                        'ordens_servico'
                                                    )
                                                ): ?>

                                                    <td>

                                                        <?php if (
                                                            $ordem->valor
                                                            !== null
                                                            &&
                                                            $ordem->valor
                                                            !== ''
                                                        ): ?>

                                                            R$
                                                            <?php
                                                            echo number_format(
                                                                $ordem->valor,
                                                                2,
                                                                ',',
                                                                '.'
                                                            );
                                                            ?>

                                                        <?php else: ?>

                                                            R$ -

                                                        <?php endif; ?>

                                                    </td>

                                                <?php endif; ?>


                                                <!-- AVISO -->
                                                <td
                                                    style="
                                                        white-space: normal;
                                                        word-wrap: break-word;
                                                        overflow-wrap: break-word;
                                                        text-align: center;
                                                        vertical-align: middle;
                                                    "
                                                >

                                                    <?php

                                                    /*
                                                     * Se não existe data prevista,
                                                     * não existe aviso.
                                                     */

                                                    if (
                                                        empty(
                                                            $ordem->data_prevista
                                                        )
                                                    ):

                                                    ?>

                                                        -

                                                    <?php

                                                    /*
                                                     * Se a OS estiver concluída,
                                                     * não existe aviso.
                                                     */

                                                    elseif (
                                                        ($status_concluido || $status_cancelado)
                                                    ): 

                                                    ?>

                                                        -

                                                    <?php

                                                    /*
                                                     * Data passada:
                                                     * OS atrasada.
                                                     */

                                                    elseif (
                                                        $dias < 0
                                                    ):

                                                    ?>

                                                        <span
                                                            class="label label-danger"
                                                            style="
                                                                display: inline-block;
                                                                white-space: normal;
                                                                line-height: 1.4;
                                                            "
                                                        >
                                                            Atrasada
                                                        </span>

                                                    <?php

                                                    /*
                                                     * De hoje até 5 dias:
                                                     * próxima do vencimento.
                                                     */

                                                    elseif (
                                                        $dias >= 0
                                                        &&
                                                        $dias <= 5
                                                    ):

                                                    ?>

                                                        <span
                                                            class="label label-warning"
                                                            style="
                                                                display: inline-block;
                                                                white-space: normal;
                                                                line-height: 1.4;
                                                                max-width: 100%;
                                                            "
                                                        >
                                                            Próxima do vencimento
                                                        </span>

                                                    <?php else: ?>

                                                        -

                                                    <?php endif; ?>

                                                </td>


                                                <!-- AÇÕES -->
                                                <td>

                                                    <?php

                                                    $pode_editar = (
                                                        staff_can(
                                                            'edit',
                                                            'ordens_servico'
                                                        )
                                                        &&
                                                        (
                                                            !$status_concluido
                                                            ||
                                                            is_admin()
                                                        )
                                                    );

                                                    ?>


                                                    <?php if (
                                                        $pode_editar
                                                    ): ?>

                                                        <a
                                                            href="<?php
                                                                echo admin_url(
                                                                    'ordens_servico/edit/'
                                                                    . $ordem->id
                                                                );
                                                            ?>"
                                                            class="btn btn-default btn-sm"
                                                        >

                                                            <i
                                                                class="fa fa-pencil"
                                                            ></i>

                                                            Editar

                                                        </a>

                                                    <?php endif; ?>


                                                    <?php if (
                                                        staff_can(
                                                            'delete',
                                                            'ordens_servico'
                                                        )
                                                    ): ?>

                                                        <a
                                                            href="<?php
                                                                echo admin_url(
                                                                    'ordens_servico/delete/'
                                                                    . $ordem->id
                                                                );
                                                            ?>"
                                                            class="btn btn-danger btn-sm _delete"
                                                        >

                                                            <i
                                                                class="fa fa-trash"
                                                            ></i>

                                                            Excluir

                                                        </a>

                                                    <?php endif; ?>

                                                </td>

                                            </tr>


                                            <!-- MODAL DA OBSERVAÇÃO -->
                                            <?php if (
                                                !empty(
                                                    $ordem->observacao
                                                )
                                                &&
                                                mb_strlen(
                                                    $ordem->observacao
                                                ) > 80
                                            ): ?>

                                                <div
                                                    class="modal fade"
                                                    id="modal_observacao_<?php
                                                        echo (int) $ordem->id;
                                                    ?>"
                                                    tabindex="-1"
                                                    role="dialog"
                                                >

                                                    <div
                                                        class="modal-dialog modal-lg"
                                                        role="document"
                                                    >

                                                        <div class="modal-content">

                                                            <div class="modal-header">

                                                                <button
                                                                    type="button"
                                                                    class="close"
                                                                    data-dismiss="modal"
                                                                    aria-label="Fechar"
                                                                >

                                                                    <span
                                                                        aria-hidden="true"
                                                                    >
                                                                        &times;
                                                                    </span>

                                                                </button>


                                                                <h4 class="modal-title">

                                                                    <i
                                                                        class="fa fa-file-text-o"
                                                                    ></i>

                                                                    Observação da Ordem de Serviço
                                                                    #<?php
                                                                    echo (int) $ordem->id;
                                                                    ?>

                                                                </h4>

                                                            </div>


                                                            <div class="modal-body">

                                                                <div
                                                                    style="
                                                                        white-space: normal;
                                                                        word-break: break-word;
                                                                        overflow-wrap: anywhere;
                                                                        line-height: 1.6;
                                                                    "
                                                                >

                                                                    <?php
                                                                    echo nl2br(
                                                                        html_escape(
                                                                            $ordem->observacao
                                                                        )
                                                                    );
                                                                    ?>

                                                                </div>

                                                            </div>


                                                            <div class="modal-footer">

                                                                <button
                                                                    type="button"
                                                                    class="btn btn-default"
                                                                    data-dismiss="modal"
                                                                >

                                                                    Fechar

                                                                </button>

                                                            </div>

                                                        </div>

                                                    </div>

                                                </div>

                                            <?php endif; ?>

                                        <?php endforeach; ?>

                                    <?php else: ?>

                                        <tr>

                                            <td
                                                colspan="<?php echo staff_can('view_value', 'ordens_servico') ? 11 : 10; ?>"
                                                class="text-center"
                                            >
                                                Nenhuma ordem de serviço
                                                encontrada com os filtros
                                                selecionados.
                                            </td>

                                        </tr>

                                    <?php endif; ?>

                                </tbody>

                            </table>

                        </div>

                        
<!-- PAGINAÇÃO DAS ORDENS DE SERVIÇO -->
<?php if ($total_ordens > 0): ?>

    <div class="row" style="margin-top: 20px;">

        <div class="col-md-6">
            <p class="text-muted">
                Exibindo
                <?php echo count($ordens); ?>
                de
                <?php echo (int) $total_ordens; ?>
                ordens de serviço.
                Página
                <?php echo (int) $pagina_atual; ?>
                de
                <?php echo (int) $total_paginas; ?>.
            </p>
        </div>

        <?php if ($total_paginas > 1): ?>

            <div class="col-md-6 text-right">

                <ul class="pagination" style="margin: 0;">

                    <?php
                    $url_paginacao = admin_url('ordens_servico');
                    $parametros_paginacao = $filtros;
                    ?>

                    <!-- ANTERIOR -->
                    <?php if ($pagina_atual > 1): ?>

                        <?php
                        $parametros_paginacao['pagina'] = $pagina_atual - 1;
                        ?>

                        <li>
                            <a href="<?php echo $url_paginacao . '?' . http_build_query($parametros_paginacao); ?>">
                                &laquo; Anterior
                            </a>
                        </li>

                    <?php else: ?>

                        <li class="disabled">
                            <span>&laquo; Anterior</span>
                        </li>

                    <?php endif; ?>


                    
<!-- NÚMEROS DAS PÁGINAS -->
<?php

// Exibe até 5 páginas próximas da página atual
$inicio_paginas = max(1, $pagina_atual - 2);

$fim_paginas = min(
    $total_paginas,
    $inicio_paginas + 4
);

// Ajusta o início quando estiver perto da última página
$inicio_paginas = max(
    1,
    $fim_paginas - 4
);

$paginas_exibir = [];

$paginas_exibir[] = 1;

for ($i = $inicio_paginas; $i <= $fim_paginas; $i++) {
    if (!in_array($i, $paginas_exibir)) {
        $paginas_exibir[] = $i;
    }
}

if (!in_array($total_paginas, $paginas_exibir)) {
    $paginas_exibir[] = $total_paginas;
}

sort($paginas_exibir);

$pagina_anterior = 0;

foreach ($paginas_exibir as $pagina_numero):

    // Mostra reticências quando houver páginas ocultas
    if ($pagina_anterior > 0 && $pagina_numero > $pagina_anterior + 1):
?>
        <li class="disabled">
            <span>...</span>
        </li>
<?php
    endif;

    $parametros_paginacao['pagina'] = $pagina_numero;
?>
    <li class="<?php echo ($pagina_numero == $pagina_atual) ? 'active' : ''; ?>">
        <a href="<?php echo $url_paginacao . '?' . http_build_query($parametros_paginacao); ?>">
            <?php echo $pagina_numero; ?>
        </a>
    </li>
<?php
    $pagina_anterior = $pagina_numero;

endforeach;
?>



                    <!-- PRÓXIMA -->
                    <?php if ($pagina_atual < $total_paginas): ?>

                        <?php
                        $parametros_paginacao['pagina'] = $pagina_atual + 1;
                        ?>

                        <li>
                            <a href="<?php echo $url_paginacao . '?' . http_build_query($parametros_paginacao); ?>">
                                Próxima &raquo;
                            </a>
                        </li>

                    <?php else: ?>

                        <li class="disabled">
                            <span>Próxima &raquo;</span>
                        </li>

                    <?php endif; ?>

                </ul>

            </div>

        <?php endif; ?>

    </div>

<?php endif; ?>


                    </div>

                </div>

            </div>

        </div>

    </div>

</div>

<?php init_tail(); ?>